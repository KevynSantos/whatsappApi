import asyncio
import re
import shutil
from pathlib import Path
from urllib.parse import quote

from playwright.async_api import BrowserContext, Error, Page, Playwright, async_playwright

from app.settings import Settings


class WhatsAppClient:
    def __init__(self, settings: Settings):
        self._settings = settings
        self._playwright: Playwright | None = None
        self._context: BrowserContext | None = None
        self._page: Page | None = None
        self._lock = asyncio.Lock()

    async def start(self) -> None:
        async with self._lock:
            if self._context and self._page:
                return

            self._settings.whatsapp_profile_dir.mkdir(parents=True, exist_ok=True)
            self._playwright = await async_playwright().start()
            self._context = await self._playwright.chromium.launch_persistent_context(
                user_data_dir=str(self._settings.whatsapp_profile_dir),
                headless=self._settings.whatsapp_headless,
                slow_mo=self._settings.whatsapp_slow_mo_ms,
                args=[
                    "--disable-dev-shm-usage",
                    "--no-sandbox",
                    "--disable-setuid-sandbox",
                    "--disable-gpu",
                ],
            )
            self._context.set_default_navigation_timeout(self._settings.whatsapp_navigation_timeout_ms)
            self._context.set_default_timeout(self._settings.whatsapp_action_timeout_ms)
            self._page = self._context.pages[0] if self._context.pages else await self._context.new_page()
            await self._open_whatsapp()

    async def stop(self) -> None:
        async with self._lock:
            await self._stop_unlocked()

    async def logout(self, delete_profile: bool = False) -> None:
        async with self._lock:
            if self._page:
                try:
                    await self._page.goto("https://web.whatsapp.com", wait_until="domcontentloaded")
                    menu = self._page.locator('[aria-label="Menu"], [data-icon="menu"]').first
                    if await menu.count():
                        await menu.click()
                        logout = self._page.get_by_text(re.compile("Sair|Log out", re.IGNORECASE)).first
                        if await logout.count():
                            await logout.click()
                            confirm = self._page.get_by_role("button", name=re.compile("Sair|Log out", re.IGNORECASE)).first
                            if await confirm.count():
                                await confirm.click()
                except Error:
                    pass

            await self._stop_unlocked()

            if delete_profile and self._settings.whatsapp_profile_dir.exists():
                shutil.rmtree(self._settings.whatsapp_profile_dir)

    async def status(self) -> dict:
        await self.start()
        assert self._page
        async with self._lock:
            return await self._status_from_page(self._page)

    async def screenshot_png(self) -> bytes:
        await self.start()
        assert self._page
        async with self._lock:
            await self._open_whatsapp()
            return await self._page.screenshot(full_page=True, type="png")

    async def send_message(self, phone: str, message: str) -> str:
        await self.start()
        assert self._page

        normalized_phone = self.normalize_phone(phone)
        url = f"https://web.whatsapp.com/send?phone={normalized_phone}&text={quote(message, safe='')}"

        async with self._lock:
            await self._page.goto(url, wait_until="domcontentloaded")
            await self._wait_until_ready_for_send()
            compose_box = self._page.locator('footer [contenteditable="true"]').last
            await compose_box.wait_for(state="visible")
            await compose_box.click()
            await compose_box.press("Enter")
            await self._page.wait_for_timeout(1500)
            return normalized_phone

    def normalize_phone(self, phone: str) -> str:
        digits = re.sub(r"\D", "", phone)
        country_code = re.sub(r"\D", "", self._settings.whatsapp_default_country_code)

        if not digits:
            raise ValueError("phone must contain digits")

        if not digits.startswith(country_code) and len(digits) <= 11:
            digits = f"{country_code}{digits}"

        return digits

    async def _open_whatsapp(self) -> None:
        assert self._page
        if not self._page.url.startswith("https://web.whatsapp.com"):
            await self._page.goto("https://web.whatsapp.com", wait_until="domcontentloaded")

    async def _wait_until_ready_for_send(self) -> None:
        assert self._page
        qr = self._page.locator('canvas, [data-testid="qrcode"], [data-ref]').first
        message_box = self._page.locator('footer [contenteditable="true"]').last
        invalid_phone = self._page.get_by_text(re.compile("número de telefone|phone number|invalid", re.IGNORECASE)).first

        for _ in range(90):
            if await message_box.count() and await message_box.is_visible():
                return
            if await invalid_phone.count() and await invalid_phone.is_visible():
                raise RuntimeError("WhatsApp rejected this phone number")
            if await qr.count() and await qr.is_visible():
                raise RuntimeError("WhatsApp is not logged in; open /whatsapp/qr and scan the QR Code")
            await self._page.wait_for_timeout(1000)

        raise TimeoutError("Timed out waiting for WhatsApp message box")

    async def _status_from_page(self, page: Page) -> dict:
        await self._open_whatsapp()
        qr = page.locator('canvas, [data-testid="qrcode"], [data-ref]').first
        logged_in_selector = page.locator('[aria-label="Lista de conversas"], [aria-label="Chat list"], footer [contenteditable="true"]').first

        logged_in = bool(await logged_in_selector.count() and await logged_in_selector.is_visible())
        needs_qr = not logged_in and bool(await qr.count() and await qr.is_visible())

        return {
            "browser_started": self._context is not None,
            "logged_in": logged_in,
            "needs_qr": needs_qr,
            "current_url": page.url,
        }

    async def _stop_unlocked(self) -> None:
        if self._context:
            await self._context.close()
        if self._playwright:
            await self._playwright.stop()

        self._context = None
        self._playwright = None
        self._page = None
