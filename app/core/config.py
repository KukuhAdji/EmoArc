from pathlib import Path
from typing import List
from pydantic_settings import BaseSettings, SettingsConfigDict

BASE_DIR = Path(__file__).resolve().parent.parent.parent


class Settings(BaseSettings):
    APP_NAME: str = "EmoArc AI — ArcFace ResNet50 Emotion Detection API"
    APP_VERSION: str = "1.1.0"
    HOST: str = "0.0.0.0"
    PORT: int = 8001
    FASTAPI_API_KEY: str = "emoarc-secret-api-key-2026"
    REQUIRE_API_KEY: bool = False
    ALLOWED_ORIGINS: str = "http://127.0.0.1:8000,http://localhost:8000"
    MODEL_PATH: str = "models/arcface_resnet50_v7_int8.onnx"
    GRADCAM_WEIGHTS_PATH: str = "models/gradcam_head_weights.npz"
    YUNET_MODEL_PATH: str = "models/face_detection_yunet_2023mar.onnx"

    model_config = SettingsConfigDict(
        env_file=str(BASE_DIR / ".env"),
        env_file_encoding="utf-8",
        extra="ignore",
    )

    @property
    def cors_origins(self) -> List[str]:
        return [o.strip() for o in self.ALLOWED_ORIGINS.split(",") if o.strip()]

    @property
    def resolved_model_path(self) -> Path:
        p = Path(self.MODEL_PATH)
        return p if p.is_absolute() else (BASE_DIR / p)

    @property
    def resolved_gradcam_weights_path(self) -> Path:
        p = Path(self.GRADCAM_WEIGHTS_PATH)
        return p if p.is_absolute() else (BASE_DIR / p)

    @property
    def resolved_yunet_path(self) -> Path:
        p = Path(self.YUNET_MODEL_PATH)
        return p if p.is_absolute() else (BASE_DIR / p)


settings = Settings()
