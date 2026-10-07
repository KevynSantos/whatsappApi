from functools import lru_cache
from pathlib import Path

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8", extra="ignore")

    app_host: str = Field(default="0.0.0.0", alias="APP_HOST")
    app_port: int = Field(default=8000, alias="APP_PORT")
    whatsapp_profile_dir: Path = Field(default=Path("./data/chromium-profile"), alias="WHATSAPP_PROFILE_DIR")
    whatsapp_headless: bool = Field(default=False, alias="WHATSAPP_HEADLESS")
    whatsapp_slow_mo_ms: int = Field(default=0, alias="WHATSAPP_SLOW_MO_MS")
    whatsapp_navigation_timeout_ms: int = Field(default=90_000, alias="WHATSAPP_NAVIGATION_TIMEOUT_MS")
    whatsapp_action_timeout_ms: int = Field(default=45_000, alias="WHATSAPP_ACTION_TIMEOUT_MS")
    whatsapp_default_country_code: str = Field(default="55", alias="WHATSAPP_DEFAULT_COUNTRY_CODE")


@lru_cache
def get_settings() -> Settings:
    return Settings()
