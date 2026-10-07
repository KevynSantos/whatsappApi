from app.message_templates import build_quote_lead_message
from app.schemas import QuoteLeadDetails


def test_build_quote_lead_message_includes_form_details():
    message = build_quote_lead_message(
        QuoteLeadDetails(
            name="Maria",
            email="maria@email.com",
            phone="21999999999",
            service="Story Maker",
            eventDate="2026-10-20",
            eventTime="15:30",
            address="Rua das Flores, 123",
            eventType="Aniversário",
            guestCount=80,
            details="Quero cobertura para stories.",
            quoteId=1042,
            adminUrl="https://blissmomentos.site/admin/orcamentos",
        )
    )

    assert "Novo pedido de orçamento recebido" in message
    assert "Maria" in message
    assert "maria@email.com" in message
    assert "21999999999" in message
    assert "Story Maker" in message
    assert "2026-10-20" in message
    assert "15:30" in message
    assert "Rua das Flores, 123" in message
    assert "Aniversário" in message
    assert "80" in message
    assert "Quero cobertura para stories." in message
    assert "#1042" in message
