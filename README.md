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
- `POST /whatsapp/send-quote`: envia para a equipe os dados preenchidos pelo cliente no formulário.
- `POST /whatsapp/send-budget`: alias compatível com o payload de orçamento/lead.
- `POST /whatsapp/logout`: fecha a sessão. Use `?delete_profile=true` para apagar também os dados do Chromium.

## Gerar o ZIP para Deploy

No Windows/PowerShell, rode na pasta `C:\workspace\whatsappApi`:

```powershell
$root = 'C:\workspace\whatsappApi'
$stageRoot = Join-Path $root 'dist-package'
$stage = Join-Path $stageRoot 'whatsapp-api'
$zip = Join-Path $root 'whatsapp-api.zip'
$excludeDirs = @('.git', '.venv', 'data', '__pycache__', '.pytest_cache', '.idea', 'dist-package')
$excludeFiles = @('whatsapp-api.zip', 'config.php', '.DS_Store')

if (Test-Path -LiteralPath $stageRoot) { Remove-Item -LiteralPath $stageRoot -Recurse -Force }
New-Item -ItemType Directory -Path $stage | Out-Null

Get-ChildItem -LiteralPath $root -Force -Recurse -ErrorAction SilentlyContinue |
  Where-Object {
    $relative = $_.FullName.Substring($root.Length).TrimStart([char]'\\')
    $parts = $relative -split '\\'
    $dirExcluded = $false

    foreach ($part in $parts) {
      if ($excludeDirs -contains $part) { $dirExcluded = $true; break }
    }

    -not $dirExcluded -and (-not $_.PSIsContainer) -and ($excludeFiles -notcontains $_.Name) -and ($_.Extension -ne '.pyc')
  } |
  ForEach-Object {
    $relative = $_.FullName.Substring($root.Length).TrimStart([char]'\\')
    $dest = Join-Path $stage $relative
    $destDir = Split-Path -Parent $dest

    if (-not (Test-Path -LiteralPath $destDir)) { New-Item -ItemType Directory -Path $destDir | Out-Null }
    Copy-Item -LiteralPath $_.FullName -Destination $dest -Force
  }

if (Test-Path -LiteralPath $zip) { Remove-Item -LiteralPath $zip -Force }
Compress-Archive -Path (Join-Path $stage '*') -DestinationPath $zip -Force
Remove-Item -LiteralPath $stageRoot -Recurse -Force
```

O arquivo final será criado em:

```text
C:\workspace\whatsappApi\whatsapp-api.zip
```

Esse pacote não leva `api/config.php`, sessão do Chromium, cache Python, `.venv`, `.git` nem arquivos locais da IDE.

## Instalação no Debian

Se você colocou o projeto por `.zip` no servidor:

```bash
cd /var
apt update
apt install -y unzip curl
unzip whatsapp-api.zip -d whatsapp-api
cd whatsapp-api
chmod +x scripts/*.sh
./scripts/install-debian.sh
```

Se você for clonar por Git:

```bash
sudo apt update
sudo apt install -y git
git clone <seu-repositorio> whatsapp-api
cd whatsapp-api
chmod +x scripts/*.sh
./scripts/install-debian.sh
```

## Executar o Projeto

Com o projeto instalado, rode:

```bash
cd /var/whatsapp-api
./scripts/run-with-xvfb.sh
```

Enquanto esse comando estiver aberto, a API estará rodando. Para parar, use `Ctrl+C`.

Por padrão, a API fica disponível em:

```text
http://localhost:8000
```

Se estiver acessando de fora do servidor:

```text
http://SEU_DOMINIO_OU_IP:8000/docs
```

Exemplo:

```text
http://blissmomentos.site:8000/docs
```

Teste rápido pelo servidor:

```bash
curl http://localhost:8000/health
```

Resposta esperada:

```json
{"ok":true}
```

## Rodar em Segundo Plano com systemd

Depois que o teste manual funcionar, configure a aplicação como serviço para ela continuar rodando mesmo depois de fechar o SSH/PuTTY.

Estes comandos assumem que o projeto está em:

```text
/var/whatsapp-api
```

Crie o serviço:

```bash
cat > /etc/systemd/system/whatsapp-api.service <<'EOF'
[Unit]
Description=Story Maker WhatsApp API
After=network.target

[Service]
Type=simple
WorkingDirectory=/var/whatsapp-api
EnvironmentFile=-/var/whatsapp-api/.env
ExecStart=/var/whatsapp-api/scripts/run-with-xvfb.sh
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
```

Para apagar/remover o serviço depois, use:

```bash
systemctl stop whatsapp-api
systemctl disable whatsapp-api
rm /etc/systemd/system/whatsapp-api.service
systemctl daemon-reload
systemctl reset-failed
```

Recarregue o systemd:

```bash
systemctl daemon-reload
```

Inicie a API em segundo plano:

```bash
systemctl start whatsapp-api
```

Verifique o status:

```bash
systemctl status whatsapp-api
```

Teste a API:

```bash
curl http://localhost:8000/health
```

Ver logs em tempo real:

```bash
journalctl -u whatsapp-api -f
```

Parar a API:

```bash
systemctl stop whatsapp-api
```

Reiniciar a API:

```bash
systemctl restart whatsapp-api
```

Habilitar para iniciar automaticamente quando o servidor ligar:

```bash
systemctl enable whatsapp-api
```

Desabilitar a inicialização automática:

```bash
systemctl disable whatsapp-api
```

Se você alterar arquivos do projeto, reinicie o serviço:

```bash
systemctl restart whatsapp-api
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
3. Abra `GET /whatsapp/qr` no navegador, por exemplo `http://blissmomentos.site:8000/whatsapp/qr`.
4. No celular, abra WhatsApp, vá em dispositivos conectados e escaneie o QR Code.
5. Chame `GET /whatsapp/status` até retornar `logged_in: true`.

Pelo terminal do servidor:

```bash
curl -X POST http://localhost:8000/whatsapp/start
curl http://localhost:8000/whatsapp/status
```

O QR Code expira rápido. Se o WhatsApp pedir para verificar a conexão, recarregue `/whatsapp/qr` e escaneie o QR novo.

## Enviar mensagem livre

```bash
curl -X POST http://localhost:8000/whatsapp/send \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "21999999999",
    "message": "Olá Maria! Segue seu orçamento."
  }'
```

## Enviar dados do formulário

```bash
curl -X POST http://localhost:8000/whatsapp/send-quote \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "21999999999",
    "quote": {
      "name": "Maria Silva",
      "email": "maria@email.com",
      "phone": "21988887777",
      "address": "Rua das Flores, 123 - Rio de Janeiro/RJ",
      "eventType": "Aniversário",
      "guestCount": 80,
      "details": "Quero cobertura para stories durante a festa.",
      "quoteId": 1042,
      "adminUrl": "https://blissmomentos.site/admin/orcamentos"
    }
  }'
```

O campo `phone` de fora é o número que vai receber a mensagem. Na integração com o PHP, esse número vem da coluna `phone` da tabela `admins`. O campo `quote.phone` é o telefone informado pelo cliente no formulário. O orçamento é aberto, sem serviço fixo, data ou horário obrigatório.

## Integração com o PHP do Formulário

O arquivo `api/quotes.php` chama automaticamente a API Python depois que o pedido é salvo e o e-mail é disparado.

No `api/config.php`, configure:

```php
'whatsapp' => [
    'enabled' => true,
    'api_url' => 'http://127.0.0.1:8000',
    'timeout_seconds' => 8,
],
```

Campos:

- O destinatário do WhatsApp automático vem da coluna `phone` da tabela `admins`.
- `enabled`: liga/desliga o envio automático por WhatsApp.
- `api_url`: URL interna da API Python. Se PHP e Python estão no mesmo servidor, use `http://127.0.0.1:8000`.
- `timeout_seconds`: tempo máximo para o PHP esperar a API Python responder.

Para o administrador inicial, o `schema.sql` do site cadastra o telefone `+55 21 96440-2414`.

O PHP precisa da extensão `curl` habilitada. No Debian/Ubuntu:
```bash
apt install -y php-curl
systemctl restart apache2
```

Se o servidor usa Nginx/PHP-FPM:

```bash
apt install -y php-curl
systemctl restart php*-fpm
systemctl restart nginx
```

Se o WhatsApp falhar, o cadastro do orçamento não é bloqueado. O erro fica registrado em:

```text
api/debug.log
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
