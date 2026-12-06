from datetime import date, timedelta
from fastapi.testclient import TestClient

from api.main import app
import api.main as main_module
from api.regras import calcular_valores_pedido, validar_data_entrega

client = TestClient(app)


class FakeCursor:
    def __init__(self, row=None):
        self._row = row

    def __enter__(self):
        return self

    def __exit__(self, exc_type, exc_val, exc_tb):
        return False

    def execute(self, query, params=None):
        return None

    def fetchone(self):
        return self._row


class FakeConn:
    def __init__(self, row=None):
        self._row = row
        self.committed = False
        self.rolled_back = False

    def cursor(self):
        return FakeCursor(self._row)

    def commit(self):
        self.committed = True

    def rollback(self):
        self.rolled_back = True

    def close(self):
        return None


def test_01_desconto_dez_unidades_e_frete_gratis():
    # 10 unidades de R$ 15,00 = R$ 150,00 -> 10% desc (R$ 15,00) = R$ 135,00 (>= R$ 100 -> frete R$ 0)
    res = calcular_valores_pedido(preco_unitario=15.00, quantidade=10, modalidade="entrega")
    assert res["subtotal"] == 150.00
    assert res["desconto"] == 15.00
    assert res["frete"] == 0.00
    assert res["total"] == 135.00


def test_02_frete_doze_reais_abaixo_de_cem():
    # 2 unidades de R$ 20,00 = R$ 40,00 -> sem desconto, entrega < R$ 100 -> frete R$ 12,00 -> total R$ 52,00
    res = calcular_valores_pedido(preco_unitario=20.00, quantidade=2, modalidade="entrega")
    assert res["subtotal"] == 40.00
    assert res["desconto"] == 0.00
    assert res["frete"] == 12.00
    assert res["total"] == 52.00


def test_03_retirada_sem_frete():
    res = calcular_valores_pedido(preco_unitario=25.00, quantidade=1, modalidade="retirada")
    assert res["frete"] == 0.00
    assert res["total"] == 25.00


def test_04_antecedencia_minima_data_entrega():
    hoje = date(2026, 12, 3)
    # Mesmo dia deve falhar
    try:
        validar_data_entrega(date(2026, 12, 3), hoje=hoje)
        assert False, "Deveria rejeitar entrega no mesmo dia"
    except ValueError:
        pass

    # Dia seguinte (antecedência mínima de 1 dia) deve passar
    validar_data_entrega(date(2026, 12, 4), hoje=hoje)


def test_05_endpoint_health_conectado(monkeypatch):
    monkeypatch.setattr(main_module, "get_connection", lambda: FakeConn({"ok": 1}))
    resp = client.get("/health")
    assert resp.status_code == 200
    assert resp.json()["status"] == "ok"
    assert resp.json()["banco"] == "conectado"


def test_06_post_pedido_rejeita_produto_inativo(monkeypatch):
    monkeypatch.setattr(
        main_module,
        "get_connection",
        lambda: FakeConn({"id": 1, "nome": "Bolo Teste", "preco": 50.00, "ativo": 0}),
    )
    amanha = (date.today() + timedelta(days=1)).isoformat()
    resp = client.post(
        "/pedidos",
        json={
            "cliente": "Emanuelle",
            "telefone": "61999999999",
            "produto_id": 1,
            "quantidade": 1,
            "tipo_entrega": "retirada",
            "forma_pagamento": "Pix",
            "data_entrega": amanha,
        },
    )
    assert resp.status_code == 400
    assert "inativo" in resp.json()["detail"].lower() 

    # Testes - Julia Marques 
def test_07_patch_status_rejeita_status_invalido():
    resp = client.patch("/pedidos/1/status", json={"status": "EmTransitoInexistente"})
    assert resp.status_code == 400
    assert "inválido" in resp.json()["detail"].lower()


def test_08_rejeita_quantidade_zero_ou_negativa():
    try:
        calcular_valores_pedido(preco_unitario=25.00, quantidade=0, modalidade="retirada")
        assert False, "Deveria lançar ValueError para quantidade zero"
    except ValueError as exc:
        assert "pelo menos 1" in str(exc).lower()