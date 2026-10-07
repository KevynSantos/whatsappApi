from app.message_templates import build_budget_message
from app.schemas import BudgetDetails


def test_build_budget_message_includes_budget_details():
    message = build_budget_message(
        BudgetDetails(
            client_name="Maria",
            service_name="video institucional",
            total_value="R$ 1.850,00",
            budget_link="https://example.com/orcamento/1042",
            notes="Inclui edição e trilha.",
        )
    )

    assert "Olá, Maria!" in message
    assert "video institucional" in message
    assert "R$ 1.850,00" in message
    assert "https://example.com/orcamento/1042" in message
    assert "Inclui edição e trilha." in message
