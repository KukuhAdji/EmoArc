from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile, status
from fastapi.concurrency import run_in_threadpool

from app.core.security import verify_api_key
from app.schemas.emotion_schema import (
    Base64PredictRequest,
    EmotionPredictionResponse,
    HealthResponse,
)
from app.services.emotion_service import EMOTION_CLASSES, emotion_service

router = APIRouter(prefix="/api/v1", tags=["Emotion Detection"])


@router.get("/health", response_model=HealthResponse, summary="Cek status layanan & model AI")
async def health_check() -> HealthResponse:
    return HealthResponse(
        status="ok" if emotion_service.is_loaded else "initializing",
        model_loaded=emotion_service.is_loaded,
        face_detector_loaded=emotion_service.face_detector is not None,
        model_name="Healthy_HighAcc_ArcFace_ResNet50_Inference_v7",
        backbone="ResNet-50 (ImageNet + Dual Dataset Fine-tuned)",
        head="SubCenterArcFaceLayer (K=3, C=7) + ArcFaceScaleSoftmax (s=14.0)",
        input_shape=[224, 224, 3],
        classes=[c["emotion"] for c in EMOTION_CLASSES],
    )


@router.post(
    "/predict",
    response_model=EmotionPredictionResponse,
    dependencies=[Depends(verify_api_key)],
    summary="Prediksi emosi wajah dari unggahan file gambar",
)
async def predict_from_upload(
    file: UploadFile = File(..., description="File gambar wajah (JPG, PNG, WEBP)"),
    use_tta: bool = Form(default=True, description="Aktifkan 5-View TTA untuk unggahan foto"),
    include_gradcam: bool = Form(default=True, description="Sertakan heatmap Explainable AI Grad-CAM"),
    require_face: bool = Form(default=False, description="Wajibkan deteksi bounding box wajah"),
) -> EmotionPredictionResponse:
    if not file.content_type or not file.content_type.startswith("image/"):
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail="Format file tidak valid. Harap unggah file citra (JPEG, PNG, atau WEBP).",
        )

    try:
        raw_bytes = await file.read()
        if not raw_bytes:
            raise ValueError("File gambar kosong.")
        rgb_img = emotion_service.decode_image_bytes(raw_bytes)
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"Gagal membaca citra yang diunggah: {exc}",
        ) from exc

    try:
        return await run_in_threadpool(
            emotion_service.predict_emotion,
            rgb_img=rgb_img,
            require_face=require_face,
            use_tta=use_tta,
            include_gradcam=include_gradcam,
            include_cropped_face=True,
        )
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Terjadi kesalahan saat inferensi model ArcFace ResNet50: {exc}",
        ) from exc


@router.post(
    "/predict-base64",
    response_model=EmotionPredictionResponse,
    dependencies=[Depends(verify_api_key)],
    summary="Prediksi emosi wajah dari frame webcam (Base64)",
)
def predict_from_base64(payload: Base64PredictRequest) -> EmotionPredictionResponse:
    try:
        rgb_img = emotion_service.decode_base64_image(payload.image_base64)
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"Format Base64 gambar tidak valid: {exc}",
        ) from exc

    try:
        return emotion_service.predict_emotion(
            rgb_img=rgb_img,
            require_face=payload.require_face,
            use_tta=payload.use_tta,
            include_gradcam=payload.include_gradcam,
            include_cropped_face=payload.include_gradcam,
        )
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Gagal menjalankan inferensi frame: {exc}",
        ) from exc
