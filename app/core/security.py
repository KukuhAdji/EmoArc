from typing import Optional
from fastapi import Header, HTTPException, status
from app.core.config import settings


async def verify_api_key(x_api_key: Optional[str] = Header(default=None, alias="X-API-Key")) -> None:
    """
    Validates X-API-Key header when REQUIRE_API_KEY=true, or if a key is provided
    and REQUIRE_API_KEY=true. Allows seamless local testing on /docs while supporting
    authenticated Laravel <-> FastAPI communication.
    """
    if not settings.REQUIRE_API_KEY:
        return

    if not x_api_key or x_api_key != settings.FASTAPI_API_KEY:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid or missing X-API-Key header.",
        )
