from typing import Literal

from pydantic import BaseModel, ConfigDict, Field


class QuoteLeadDetails(BaseModel):
    model_config = ConfigDict(populate_by_name=True)

    name: str = Field(..., examples=["Maria Silva"])
    email: str = Field(..., examples=["maria@email.com"])
    phone: str = Field(..., examples=["21999999999"])
    service: Literal["Story Maker", "Video Maker", "Story Maker + Video Maker"] = Field(..., examples=["Story Maker"])
    event_date: str = Field(..., alias="eventDate", examples=["2026-10-20"])
    event_time: str = Field(..., alias="eventTime", examples=["15:30"])
    address: str = Field(..., examples=["Rua das Flores, 123 - Rio de Janeiro/RJ"])
    event_type: str | None = Field(default=None, alias="eventType", examples=["Aniversário"])
    guest_count: int | None = Field(default=None, alias="guestCount", examples=[80])
    details: str | None = Field(default=None, examples=["Quero cobertura para stories durante a festa."])
    quote_id: int | None = Field(default=None, alias="quoteId", examples=[1042])
    admin_url: str | None = Field(default=None, alias="adminUrl", examples=["https://blissmomentos.site/admin/orcamentos"])


class SendMessageRequest(BaseModel):
    phone: str = Field(..., examples=["5521999999999"])
    message: str = Field(..., min_length=1, examples=["Novo pedido de orçamento recebido."])


class SendBudgetRequest(BaseModel):
    phone: str = Field(..., examples=["21999999999"])
    budget: QuoteLeadDetails


class SendQuoteRequest(BaseModel):
    phone: str = Field(..., examples=["21999999999"])
    quote: QuoteLeadDetails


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
