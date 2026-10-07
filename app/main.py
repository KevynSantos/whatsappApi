from contextlib import asynccontextmanager

from fastapi import Depends, FastAPI, HTTPException, Response

from app.message_templates import build_budget_message, build_quote_lead_message
from app.schemas import LogoutResponse, SendBudgetRequest, SendMessageRequest, SendQuoteRequest, SendResponse, SessionStatus
from app.settings import Settings, get_settings
from app.whatsapp_client import WhatsAppClient


@asynccontextmanager
async def lifespan(app: FastAPI):
    settings = get_settings()
    app.state.whatsapp = WhatsAppClient(settings)
    yield
    await app.state.whatsapp.stop()


app = FastAPI(
    title="Story Maker WhatsApp API",
    description="API para enviar orçamentos de story maker/video maker pelo WhatsApp Web via Chromium.",
    version="0.1.0",
    lifespan=lifespan,
)


def get_whatsapp_client() -> WhatsAppClient:
    return app.state.whatsapp


@app.get("/health")
async def health() -> dict:
    return {"ok": True}


@app.post("/whatsapp/start", response_model=SessionStatus)
async def start_session(client: WhatsAppClient = Depends(get_whatsapp_client)) -> dict:
    await client.start()
    return await client.status()


@app.get("/whatsapp/status", response_model=SessionStatus)
async def whatsapp_status(client: WhatsAppClient = Depends(get_whatsapp_client)) -> dict:
    return await client.status()


@app.get("/whatsapp/qr")
async def whatsapp_qr(client: WhatsAppClient = Depends(get_whatsapp_client)) -> Response:
    png = await client.screenshot_png()
    return Response(content=png, media_type="image/png")


@app.post("/whatsapp/send", response_model=SendResponse)
async def send_message(payload: SendMessageRequest, client: WhatsAppClient = Depends(get_whatsapp_client)) -> SendResponse:
    try:
        phone = await client.send_message(payload.phone, payload.message)
    except Exception as exc:
        raise HTTPException(status_code=409, detail=str(exc)) from exc

    return SendResponse(ok=True, phone=phone, status="sent")


@app.post("/whatsapp/send-quote", response_model=SendResponse)
async def send_quote(payload: SendQuoteRequest, client: WhatsAppClient = Depends(get_whatsapp_client)) -> SendResponse:
    message = build_quote_lead_message(payload.quote)
    try:
        phone = await client.send_message(payload.phone, message)
    except Exception as exc:
        raise HTTPException(status_code=409, detail=str(exc)) from exc

    return SendResponse(ok=True, phone=phone, status="sent")


@app.post("/whatsapp/send-budget", response_model=SendResponse)
async def send_budget(payload: SendBudgetRequest, client: WhatsAppClient = Depends(get_whatsapp_client)) -> SendResponse:
    message = build_budget_message(payload.budget)
    try:
        phone = await client.send_message(payload.phone, message)
    except Exception as exc:
        raise HTTPException(status_code=409, detail=str(exc)) from exc

    return SendResponse(ok=True, phone=phone, status="sent")


@app.post("/whatsapp/logout", response_model=LogoutResponse)
async def logout(
    delete_profile: bool = False,
    client: WhatsAppClient = Depends(get_whatsapp_client),
    settings: Settings = Depends(get_settings),
) -> LogoutResponse:
    await client.logout(delete_profile=delete_profile)
    mode = "delete_profile" if delete_profile else "close"
    message = "Sessão encerrada."
    if delete_profile:
        message = f"Sessão encerrada e perfil removido de {settings.whatsapp_profile_dir}."

    return LogoutResponse(ok=True, mode=mode, message=message)
