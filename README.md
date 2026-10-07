# Story Maker WhatsApp API

API em Python para uma story maker/video maker enviar orçamentos pelo WhatsApp Web usando Chromium controlado pelo Playwright.

O projeto abre uma instância persistente do Chromium, acessa `https://web.whatsapp.com`, permite visualizar o QR Code pela API e envia mensagens para contatos específicos. A sessão fica salva em `data/chromium-profile`, então o QR Code precisa ser escaneado apenas na primeira conexão ou depois de logout com remoção do perfil.

> Observação: esta automação usa WhatsApp Web, não a API oficial da Meta. É adequada para MVP com baixo volume e mensagens individualizadas, mas não deve ser usada para disparos em massa.

## Endpoints

- `GET /health`: verifica se a API está de pé.
- `POST /whatsapp/start`: inicia Chromium e abre WhatsApp Web.
- `GET /whatsapp/status`: informa se está logado ou se precisa escanear QR Code.
- `GET /whatsapp/qr`: retorna uma imagem PNG da tela do WhatsApp Web para o usuário escanear o QR Code.
- `POST /whatsapp/send`: envia uma mensagem livre.
- `POST /whatsapp/send-budget`: monta e envia uma mensagem de orçamento.
- `POST /whatsapp/logout`: fecha a sessão. Use `?delete_profile=true` para apagar também os dados do Chromium.

## Instalação no Debian

```bash
sudo apt update
sudo apt install -y git
git clone <seu-repositorio> whatsapp-api
cd whatsapp-api
chmod +x scripts/*.sh
./scripts/install-debian.sh
```

Para rodar:

```bash
./scripts/run-with-xvfb.sh
```

A API ficará disponível em:

```text
http://localhost:8000
```

Documentação interativa:

```text
http://localhost:8000/docs
```

## Docker opcional

```bash
docker build -t story-maker-whatsapp-api .
docker run --rm -p 8000:8000 -v "$PWD/data:/app/data" story-maker-whatsapp-api
```

O volume em `data/` preserva o perfil do Chromium e mantém a sessão do WhatsApp entre reinícios.

## Primeiro login no WhatsApp

1. Inicie a API.
2. Chame `POST /whatsapp/start`.
3. Abra `GET /whatsapp/qr` no navegador.
4. No celular, abra WhatsApp, vá em dispositivos conectados e escaneie o QR Code.
5. Chame `GET /whatsapp/status` até retornar `logged_in: true`.

## Enviar mensagem livre

```bash
curl -X POST http://localhost:8000/whatsapp/send \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "21999999999",
    "message": "Olá Maria! Segue seu orçamento."
  }'
```

## Enviar orçamento

```bash
curl -X POST http://localhost:8000/whatsapp/send-budget \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "21999999999",
    "budget": {
      "client_name": "Maria",
      "service_name": "vídeo institucional",
      "total_value": "R$ 1.850,00",
      "budget_link": "https://example.com/orcamento/1042",
      "notes": "Inclui captação, edição e entrega em 7 dias úteis."
    }
  }'
```

## Logout e limpeza

Fechar a sessão:

```bash
curl -X POST http://localhost:8000/whatsapp/logout
```

Fechar e apagar o perfil do Chromium:

```bash
curl -X POST "http://localhost:8000/whatsapp/logout?delete_profile=true"
```

## Variáveis de ambiente

Copie `.env.example` para `.env` e ajuste quando necessário.

```env
APP_HOST=0.0.0.0
APP_PORT=8000
WHATSAPP_PROFILE_DIR=./data/chromium-profile
WHATSAPP_HEADLESS=false
WHATSAPP_DEFAULT_COUNTRY_CODE=55
```

Em servidor Debian sem interface gráfica, mantenha `WHATSAPP_HEADLESS=false` e use `scripts/run-with-xvfb.sh`. O Chromium roda em uma tela virtual para o WhatsApp Web funcionar de forma mais parecida com um navegador real.
