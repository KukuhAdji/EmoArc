# EmoArc AI — ArcFace ResNet50 Emotion Detection API (Railway Ready)

Backend FastAPI untuk sistem **Deteksi Emosi Wajah Menggunakan Sub-Center ArcFace dengan basis ResNet50** (dataset AffectNet & RAF-DB / RF DAB), dioptimalkan menggunakan **ONNX Runtime (INT8 ~24 MB)** + **OpenCV YuNet ONNX** + **Explainable AI Grad-CAM GAP-Only analitik** (~149 MB RAM) sehingga sangat ringan dan cepat di-deploy pada **Railway**.

## Menjalankan Secara Lokal
```powershell
.\venv\Scripts\python.exe main.py
```

## Endpoint Utama
- `GET /api/v1/health` — Cek status server & kesiapan model
- `POST /api/v1/predict` — Prediksi emosi wajah dari file gambar (mendukung 5-View TTA & Grad-CAM)
- `POST /api/v1/predict-base64` — Prediksi ekspresi real-time dari frame webcam Base64
- `GET /docs` — Dokumentasi interaktif Swagger UI
