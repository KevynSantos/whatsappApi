from app.schemas import QuoteLeadDetails


def _filled(value: object | None) -> str:
    if value is None:
        return "Não informado"

    text = str(value).strip()
    return text if text else "Não informado"


def build_quote_lead_message(quote: QuoteLeadDetails) -> str:
    lines = [
        "Novo pedido de orçamento recebido",
        "",
        "Dados do cliente:",
        f"Nome: {_filled(quote.name)}",
        f"E-mail: {_filled(quote.email)}",
        f"Telefone/WhatsApp: {_filled(quote.phone)}",
        "",
        "Dados do evento:",
        f"Serviço solicitado: {_filled(quote.service)}",
        f"Data: {_filled(quote.event_date)}",
        f"Horário: {_filled(quote.event_time)}",
        f"Endereço: {_filled(quote.address)}",
        f"Tipo de evento: {_filled(quote.event_type)}",
        f"Quantidade de convidados: {_filled(quote.guest_count)}",
        "",
        "Observações do cliente:",
        _filled(quote.details),
    ]

    if quote.quote_id:
        lines.extend(["", f"ID do pedido: #{quote.quote_id}"])

    if quote.admin_url:
        lines.extend(["", f"Painel: {quote.admin_url}"])

    lines.extend(["", "Entrar em contato com o cliente para avaliar o pedido e passar o orçamento."])
    return "\n".join(lines)


def build_budget_message(budget: QuoteLeadDetails) -> str:
    return build_quote_lead_message(budget)
