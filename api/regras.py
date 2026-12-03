from datetime import date, timedelta
from decimal import Decimal, ROUND_HALF_UP

STATUS_VALIDOS = {"Pendente", "Em produção", "Entregue", "Cancelado"}
MODALIDADES_COM_FRETE = {"entrega", "aniversario"}
PRECO_FRETE = Decimal("12.00")
LIMITE_FRETE_GRATIS = Decimal("100.00")
DESCONTO_QTD_MINIMA = 10
PERCENTUAL_DESCONTO = Decimal("0.10")


def arredondar_moeda(valor: Decimal) -> Decimal:
    return valor.quantize(Decimal("0.01"), rounding=ROUND_HALF_UP)


def validar_data_entrega(data_entrega: date, hoje: date | None = None) -> None:
    referencia = hoje or date.today()
    data_minima = referencia + timedelta(days=1)
    if data_entrega < data_minima:
        raise ValueError("A data de entrega exige antecedência mínima de 1 dia.")


def calcular_valores_pedido(
    preco_unitario: float | int | str | Decimal,
    quantidade: int,
    modalidade: str,
) -> dict[str, float]:
    if quantidade < 1:
        raise ValueError("A quantidade deve ser pelo menos 1.")

    preco = Decimal(str(preco_unitario))
    if preco <= 0:
        raise ValueError("O preço unitário deve ser maior que zero.")

    subtotal = arredondar_moeda(preco * Decimal(quantidade))

    if quantidade >= DESCONTO_QTD_MINIMA:
        desconto = arredondar_moeda(subtotal * PERCENTUAL_DESCONTO)
    else:
        desconto = Decimal("0.00")

    subtotal_com_desconto = arredondar_moeda(subtotal - desconto)

    mod_normalizada = (modalidade or "").strip().lower()
    if mod_normalizada in MODALIDADES_COM_FRETE:
        frete = Decimal("0.00") if subtotal_com_desconto >= LIMITE_FRETE_GRATIS else PRECO_FRETE
    else:
        frete = Decimal("0.00")

    total = arredondar_moeda(subtotal_com_desconto + frete)

    return {
        "subtotal": float(subtotal),
        "desconto": float(desconto),
        "frete": float(frete),
        "total": float(total),
    }