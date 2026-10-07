FROM python:3.12-slim-bookworm

WORKDIR /app

COPY requirements.txt .
RUN apt-get update \
    && apt-get install -y --no-install-recommends xvfb \
    && pip install --no-cache-dir --upgrade pip \
    && pip install --no-cache-dir -r requirements.txt \
    && playwright install chromium \
    && playwright install-deps chromium \
    && rm -rf /var/lib/apt/lists/*

COPY . .

ENV APP_HOST=0.0.0.0
ENV APP_PORT=8000
ENV DISPLAY=:99
ENV WHATSAPP_PROFILE_DIR=/app/data/chromium-profile
ENV WHATSAPP_HEADLESS=false

EXPOSE 8000

CMD ["bash", "./scripts/run-with-xvfb.sh"]
