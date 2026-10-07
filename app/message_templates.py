from app.schemas import BudgetDetails


def build_budget_message(budget: BudgetDetails) -> str:
    lines = [
        f"Olá, {budget.client_name}!",
        "",
        f"Preparei seu orçamento para {budget.service_name}.",
        f"Valor: {budget.total_value}",
    ]

    if budget.notes:
        lines.extend(["", budget.notes])

    if budget.budget_link:
        lines.extend(["", f"Orçamento completo: {budget.budget_link}"])

    lines.extend(["", "Qualquer dúvida, fico à disposição."])
    return "\n".join(lines)
