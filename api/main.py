from datetime import date
import logging
import os
from typing import Optional

from fastapi import FastAPI, HTTPException, Request
from pydantic import BaseModel, Field

from api.database import get_connection
from api.regras import (
    STATUS_VALIDOS,
    calcular_valores_pedido,
    validar_data_entrega,
)

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s | %(levelname)s | %(name)s | %(message)s",
)
logger = logging.getLogger("sabor_de_casa.api")

app = FastAPI(
    title="Doce Encomenda / Sabor de Casa API",
    version="1.0.0",
    description="API REST para gestão de catálogo, lojas e encomendas da confeitaria.",
)


class PedidoCreate(BaseModel):
    cliente: str = Field(..., min_length=2, max_length=120)
    telefone: str = Field(..., min_length=5, max_length=30)
    produto_id: int = Field(..., gt=0)
    loja_id: Optional[int] = Field(default=None, gt=0)
    quantidade: int = Field(..., gt=0)
    tipo_entrega: str = Field(default="retirada")
    forma_pagamento: str = Field(default="Pix")
    data_entrega: date
    endereco: Optional[str] = Field(default="")
    homenageado: Optional[str] = Field(default="")
    mensagem: Optional[str] = Field(default="")


class StatusUpdate(BaseModel):
    status: str


@app.middleware("http")
async def log_requests(request: Request, call_next):
    logger.info("Requisição iniciada: %s %s", request.method, request.url.path)
    try:
        response = await call_next(request)
        logger.info(
            "Requisição concluída: %s %s -> status %s",
            request.method,
            request.url.path,
            response.status_code,
        )
        return response
    except Exception as exc:
        logger.exception("Erro não tratado em %s %s: %s", request.method, request.url.path, exc)
        raise


@app.get("/health")
def health_check():
    db_ok = False
    try:
        conn = get_connection()
        with conn.cursor() as cur:
            cur.execute("SELECT 1 AS ok")
            row = cur.fetchone()
            db_ok = bool(row and row.get("ok") == 1)
        conn.close()
    except Exception as exc:
        logger.error("Falha no healthcheck do banco: %s", exc)
        raise HTTPException(status_code=503, detail="Banco de dados indisponível")

    return {
        "status": "ok",
        "ambiente": os.getenv("APP_ENV", "development"),
        "banco": "conectado" if db_ok else "erro",
    }


@app.get("/produtos")
def listar_produtos():
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM produtos WHERE ativo = 1 ORDER BY id ASC")
            return cur.fetchall()
    finally:
        conn.close()


@app.get("/lojas")
def listar_lojas():
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM lojas WHERE ativo = 1 ORDER BY id ASC")
            return cur.fetchall()
    finally:
        conn.close()


@app.get("/pedidos")
def listar_pedidos():
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT p.*, pr.nome AS produto_nome, l.nome AS loja_nome
                FROM pedidos p
                LEFT JOIN produtos pr ON pr.id = p.produto_id
                LEFT JOIN lojas l ON l.id = p.loja_id
                ORDER BY p.id DESC
                """
            )
            return cur.fetchall()
    finally:
        conn.close()


@app.post("/pedidos", status_code=201)
def criar_pedido(pedido: PedidoCreate):
    try:
        validar_data_entrega(pedido.data_entrega)
    except ValueError as exc:
        raise HTTPException(status_code=400, detail=str(exc))

    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT id, nome, preco, ativo FROM produtos WHERE id = %s",
                (pedido.produto_id,),
            )
            produto = cur.fetchone()
            if not produto:
                raise HTTPException(status_code=404, detail="Produto não encontrado.")
            if int(produto["ativo"]) != 1:
                raise HTTPException(status_code=400, detail="Produto inativo para encomenda.")

            if pedido.loja_id is not None:
                cur.execute(
                    "SELECT id FROM lojas WHERE id = %s AND ativo = 1",
                    (pedido.loja_id,),
                )
                if not cur.fetchone():
                    raise HTTPException(status_code=404, detail="Loja não encontrada ou inativa.")

            valores = calcular_valores_pedido(
                preco_unitario=produto["preco"],
                quantidade=pedido.quantidade,
                modalidade=pedido.tipo_entrega,
            )

            cur.execute(
                """
                INSERT INTO pedidos (
                    cliente, telefone, produto_id, loja_id, quantidade,
                    tipo_entrega, forma_pagamento, data_entrega,
                    endereco, homenageado, mensagem, total, status
                )
                VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
                """,
                (
                    pedido.cliente.strip(),
                    pedido.telefone.strip(),
                    pedido.produto_id,
                    pedido.loja_id,
                    pedido.quantidade,
                    pedido.tipo_entrega,
                    pedido.forma_pagamento,
                    pedido.data_entrega.isoformat(),
                    pedido.endereco or "",
                    pedido.homenageado or "",
                    pedido.mensagem or "",
                    valores["total"],
                    "Pendente",
                ),
            )
            novo_id = cur.lastrowid
            conn.commit()

            logger.info("Pedido #%s criado para %s (total: %.2f)", novo_id, pedido.cliente, valores["total"])
            return {
                "id": novo_id,
                "produto": produto["nome"],
                "status": "Pendente",
                **valores,
            }
    except HTTPException:
        conn.rollback()
        raise
    except ValueError as exc:
        conn.rollback()
        raise HTTPException(status_code=400, detail=str(exc))
    except Exception as exc:
        conn.rollback()
        logger.exception("Erro ao criar pedido: %s", exc)
        raise HTTPException(status_code=500, detail="Erro interno ao salvar pedido.")
    finally:
        conn.close()


@app.patch("/pedidos/{pedido_id}/status")
def atualizar_status_pedido(pedido_id: int, body: StatusUpdate):
    if body.status not in STATUS_VALIDOS:
        raise HTTPException(status_code=400, detail="Status inválido.")

    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT id FROM pedidos WHERE id = %s", (pedido_id,))
            if not cur.fetchone():
                raise HTTPException(status_code=404, detail="Pedido não encontrado.")

            cur.execute(
                "UPDATE pedidos SET status = %s WHERE id = %s",
                (body.status, pedido_id),
            )
            conn.commit()
            logger.info("Status do pedido #%s atualizado para %s", pedido_id, body.status)
            return {"id": pedido_id, "status": body.status}
    except HTTPException:
        conn.rollback()
        raise
    except Exception as exc:
        conn.rollback()
        logger.exception("Erro ao atualizar status do pedido #%s: %s", pedido_id, exc)
        raise HTTPException(status_code=500, detail="Erro interno ao atualizar status.")
    finally:
        conn.close()