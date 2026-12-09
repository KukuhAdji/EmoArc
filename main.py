import os
from contextlib import asynccontextmanager
import uvicorn
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from app.core.config import settings
from app.routes.emotion_route import router as emotion_router
from app.services.emotion_service import emotion_service


@asynccontextmanager
async def lifespan(app: FastAPI):
    print(f"[EmoArc FastAPI] Memuat model ONNX ArcFace ResNet50 dari: {settings.resolved_model_path} ...")
    emotion_service.load_models()
    print("[EmoArc FastAPI] Model ONNX ArcFace ResNet50 & YuNet siap melayani inferensi!")
    yield


app = FastAPI(
    title=settings.APP_NAME,
    version=settings.APP_VERSION,
    description=(
        "REST API Deteksi Emosi Wajah Menggunakan Sub-Center ArcFace dengan basis ResNet50 "
        "pada dataset AffectNet & RAF-DB (RF DAB) berbasis ONNX Runtime (hemat RAM untuk Render Free), "
        "dilengkapi deteksi wajah YuNet dan Explainable AI Grad-CAM."
    ),
    lifespan=lifespan,
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=False,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(emotion_router)


@app.get("/", tags=["Root"])
async def root():
    return {
        "service": settings.APP_NAME,
        "version": settings.APP_VERSION,
        "runtime": "onnxruntime-int8",
        "docs": "/docs",
        "health": "/api/v1/health",
    }


if __name__ == "__main__":
    port = int(os.environ.get("PORT", settings.PORT))
    uvicorn.run(
        "main:app",
        host=settings.HOST,
        port=port,
        reload=False,
    )
