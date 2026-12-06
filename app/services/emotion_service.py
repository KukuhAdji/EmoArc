import base64
import io
import threading
import time
from typing import Optional, Tuple

# Import custom_layers terlebih dahulu agar KERAS_HOME dan serialisasi terdaftar
from app.services.custom_layers import ArcFaceScaleSoftmax, SubCenterArcFaceLayer  # noqa: F401

import cv2
import keras
import numpy as np
import tensorflow as tf
from keras.applications.resnet50 import preprocess_input
from PIL import Image

from app.core.config import settings
from app.schemas.emotion_schema import (
    EmotionPredictionResponse,
    EmotionScoreItem,
    FaceBoundingBox,
)

EMOTION_CLASSES = [
    {"index": 0, "emotion": "Angry", "label_id": "Marah", "full_label": "Angry (Marah)"},
    {"index": 1, "emotion": "Disgust", "label_id": "Jijik", "full_label": "Disgust (Jijik)"},
    {"index": 2, "emotion": "Fear", "label_id": "Takut", "full_label": "Fear (Takut)"},
    {"index": 3, "emotion": "Happy", "label_id": "Senang", "full_label": "Happy (Senang)"},
    {"index": 4, "emotion": "Neutral", "label_id": "Netral", "full_label": "Neutral (Netral)"},
    {"index": 5, "emotion": "Sad", "label_id": "Sedih", "full_label": "Sad (Sedih)"},
    {"index": 6, "emotion": "Surprise", "label_id": "Terkejut", "full_label": "Surprise (Terkejut)"},
]


class EmotionDetectionService:
    """
    Service utama untuk deteksi wajah (YuNet ONNX), ekstraksi fitur ResNet50,
    inferensi Sub-Center ArcFace (single-view & 5-view TTA), serta visualisasi Grad-CAM XAI.
    """

    INPUT_SIZE = (224, 224)

    def __init__(self) -> None:
        self.model: Optional[keras.Model] = None
        self._fast_predict = None
        self.gradcam_model: Optional[keras.Model] = None
        self.face_detector = None
        self._detector_lock = threading.Lock()
        self._loaded = False

    @property
    def is_loaded(self) -> bool:
        return self._loaded and self.model is not None

    def load_models(self) -> None:
        if self._loaded:
            return

        model_path = settings.resolved_model_path
        if not model_path.exists():
            raise FileNotFoundError(f"Model Keras tidak ditemukan pada path: {model_path}")

        self.model = keras.models.load_model(str(model_path), compile=False)

        # Sub-model & compiled @tf.function untuk Explainable AI (Grad-CAM GAP-Only pada conv5_block3_out)
        self.gradcam_model = keras.Model(
            inputs=self.model.inputs,
            outputs=[
                self.model.get_layer("conv5_block3_out").output,
                self.model.get_layer("arcface_cosine_head").output,
            ],
        )

        @tf.function(
            input_signature=[
                tf.TensorSpec(shape=[1, 224, 224, 3], dtype=tf.float32),
                tf.TensorSpec(shape=[], dtype=tf.int32),
            ]
        )
        def _compute_cam(inp_tensor, class_idx):
            with tf.GradientTape() as tape:
                conv_out, cosine_logits = self.gradcam_model(inp_tensor, training=False)
                target_score = cosine_logits[:, class_idx]
            grads = tape.gradient(target_score, conv_out)
            weights = tf.reduce_mean(grads, axis=(1, 2), keepdims=True)
            return tf.nn.relu(tf.reduce_sum(conv_out * weights, axis=-1))[0]

        self._gradcam_fn = _compute_cam

        # Kompilasi graph C++ TensorFlow (@tf.function) untuk inferensi berkecepatan tinggi (~55ms)
        self._fast_predict = tf.function(
            lambda x: self.model(x, training=False),
            input_signature=[tf.TensorSpec(shape=[None, 224, 224, 3], dtype=tf.float32)],
        )

        # Warm-up graph TensorFlow agar request pertama langsung cepat (~58ms)
        dummy = np.zeros((1, 224, 224, 3), dtype=np.float32)
        _ = self._fast_predict(dummy)
        _ = self._gradcam_fn(tf.constant(dummy, dtype=tf.float32), tf.constant(0, dtype=tf.int32))

        # Load OpenCV YuNet ONNX Face Detector dengan resolusi tetap (320x320)
        # agar kompatibel penuh & cepat pada graph engine OpenCV 5.x tanpa setInputSize dinamis
        yunet_path = settings.resolved_yunet_path
        if yunet_path.exists():
            self.face_detector = cv2.FaceDetectorYN.create(
                str(yunet_path),
                "",
                (320, 320),
                0.55,
                0.3,
                5000,
            )

        self._loaded = True

    @staticmethod
    def decode_image_bytes(raw_bytes: bytes) -> np.ndarray:
        """Decode bytes gambar ke array RGB uint8."""
        pil_img = Image.open(io.BytesIO(raw_bytes)).convert("RGB")
        return np.array(pil_img, dtype=np.uint8)

    @staticmethod
    def decode_base64_image(data_str: str) -> np.ndarray:
        """Decode string Base64 (dengan atau tanpa prefix data:image/...) ke array RGB uint8."""
        if "," in data_str:
            data_str = data_str.split(",", 1)[1]
        raw_bytes = base64.b64decode(data_str)
        return EmotionDetectionService.decode_image_bytes(raw_bytes)

    @staticmethod
    def _encode_rgb_to_data_url(rgb_img: np.ndarray, quality: int = 88) -> str:
        pil_img = Image.fromarray(rgb_img.astype(np.uint8))
        buf = io.BytesIO()
        pil_img.save(buf, format="JPEG", quality=quality)
        b64 = base64.b64encode(buf.getvalue()).decode("ascii")
        return f"data:image/jpeg;base64,{b64}"

    def _detect_primary_face(
        self, rgb_img: np.ndarray
    ) -> Tuple[Optional[FaceBoundingBox], int, Optional[np.ndarray]]:
        """
        Deteksi wajah utama menggunakan YuNet ONNX.
        Mengembalikan (FaceBoundingBox | None, jumlah_wajah, cropped_face_rgb | None).
        """
        if self.face_detector is None:
            return None, 0, None

        h_orig, w_orig = rgb_img.shape[:2]
        bgr_orig = cv2.cvtColor(rgb_img, cv2.COLOR_RGB2BGR)

        det_w, det_h = 320, 320
        bgr_det = cv2.resize(bgr_orig, (det_w, det_h), interpolation=cv2.INTER_AREA)

        with self._detector_lock:
            _, faces = self.face_detector.detect(bgr_det)

        if faces is None or len(faces) == 0:
            return None, 0, None

        faces_count = int(len(faces))

        # Pilih wajah terbesar * skor kepercayaan
        best_face = max(
            faces,
            key=lambda f: float(max(1.0, f[2]) * max(1.0, f[3]) * float(f[-1])),
        )

        scale_x = float(w_orig) / float(det_w)
        scale_y = float(h_orig) / float(det_h)
        fx = float(best_face[0]) * scale_x
        fy = float(best_face[1]) * scale_y
        fw = float(best_face[2]) * scale_x
        fh = float(best_face[3]) * scale_y
        conf = float(best_face[-1])

        # Tight crop (2% margin) selaras dengan AffectNet Aligned & RAF-DB
        pad_x = fw * 0.02
        pad_y = fh * 0.02
        x0 = max(0, int(round(fx - pad_x)))
        y0 = max(0, int(round(fy - pad_y)))
        x1 = min(w_orig, int(round(fx + fw + pad_x)))
        y1 = min(h_orig, int(round(fy + fh + pad_y)))

        box_w = max(1, x1 - x0)
        box_h = max(1, y1 - y0)

        face_crop = rgb_img[y0:y1, x0:x1]
        if face_crop.size == 0:
            return None, 0, None

        bbox = FaceBoundingBox(
            x=x0,
            y=y0,
            width=box_w,
            height=box_h,
            confidence=round(conf, 4),
            x_norm=round(x0 / float(w_orig), 4),
            y_norm=round(y0 / float(h_orig), 4),
            width_norm=round(box_w / float(w_orig), 4),
            height_norm=round(box_h / float(h_orig), 4),
        )
        return bbox, faces_count, face_crop

    def _build_5view_tta_batch(self, face_rgb: np.ndarray) -> np.ndarray:
        """
        5-View Test-Time Augmentation sesuai evaluasi notebook (Acc: 86.25%):
        Center, Flip Horizontal, Top-Left, Top-Right, Bottom-Center pada skala 248->224.
        """
        enlarged = cv2.resize(face_rgb, (248, 248), interpolation=cv2.INTER_LINEAR)
        c_off = (248 - 224) // 2  # 12
        center = enlarged[c_off : c_off + 224, c_off : c_off + 224]
        flip_center = np.fliplr(center)
        top_left = enlarged[0:224, 0:224]
        top_right = enlarged[0:224, 24:248]
        bottom_center = enlarged[24:248, c_off : c_off + 224]

        views = np.stack([center, flip_center, top_left, top_right, bottom_center], axis=0).astype(np.float32)
        return preprocess_input(views)

    def _compute_gradcam_overlay(self, face_224_rgb: np.ndarray, target_idx: int) -> Optional[str]:
        """Menghasilkan overlay Grad-CAM GAP-Only pada citra wajah 224x224."""
        if not hasattr(self, "_gradcam_fn") or self._gradcam_fn is None:
            return None

        inp = preprocess_input(np.expand_dims(face_224_rgb.astype(np.float32).copy(), axis=0))
        cam = self._gradcam_fn(
            tf.constant(inp, dtype=tf.float32),
            tf.constant(target_idx, dtype=tf.int32),
        ).numpy()

        cam_max = float(np.max(cam))
        if cam_max > 1e-8:
            cam = cam / cam_max

        cam_resized = cv2.resize(cam, self.INPUT_SIZE, interpolation=cv2.INTER_CUBIC)
        heatmap_bgr = cv2.applyColorMap(np.uint8(255 * cam_resized), cv2.COLORMAP_JET)
        heatmap_rgb = cv2.cvtColor(heatmap_bgr, cv2.COLOR_BGR2RGB)

        blended = cv2.addWeighted(face_224_rgb, 0.58, heatmap_rgb, 0.42, 0)
        return self._encode_rgb_to_data_url(blended, quality=88)

    def predict_emotion(
        self,
        rgb_img: np.ndarray,
        require_face: bool = False,
        use_tta: bool = False,
        include_gradcam: bool = False,
        include_cropped_face: bool = True,
    ) -> EmotionPredictionResponse:
        if not self.is_loaded:
            self.load_models()

        t_start = time.perf_counter()

        bbox, faces_count, face_crop = self._detect_primary_face(rgb_img)

        if bbox is not None and face_crop is not None:
            face_detected = True
            crop_mode = "face_crop"
            target_rgb = face_crop
        elif require_face:
            elapsed = round((time.perf_counter() - t_start) * 1000.0, 2)
            return EmotionPredictionResponse(
                success=True,
                face_detected=False,
                faces_count=0,
                crop_mode="none",
                inference_time_ms=elapsed,
                used_tta=False,
                message="Wajah belum terdeteksi pada frame kamera. Posisikan wajah menghadap kamera dengan pencahayaan cukup.",
            )
        else:
            face_detected = False
            crop_mode = "full_image"
            target_rgb = rgb_img

        face_224 = cv2.resize(target_rgb, self.INPUT_SIZE, interpolation=cv2.INTER_LINEAR)

        if use_tta:
            batch_inp = self._build_5view_tta_batch(target_rgb)
            preds = self._fast_predict(batch_inp).numpy()
            probs = np.mean(preds, axis=0)
        else:
            single_inp = preprocess_input(np.expand_dims(face_224.astype(np.float32).copy(), axis=0))
            probs = self._fast_predict(single_inp).numpy()[0]

        probs = probs / (float(np.sum(probs)) + 1e-8)
        top_idx = int(np.argmax(probs))
        top_meta = EMOTION_CLASSES[top_idx]
        top_prob = float(probs[top_idx])

        scores = []
        prob_dict = {}
        for item in EMOTION_CLASSES:
            idx = item["index"]
            p = float(probs[idx])
            prob_dict[item["emotion"]] = round(p, 6)
            scores.append(
                EmotionScoreItem(
                    index=idx,
                    emotion=item["emotion"],
                    label_id=item["label_id"],
                    full_label=item["full_label"],
                    probability=round(p, 6),
                    percentage=round(p * 100.0, 2),
                )
            )

        scores_sorted = sorted(scores, key=lambda s: s.probability, reverse=True)

        cropped_b64 = self._encode_rgb_to_data_url(face_224) if include_cropped_face else None
        gradcam_b64 = self._compute_gradcam_overlay(face_224, top_idx) if include_gradcam else None

        elapsed = round((time.perf_counter() - t_start) * 1000.0, 2)

        return EmotionPredictionResponse(
            success=True,
            face_detected=face_detected,
            faces_count=faces_count,
            crop_mode=crop_mode,
            dominant_emotion=top_meta["emotion"],
            dominant_label_id=top_meta["label_id"],
            dominant_full_label=top_meta["full_label"],
            confidence=round(top_prob, 6),
            confidence_percentage=round(top_prob * 100.0, 2),
            inference_time_ms=elapsed,
            used_tta=use_tta,
            face_box=bbox,
            probabilities=prob_dict,
            scores=scores_sorted,
            cropped_face_base64=cropped_b64,
            gradcam_base64=gradcam_b64,
            message="Analisis ekspresi wajah berhasil." if face_detected else "Wajah spesifik tidak terdeteksi oleh YuNet; analisis dilakukan pada citra penuh.",
        )


emotion_service = EmotionDetectionService()
