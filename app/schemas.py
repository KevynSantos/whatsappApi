from typing import Literal

from pydantic import BaseModel, Field


class BudgetDetails(BaseModel):
    client_name: str = Field(..., examples=["Maria Silva"])
    service_name: str = Field(..., examples=["video institucional"])
    total_value: str = Field(..., examples=["R$ 1.850,00"])
    budget_link: str | None = Field(default=None, examples=["https://example.com/orcamento/1042"])
    notes: str | None = Field(default=None, examples=["Inclui captação, edição e entrega em 7 dias úteis."])


class SendMessageRequest(BaseModel):
    phone: str = Field(..., examples=["5521999999999"])
    message: str = Field(..., min_length=1, examples=["Olá Maria! Segue seu orçamento."])


class SendBudgetRequest(BaseModel):
    phone: str = Field(..., examples=["21999999999"])
    budget: BudgetDetails


class SendResponse(BaseModel):
    ok: bool
    phone: str
    status: str


class SessionStatus(BaseModel):
    browser_started: bool
    logged_in: bool
    needs_qr: bool
    current_url: str | None = None


class LogoutResponse(BaseModel):
    ok: bool
    mode: Literal["close", "delete_profile"]
    message: str
