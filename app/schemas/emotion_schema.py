from typing import Dict, List, Optional
from pydantic import BaseModel, Field


class Base64PredictRequest(BaseModel):
    image_base64: str = Field(..., description="Data URL atau string Base64 dari citra/frame webcam.")
    require_face: bool = Field(default=True, description="Jika True, kembalikan status tanpa prediksi bila wajah tidak terdeteksi.")
    use_tta: bool = Field(default=False, description="Gunakan 5-View Test-Time Augmentation untuk akurasi maksimal.")
    include_gradcam: bool = Field(default=False, description="Sertakan visualisasi Explainable AI Grad-CAM Base64.")


class FaceBoundingBox(BaseModel):
    x: int
    y: int
    width: int
    height: int
    confidence: float
    x_norm: float
    y_norm: float
    width_norm: float
    height_norm: float


class EmotionScoreItem(BaseModel):
    index: int
    emotion: str
    label_id: str
    full_label: str
    probability: float = Field(..., description="Skor probabilitas dalam rentang 0.0 - 1.0")
    percentage: float = Field(..., description="Skor persentase dalam rentang 0.0 - 100.0")


class EmotionPredictionResponse(BaseModel):
    success: bool = True
    face_detected: bool
    faces_count: int = 0
    crop_mode: str = Field(..., description="'face_crop', 'full_image', atau 'none'")
    dominant_emotion: Optional[str] = None
    dominant_label_id: Optional[str] = None
    dominant_full_label: Optional[str] = None
    confidence: Optional[float] = None
    confidence_percentage: Optional[float] = None
    inference_time_ms: float
    used_tta: bool = False
    face_box: Optional[FaceBoundingBox] = None
    probabilities: Dict[str, float] = Field(default_factory=dict)
    scores: List[EmotionScoreItem] = Field(default_factory=list)
    cropped_face_base64: Optional[str] = None
    gradcam_base64: Optional[str] = None
    message: str = "OK"


class HealthResponse(BaseModel):
    status: str
    model_loaded: bool
    face_detector_loaded: bool
    model_name: str
    backbone: str
    head: str
    input_shape: List[int]
    classes: List[str]
