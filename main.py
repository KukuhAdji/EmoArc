import os

os.environ["TF_ENABLE_ONEDNN_OPTS"] = "0"

from contextlib import asynccontextmanager
import uvicorn
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from app.core.config import settings
from app.routes.emotion_route import router as emotion_router
from app.services.emotion_service import emotion_service


@asynccontextmanager
async def lifespan(app: FastAPI):
    print(f"[EmoArc FastAPI] Memuat model ArcFace ResNet50 dari: {settings.resolved_model_path} ...")
    emotion_service.load_models()
    print("[EmoArc FastAPI] Model ArcFace ResNet50 & YuNet ONNX siap melayani inferensi!")
    yield


app = FastAPI(
    title=settings.APP_NAME,
    version=settings.APP_VERSION,
    description=(
        "REST API Deteksi Emosi Wajah Menggunakan Sub-Center ArcFace dengan basis ResNet50 "
        "pada dataset AffectNet & RAF-DB (RF DAB), dilengkapi deteksi wajah YuNet dan Explainable AI Grad-CAM."
    ),
    lifespan=lifespan,
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=settings.cors_origins + ["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(emotion_router)


@app.get("/", tags=["Root"])
async def root():
    return {
        "service": settings.APP_NAME,
        "version": settings.APP_VERSION,
        "docs": "/docs",
        "health": "/api/v1/health",
    }


if __name__ == "__main__":
    uvicorn.run(
        "main:app",
        host=settings.HOST,
        port=settings.PORT,
        reload=False,
    )
