import base64
import io
import threading
import time
from typing import Optional, Tuple

import cv2
import numpy as np
import onnxruntime as ort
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


def resnet50_preprocess_rgb(rgb_batch: np.ndarray) -> np.ndarray:
    """
    Replikasi presisi keras.applications.resnet50.preprocess_input (mode='caffe')
    dalam NumPy murni: konversi RGB -> BGR lalu kurangi mean ImageNet [103.939, 116.779, 123.68].
    """
    bgr = rgb_batch[..., ::-1].astype(np.float32, copy=True)
    bgr[..., 0] -= 103.939
    bgr[..., 1] -= 116.779
    bgr[..., 2] -= 123.68
    return bgr


class EmotionDetectionService:
    """
    Service inferensi ringan berbasis ONNX Runtime (hemat RAM < 200 MB untuk Render Free Tier):
    - Deteksi wajah: OpenCV YuNet ONNX (320x320)
    - Klasifikasi 7 emosi: Sub-Center ArcFace ResNet-50 v7 (ONNX INT8)
    - Explainable AI: Grad-CAM GAP-Only analitik murni dalam NumPy (ekivalen eksak tf.GradientTape)
    """

    INPUT_SIZE = (224, 224)

    def __init__(self) -> None:
        self.session: Optional[ort.InferenceSession] = None
        self.input_name: str = "face_input"
        self.output_names: list[str] = []
        self.face_detector = None

        # Analytical Grad-CAM weights
        self.bn1_scale: Optional[np.ndarray] = None
        self.fc_kernel: Optional[np.ndarray] = None
        self.bn2_scale: Optional[np.ndarray] = None
        self.arc_w_norm: Optional[np.ndarray] = None

        self._detector_lock = threading.Lock()
        self._inference_lock = threading.Lock()
        self._loaded = False

    @property
    def is_loaded(self) -> bool:
        return self._loaded and self.session is not None

    def load_models(self) -> None:
        if self._loaded:
            return

        model_path = settings.resolved_model_path
        if not model_path.exists():
            raise FileNotFoundError(f"Model ONNX tidak ditemukan pada path: {model_path}")

        # Optimasi ketat memori ONNX Runtime agar aman di bawah 512 MB RAM Render Free
        sess_opts = ort.SessionOptions()
        sess_opts.intra_op_num_threads = 2
        sess_opts.inter_op_num_threads = 1
        sess_opts.enable_mem_pattern = True
        sess_opts.enable_cpu_mem_arena = False
        sess_opts.graph_optimization_level = ort.GraphOptimizationLevel.ORT_ENABLE_ALL

        self.session = ort.InferenceSession(
            str(model_path),
            sess_options=sess_opts,
            providers=["CPUExecutionProvider"],
        )
        self.input_name = self.session.get_inputs()[0].name
        self.output_names = [o.name for o in self.session.get_outputs()]

        # Load bobot analitik Grad-CAM (~1.98 MB)
        gradcam_path = settings.resolved_gradcam_weights_path
        if gradcam_path.exists():
            weights = np.load(str(gradcam_path))
            self.bn1_scale = weights["bn1_scale"].astype(np.float32)
            self.fc_kernel = weights["fc_kernel"].astype(np.float32)
            self.bn2_scale = weights["bn2_scale"].astype(np.float32)
            self.arc_w_norm = weights["arc_w_norm"].astype(np.float32)

        # Warm-up 1x inferensi agar request pertama cepat
        dummy = np.zeros((1, 224, 224, 3), dtype=np.float32)
        _ = self.session.run(["arcface_softmax_probs"], {self.input_name: dummy})

        # Load OpenCV YuNet ONNX Face Detector resolusi tetap (320x320)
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
    def _encode_rgb_to_data_url(rgb_img: np.ndarray, quality: int = 86) -> str:
        pil_img = Image.fromarray(rgb_img.astype(np.uint8))
        buf = io.BytesIO()
        pil_img.save(buf, format="JPEG", quality=quality)
        b64 = base64.b64encode(buf.getvalue()).decode("ascii")
        return f"data:image/jpeg;base64,{b64}"

    def _detect_primary_face(
        self, rgb_img: np.ndarray
    ) -> Tuple[Optional[FaceBoundingBox], int, Optional[np.ndarray]]:
        """Deteksi wajah utama menggunakan YuNet ONNX."""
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

    def _build_5view_tta_views(self, face_rgb: np.ndarray) -> list[np.ndarray]:
        """
        5-View Test-Time Augmentation dijalankan per-view (batch=1) agar puncak
        pemakaian RAM tetap sangat rendah (< 200 MB) di Render Free Tier.
        """
        enlarged = cv2.resize(face_rgb, (248, 248), interpolation=cv2.INTER_LINEAR)
        c_off = (248 - 224) // 2  # 12
        center = enlarged[c_off : c_off + 224, c_off : c_off + 224]
        flip_center = np.fliplr(center)
        top_left = enlarged[0:224, 0:224]
        top_right = enlarged[0:224, 24:248]
        bottom_center = enlarged[24:248, c_off : c_off + 224]
        return [center, flip_center, top_left, top_right, bottom_center]

    def _compute_analytical_gradcam(
        self,
        face_224_rgb: np.ndarray,
        conv_out: np.ndarray,
        emb_bn: np.ndarray,
        target_idx: int,
    ) -> Optional[str]:
        """
        Menghitung Grad-CAM GAP-Only secara analitik (chain-rule eksak dari
        SubCenterArcFaceLayer -> arcface_embedding_bn -> arcface_embedding_fc -> arcface_bn1 -> conv5_block3_out).
        Ekivalen secara matematis dengan tf.GradientTape namun berjalan < 1 ms tanpa TensorFlow.
        """
        if self.bn1_scale is None or self.fc_kernel is None or self.bn2_scale is None or self.arc_w_norm is None:
            return None

        z_norm = float(np.linalg.norm(emb_bn)) + 1e-12
        z_unit = emb_bn / z_norm  # (256,)

        w_class = self.arc_w_norm[:, target_idx, :]  # (256, 3)
        cos_sub = z_unit @ w_class  # (3,)
        best_k = int(np.argmax(cos_sub))
        cos_c = float(cos_sub[best_k])
        w_star = w_class[:, best_k]  # (256,)

        # Turunan kosinus sudut terhadap vektor embedding z sebelum normalisasi L2
        dcos_dz = (w_star - cos_c * z_unit) / z_norm  # (256,)
        dcos_dh = dcos_dz * self.bn2_scale  # (256,)
        dcos_dg = self.fc_kernel @ dcos_dh  # (2048,)
        channel_weights = dcos_dg * self.bn1_scale  # (2048,)

        cam = np.tensordot(conv_out, channel_weights, axes=([-1], [0]))  # (7, 7)
        cam = np.maximum(0.0, cam)

        cam_max = float(np.max(cam))
        if cam_max > 1e-8:
            cam = cam / cam_max

        cam_resized = cv2.resize(cam.astype(np.float32), self.INPUT_SIZE, interpolation=cv2.INTER_CUBIC)
        cam_resized = np.clip(cam_resized, 0.0, 1.0)
        heatmap_bgr = cv2.applyColorMap(np.uint8(255 * cam_resized), cv2.COLORMAP_JET)
        heatmap_rgb = cv2.cvtColor(heatmap_bgr, cv2.COLOR_BGR2RGB)

        blended = cv2.addWeighted(face_224_rgb, 0.58, heatmap_rgb, 0.42, 0)
        return self._encode_rgb_to_data_url(blended, quality=86)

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

        conv_out_single: Optional[np.ndarray] = None
        emb_bn_single: Optional[np.ndarray] = None

        with self._inference_lock:
            if use_tta:
                views = self._build_5view_tta_views(target_rgb)
                probs_accum = np.zeros(7, dtype=np.float32)

                for idx_v, view_rgb in enumerate(views):
                    inp = resnet50_preprocess_rgb(np.expand_dims(view_rgb, axis=0))
                    if idx_v == 0 and include_gradcam:
                        conv_arr, emb_arr, p_arr = self.session.run(
                            ["conv5_block3_out", "arcface_embedding_bn", "arcface_softmax_probs"],
                            {self.input_name: inp},
                        )
                        conv_out_single = conv_arr[0]
                        emb_bn_single = emb_arr[0]
                        probs_accum += p_arr[0]
                    else:
                        (p_arr,) = self.session.run(["arcface_softmax_probs"], {self.input_name: inp})
                        probs_accum += p_arr[0]

                probs = probs_accum / float(len(views))
            else:
                inp = resnet50_preprocess_rgb(np.expand_dims(face_224, axis=0))
                if include_gradcam:
                    conv_arr, emb_arr, p_arr = self.session.run(
                        ["conv5_block3_out", "arcface_embedding_bn", "arcface_softmax_probs"],
                        {self.input_name: inp},
                    )
                    conv_out_single = conv_arr[0]
                    emb_bn_single = emb_arr[0]
                    probs = p_arr[0]
                else:
                    (p_arr,) = self.session.run(["arcface_softmax_probs"], {self.input_name: inp})
                    probs = p_arr[0]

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
        gradcam_b64 = (
            self._compute_analytical_gradcam(face_224, conv_out_single, emb_bn_single, top_idx)
            if (include_gradcam and conv_out_single is not None and emb_bn_single is not None)
            else None
        )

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
