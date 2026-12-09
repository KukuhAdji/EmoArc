@extends('layouts.app')

@section('title', 'Scan Emosi Wajah — EmoArc AI (ArcFace & ResNet50)')

@section('content')
    <section class="relative py-10 lg:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <!-- Header & Live FastAPI Status -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-2 font-futuristic text-[11px] uppercase tracking-widest text-sky-400 px-3 py-1 rounded-full bg-sky-500/10 border border-sky-400/25">
                            <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                            Sub-Center ArcFace • ResNet50 v7
                        </span>

                        <!-- Live FastAPI Health Badge -->
                        <button type="button"
                                id="fastapi-status-badge"
                                title="Klik untuk memeriksa ulang koneksi FastAPI"
                                class="inline-flex items-center gap-2 font-mono-tech text-[11px] px-3 py-1 rounded-full bg-slate-800/80 border border-sky-400/25 text-slate-300 cursor-pointer transition hover:border-sky-400/50">
                            <span id="fastapi-status-dot" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <span id="fastapi-status-text">Memeriksa koneksi FastAPI...</span>
                        </button>
                    </div>

                    <h1 class="font-display text-2xl sm:text-4xl font-bold text-white">
                        Modul <span class="text-gradient-neural font-futuristic">Scan Emosi Wajah</span>
                    </h1>
                    <p class="text-sm text-slate-300/85 max-w-2xl">
                        Deteksi ekspresi wajah secara <em>real-time</em> melalui kamera perangkat atau unggah citra wajah menggunakan arsitektur <strong>Sub-Center ArcFace + ResNet50</strong> (AffectNet &amp; RF DAB) lengkap dengan visualisasi <strong>Explainable AI (Grad-CAM)</strong>.
                    </p>
                </div>

                <a href="{{ route('landing') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full glass-navy hover:border-sky-400/50 text-xs font-display font-semibold text-sky-200 transition self-start md:self-auto">
                    <span>&larr; Kembali ke Beranda</span>
                </a>
            </div>

            <!-- Error / Info Alert Banner -->
            <div id="scan-alert" class="hidden rounded-2xl p-4 bg-rose-950/70 border border-rose-400/40 text-rose-100 text-xs sm:text-sm flex items-start justify-between gap-4">
                <p id="scan-alert-text"></p>
                <button type="button" onclick="document.getElementById('scan-alert').classList.add('hidden')" class="text-rose-300 hover:text-white font-bold">&times;</button>
            </div>

            <!-- Main Scan Workspace Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- LEFT COLUMN: Camera / Image Input Frame + Grad-CAM XAI Cards -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="glass-navy rounded-3xl p-5 sm:p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-futuristic text-xs uppercase tracking-wider text-sky-300">
                                Viewport Deteksi Wajah (YuNet + ArcFace)
                            </span>
                            <div class="flex items-center gap-3">
                                <label class="inline-flex items-center gap-2 text-xs text-sky-200/90 cursor-pointer select-none">
                                    <input type="checkbox" id="toggle-tta" checked class="accent-sky-400 rounded">
                                    <span>5-View TTA (Upload)</span>
                                </label>
                                <span id="inference-latency-pill" class="font-mono-tech text-[11px] text-cyan-300 bg-sky-500/10 border border-sky-400/25 px-2.5 py-0.5 rounded-full">
                                    Siap Scan
                                </span>
                            </div>
                        </div>

                        <!-- Preview Viewport -->
                        <div id="dropzone-area"
                             class="relative aspect-video rounded-2xl bg-[#040d21] border border-sky-400/25 overflow-hidden flex flex-col items-center justify-center p-6 text-center transition-colors">

                            <!-- Scan Beam Accent -->
                            <div id="scan-beam" class="absolute inset-x-8 h-[2px] bg-gradient-to-r from-transparent via-cyan-400/80 to-transparent animate-scan-beam pointer-events-none z-20"></div>

                            <!-- Biometric Corner Guides -->
                            <div class="absolute inset-5 pointer-events-none z-20">
                                <span class="absolute top-0 left-0 w-6 h-6 border-t-2 border-l-2 border-sky-400/60 rounded-tl-lg"></span>
                                <span class="absolute top-0 right-0 w-6 h-6 border-t-2 border-r-2 border-sky-400/60 rounded-tr-lg"></span>
                                <span class="absolute bottom-0 left-0 w-6 h-6 border-b-2 border-l-2 border-sky-400/60 rounded-bl-lg"></span>
                                <span class="absolute bottom-0 right-0 w-6 h-6 border-r-2 border-b-2 border-sky-400/60 rounded-br-lg"></span>
                            </div>

                            <!-- Webcam Video & Uploaded Image -->
                            <video id="webcam-preview" class="hidden absolute inset-0 w-full h-full object-contain bg-[#040d21]" autoplay playsinline muted></video>
                            <img id="image-preview" class="hidden absolute inset-0 w-full h-full object-contain bg-[#040d21]" alt="Pratinjau Citra Wajah">

                            <!-- Bounding Box Overlay Canvas -->
                            <canvas id="bbox-overlay" class="absolute inset-0 w-full h-full pointer-events-none z-30"></canvas>

                            <!-- Loading Spinner Overlay for File Upload -->
                            <div id="loading-overlay" class="hidden absolute inset-0 z-40 bg-[#040d21]/75 backdrop-blur-sm flex flex-col items-center justify-center gap-3">
                                <div class="w-10 h-10 rounded-full border-2 border-sky-400/30 border-t-cyan-300 animate-spin"></div>
                                <p class="font-display text-xs sm:text-sm font-medium text-sky-200">
                                    Mengekstraksi fitur ResNet50 &amp; sudut ArcFace...
                                </p>
                            </div>

                            <!-- Initial Placeholder Prompt -->
                            <div id="placeholder-prompt" class="relative z-10 space-y-3 max-w-sm">
                                <div class="w-14 h-14 mx-auto rounded-2xl bg-sky-500/15 border border-sky-400/30 flex items-center justify-center text-sky-300">
                                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="font-display font-semibold text-white text-sm sm:text-base">
                                    Aktifkan Kamera atau Seret &amp; Unggah Foto Wajah
                                </p>
                                <p class="text-xs text-slate-400">
                                    Mendukung JPG, PNG, WEBP, atau deteksi ekspresi langsung melalui webcam.
                                </p>
                            </div>
                        </div>

                        <!-- Action Controls -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button"
                                        id="btn-start-camera"
                                        class="btn-neural-primary px-5 py-2.5 rounded-full text-xs sm:text-sm font-display font-semibold text-white cursor-pointer">
                                    Aktifkan Webcam Real-Time
                                </button>

                                <button type="button"
                                        id="btn-capture-xai"
                                        class="hidden px-4 py-2.5 rounded-full bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/45 text-xs sm:text-sm font-display font-semibold text-cyan-200 cursor-pointer transition">
                                    Tangkap Grad-CAM (XAI)
                                </button>

                                <label class="px-5 py-2.5 rounded-full bg-[#0c234f] hover:bg-[#12316b] border border-sky-400/30 text-xs sm:text-sm font-display font-semibold text-sky-100 cursor-pointer transition">
                                    <span>Unggah Citra Wajah</span>
                                    <input type="file" id="input-face-image" accept="image/*" class="hidden">
                                </label>
                            </div>

                            <span id="face-status-text" class="text-xs font-mono-tech text-slate-400">
                                Menunggu input citra...
                            </span>
                        </div>
                    </div>

                    <!-- Explainable AI (Grad-CAM) & Cropped Face Card -->
                    <div id="xai-panel" class="hidden glass-navy rounded-3xl p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-sky-400/15 pb-3">
                            <div>
                                <h2 class="font-futuristic text-xs uppercase tracking-wider text-cyan-300">
                                    Explainable AI (Grad-CAM GAP-Only)
                                </h2>
                                <p class="text-xs text-slate-300/80 mt-0.5">
                                    Area warna hangat (merah-kuning) menunjukkan fokus aktivasi neuron <code>conv5_block3_out</code> ResNet50 saat mengenali emosi.
                                </p>
                            </div>
                            <span class="font-mono-tech text-[11px] px-2.5 py-0.5 rounded-full bg-cyan-500/15 border border-cyan-400/30 text-cyan-200">
                                224&times;224 RGB
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-[#040d21] border border-sky-400/20 p-3 space-y-2 text-center">
                                <p class="font-mono-tech text-[11px] text-sky-300">Cropped Face Alignment</p>
                                <img id="xai-cropped-img" class="w-44 h-44 mx-auto rounded-xl object-cover border border-sky-400/25" alt="Cropped Face">
                            </div>
                            <div class="rounded-2xl bg-[#040d21] border border-cyan-400/30 p-3 space-y-2 text-center">
                                <p class="font-mono-tech text-[11px] text-cyan-300">Grad-CAM Activation Overlay</p>
                                <img id="xai-gradcam-img" class="w-44 h-44 mx-auto rounded-xl object-cover border border-cyan-400/35" alt="Grad-CAM Overlay">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Dominant Emotion Card + 7-Class Probability Distribution -->
                <div class="lg:col-span-5 space-y-6">

                    <!-- Dominant Prediction Highlight Card -->
                    <div class="glass-navy rounded-3xl p-6 space-y-4 border border-sky-400/30">
                        <div class="flex items-center justify-between">
                            <span class="font-futuristic text-xs uppercase tracking-wider text-sky-400">
                                Ekspresi Dominan Terdeteksi
                            </span>
                            <span id="tta-mode-badge" class="font-mono-tech text-[10px] px-2.5 py-0.5 rounded-md bg-sky-500/15 border border-sky-400/25 text-sky-300">
                                Single-View
                            </span>
                        </div>

                        <div class="p-4 rounded-2xl bg-[#061534]/90 border border-sky-400/20 flex items-center justify-between gap-4">
                            <div class="space-y-1">
                                <p id="dominant-emotion-title" class="font-futuristic text-xl sm:text-2xl font-bold text-white">
                                    Belum Ada Data
                                </p>
                                <p id="dominant-emotion-subtitle" class="text-xs text-slate-300/85">
                                    Aktifkan kamera atau unggah foto untuk memulai analisis.
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span id="dominant-confidence" class="font-mono-tech text-2xl sm:text-3xl font-bold text-cyan-300">
                                    --%
                                </span>
                                <p class="font-mono-tech text-[10px] text-slate-400 uppercase">Confidence</p>
                            </div>
                        </div>
                    </div>

                    <!-- 7-Class Probability Distribution Panel -->
                    <div class="glass-navy rounded-3xl p-6 space-y-5">
                        <div class="flex items-center justify-between border-b border-sky-400/15 pb-3">
                            <h2 class="font-futuristic text-xs uppercase tracking-wider text-sky-300">
                                Distribusi Probabilitas 7 Emosi
                            </h2>
                            <span class="font-mono-tech text-[11px] text-slate-400">s = 14.0 Softmax</span>
                        </div>

                        @php
                            $emotions = [
                                ['key' => 'Happy', 'label' => 'Happy (Senang)'],
                                ['key' => 'Neutral', 'label' => 'Neutral (Netral)'],
                                ['key' => 'Surprise', 'label' => 'Surprise (Terkejut)'],
                                ['key' => 'Sad', 'label' => 'Sad (Sedih)'],
                                ['key' => 'Angry', 'label' => 'Angry (Marah)'],
                                ['key' => 'Fear', 'label' => 'Fear (Takut)'],
                                ['key' => 'Disgust', 'label' => 'Disgust (Jijik)'],
                            ];
                        @endphp

                        <div class="space-y-3.5" id="emotion-bars-container">
                            @foreach ($emotions as $em)
                                <div class="space-y-1.5" data-emotion-row="{{ $em['key'] }}">
                                    <div class="flex justify-between text-xs font-display">
                                        <span class="text-slate-200 font-medium" data-emotion-label>{{ $em['label'] }}</span>
                                        <span class="font-mono-tech text-sky-300" data-emotion-val>0.00%</span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-[#040d21] border border-sky-500/15 overflow-hidden">
                                        <div class="h-full w-0 rounded-full bg-gradient-to-r from-blue-600 to-cyan-400 transition-all duration-300" data-emotion-bar></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="p-4 rounded-2xl bg-[#061430]/90 border border-sky-400/20 text-xs text-slate-300 space-y-1">
                            <p class="font-futuristic text-[11px] text-sky-400 uppercase tracking-wider">
                                Spesifikasi Model Aktif
                            </p>
                            <p>Backbone: <strong class="text-white">ResNet50 (256-D BN)</strong> | Head: <strong class="text-white">Sub-Center ArcFace (K=3)</strong> | Dataset: <strong class="text-white">AffectNet &amp; RF DAB</strong></p>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </section>

    <!-- Hidden Capture Canvas for Webcam Frame Encoding -->
    <canvas id="capture-canvas" class="hidden"></canvas>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const API_HEALTH = '/api/emotion/health';
            const API_UPLOAD = '/api/emotion/predict';
            const API_FRAME  = '/api/emotion/predict-frame';

            const statusBadge = document.getElementById('fastapi-status-badge');
            const statusDot   = document.getElementById('fastapi-status-dot');
            const statusText  = document.getElementById('fastapi-status-text');

            const alertBox    = document.getElementById('scan-alert');
            const alertText   = document.getElementById('scan-alert-text');

            const btnCam      = document.getElementById('btn-start-camera');
            const btnCapXai   = document.getElementById('btn-capture-xai');
            const fileInput   = document.getElementById('input-face-image');
            const toggleTta   = document.getElementById('toggle-tta');
            const dropzone    = document.getElementById('dropzone-area');

            const video       = document.getElementById('webcam-preview');
            const imgPreview  = document.getElementById('image-preview');
            const bboxCanvas  = document.getElementById('bbox-overlay');
            const capCanvas   = document.getElementById('capture-canvas');
            const placeholder = document.getElementById('placeholder-prompt');
            const loadingBox  = document.getElementById('loading-overlay');

            const latencyPill = document.getElementById('inference-latency-pill');
            const faceStatus  = document.getElementById('face-status-text');
            const ttaBadge    = document.getElementById('tta-mode-badge');

            const domTitle    = document.getElementById('dominant-emotion-title');
            const domSub      = document.getElementById('dominant-emotion-subtitle');
            const domConf     = document.getElementById('dominant-confidence');

            const xaiPanel    = document.getElementById('xai-panel');
            const xaiCropped  = document.getElementById('xai-cropped-img');
            const xaiGradcam  = document.getElementById('xai-gradcam-img');

            let activeStream = null;
            let loopTimer    = null;
            let inFlight     = false;

            const showAlert = (msg) => {
                alertText.textContent = msg;
                alertBox.classList.remove('hidden');
            };

            const hideAlert = () => {
                alertBox.classList.add('hidden');
            };

            // 1. Check FastAPI Health Status (mendukung auto-retry saat server AI baru aktif)
            let healthRetryCount = 0;
            let healthRetryTimer = null;

            const checkHealth = async (isAutoRetry = false) => {
                if (!isAutoRetry) {
                    healthRetryCount = 0;
                    if (healthRetryTimer) clearTimeout(healthRetryTimer);
                }
                statusDot.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
                statusText.textContent = isAutoRetry ? 'Menghubungkan ulang Server AI...' : 'Memeriksa Server AI...';
                try {
                    const res = await fetch(API_HEALTH, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok && data.online) {
                        statusDot.className = 'w-2 h-2 rounded-full bg-emerald-400';
                        statusText.textContent = 'FastAPI Online • ArcFace Ready';
                        healthRetryCount = 0;
                        return;
                    }
                    throw new Error('offline');
                } catch (e) {
                    if (healthRetryCount < 10) {
                        healthRetryCount += 1;
                        statusDot.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
                        statusText.textContent = `Server AI bersiap (${healthRetryCount}/10)...`;
                        healthRetryTimer = setTimeout(() => checkHealth(true), 6000);
                    } else {
                        statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
                        statusText.textContent = 'Server AI Offline — Klik untuk cek ulang';
                    }
                }
            };

            statusBadge.addEventListener('click', () => checkHealth(false));
            checkHealth(false);

            // 2. Clear & Draw Face Bounding Box on Overlay Canvas
            const clearBbox = () => {
                const ctx = bboxCanvas.getContext('2d');
                ctx.clearRect(0, 0, bboxCanvas.width, bboxCanvas.height);
            };

            const drawFaceBox = (faceBox, labelText, mediaEl) => {
                const rect = bboxCanvas.getBoundingClientRect();
                bboxCanvas.width = rect.width;
                bboxCanvas.height = rect.height;
                const ctx = bboxCanvas.getContext('2d');
                ctx.clearRect(0, 0, bboxCanvas.width, bboxCanvas.height);

                if (!faceBox || !mediaEl) return;

                const natW = mediaEl.videoWidth || mediaEl.naturalWidth || 1;
                const natH = mediaEl.videoHeight || mediaEl.naturalHeight || 1;
                const scale = Math.min(rect.width / natW, rect.height / natH);
                const dispW = natW * scale;
                const dispH = natH * scale;
                const offsetX = (rect.width - dispW) / 2;
                const offsetY = (rect.height - dispH) / 2;

                const bx = offsetX + faceBox.x_norm * dispW;
                const by = offsetY + faceBox.y_norm * dispH;
                const bw = faceBox.width_norm * dispW;
                const bh = faceBox.height_norm * dispH;

                ctx.strokeStyle = '#38bdf8';
                ctx.lineWidth = 2.5;
                ctx.strokeRect(bx, by, bw, bh);

                if (labelText) {
                    ctx.font = '600 12px "Plus Jakarta Sans", sans-serif';
                    const textW = ctx.measureText(labelText).width + 16;
                    const pillY = Math.max(8, by - 28);
                    ctx.fillStyle = 'rgba(5, 16, 38, 0.88)';
                    ctx.fillRect(bx, pillY, textW, 24);
                    ctx.strokeStyle = 'rgba(56, 189, 248, 0.7)';
                    ctx.lineWidth = 1;
                    ctx.strokeRect(bx, pillY, textW, 24);
                    ctx.fillStyle = '#67e8f9';
                    ctx.fillText(labelText, bx + 8, pillY + 16);
                }
            };

            // 3. Render Prediction Response into UI
            const renderPrediction = (data, activeMediaEl) => {
                latencyPill.textContent = `${data.inference_time_ms} ms`;
                ttaBadge.textContent = data.used_tta ? '5-View TTA' : 'Single-View';

                if (!data.dominant_emotion) {
                    domTitle.textContent = 'Menunggu Wajah...';
                    domSub.textContent = data.message || 'Arahkan wajah ke kamera.';
                    domConf.textContent = '--%';
                    faceStatus.textContent = 'Wajah belum terdeteksi';
                    clearBbox();
                    return;
                }

                domTitle.textContent = data.dominant_full_label || data.dominant_emotion;
                domConf.textContent = `${data.confidence_percentage.toFixed(1)}%`;
                domSub.textContent = data.face_detected
                    ? `Wajah terdeteksi (${data.faces_count} subjek) • Sudut fitur ArcFace tervalidasi`
                    : 'Analisis dilakukan pada citra penuh';

                faceStatus.textContent = data.face_detected
                    ? `Wajah terdeteksi (${Math.round((data.face_box?.confidence || 1) * 100)}% det)`
                    : 'Mode citra penuh';

                if (data.face_box && activeMediaEl) {
                    drawFaceBox(
                        data.face_box,
                        `${data.dominant_emotion} ${data.confidence_percentage.toFixed(1)}%`,
                        activeMediaEl
                    );
                } else {
                    clearBbox();
                }

                // Update 7 Emotion Bars
                const scoresMap = {};
                (data.scores || []).forEach(s => { scoresMap[s.emotion] = s.percentage; });

                document.querySelectorAll('[data-emotion-row]').forEach(row => {
                    const key = row.getAttribute('data-emotion-row');
                    const pct = scoresMap[key] ?? 0;
                    const valEl = row.querySelector('[data-emotion-val]');
                    const barEl = row.querySelector('[data-emotion-bar]');
                    const lblEl = row.querySelector('[data-emotion-label]');

                    valEl.textContent = `${pct.toFixed(2)}%`;
                    barEl.style.width = `${Math.min(100, Math.max(0, pct))}%`;

                    if (key === data.dominant_emotion) {
                        barEl.className = 'h-full rounded-full bg-gradient-to-r from-sky-400 via-cyan-300 to-emerald-300 transition-all duration-300 shadow-[0_0_10px_#38bdf8]';
                        lblEl.className = 'text-cyan-300 font-bold';
                    } else {
                        barEl.className = 'h-full rounded-full bg-gradient-to-r from-blue-700 to-sky-500/75 transition-all duration-300';
                        lblEl.className = 'text-slate-200 font-medium';
                    }
                });

                // Show XAI Grad-CAM Panel if returned
                if (data.gradcam_base64 && data.cropped_face_base64) {
                    xaiCropped.src = data.cropped_face_base64;
                    xaiGradcam.src = data.gradcam_base64;
                    xaiPanel.classList.remove('hidden');
                }
            };

            // 4. Stop Webcam Helper
            const stopWebcam = () => {
                if (loopTimer) {
                    clearInterval(loopTimer);
                    loopTimer = null;
                }
                if (activeStream) {
                    activeStream.getTracks().forEach(t => t.stop());
                    activeStream = null;
                }
                video.classList.add('hidden');
                btnCapXai.classList.add('hidden');
                btnCam.textContent = 'Aktifkan Webcam Real-Time';
                clearBbox();
            };

            // 5. Capture Frame from Video to Base64
            const captureVideoBase64 = () => {
                if (!video.videoWidth || !video.videoHeight) return null;
                const maxW = 640;
                const scale = Math.min(1, maxW / video.videoWidth);
                capCanvas.width = Math.round(video.videoWidth * scale);
                capCanvas.height = Math.round(video.videoHeight * scale);
                const ctx = capCanvas.getContext('2d');
                ctx.drawImage(video, 0, 0, capCanvas.width, capCanvas.height);
                return capCanvas.toDataURL('image/jpeg', 0.82);
            };

            // 6. Real-Time Webcam Loop
            const sendWebcamFrame = async (withXai = false) => {
                if (!activeStream || (inFlight && !withXai)) return;
                const b64 = captureVideoBase64();
                if (!b64) return;

                inFlight = true;
                if (withXai) loadingBox.classList.remove('hidden');

                try {
                    const res = await fetch(API_FRAME, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            image_base64: b64,
                            require_face: true,
                            use_tta: withXai,
                            include_gradcam: withXai,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || data.success === false) {
                        showAlert(data.message || 'Gagal memproses frame webcam pada server FastAPI.');
                    } else {
                        hideAlert();
                        renderPrediction(data, video);
                    }
                } catch (err) {
                    showAlert('Koneksi ke server gagal. Pastikan FastAPI berjalan pada port 8001.');
                } finally {
                    inFlight = false;
                    if (withXai) loadingBox.classList.add('hidden');
                }
            };

            btnCam.addEventListener('click', async () => {
                if (activeStream) {
                    stopWebcam();
                    placeholder.classList.remove('hidden');
                    faceStatus.textContent = 'Webcam dimatikan';
                    return;
                }

                try {
                    hideAlert();
                    activeStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }
                    });
                    video.srcObject = activeStream;
                    video.classList.remove('hidden');
                    imgPreview.classList.add('hidden');
                    placeholder.classList.add('hidden');
                    btnCapXai.classList.remove('hidden');
                    btnCam.textContent = 'Matikan Webcam';
                    faceStatus.textContent = 'Kamera aktif • Memindai wajah...';

                    loopTimer = setInterval(() => sendWebcamFrame(false), 500);
                } catch (err) {
                    showAlert('Tidak dapat mengakses kamera perangkat. Pastikan izin kamera diaktifkan pada browser.');
                }
            });

            btnCapXai.addEventListener('click', () => sendWebcamFrame(true));

            // 7. Handle Image File Upload
            const processUploadedFile = async (file) => {
                if (!file || !file.type.startsWith('image/')) {
                    showAlert('Harap pilih file gambar yang valid (JPG, PNG, atau WEBP).');
                    return;
                }

                stopWebcam();
                hideAlert();
                clearBbox();

                const reader = new FileReader();
                reader.onload = (ev) => {
                    imgPreview.src = ev.target.result;
                    imgPreview.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                };
                reader.readAsDataURL(file);

                loadingBox.classList.remove('hidden');
                faceStatus.textContent = 'Mengunggah & menganalisis citra...';

                const formData = new FormData();
                formData.append('image', file);
                formData.append('use_tta', toggleTta.checked ? '1' : '0');
                formData.append('include_gradcam', '1');

                try {
                    const res = await fetch(API_UPLOAD, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: formData,
                    });
                    const data = await res.json();
                    if (!res.ok || data.success === false) {
                        showAlert(data.message || 'Gagal menganalisis citra wajah.');
                        faceStatus.textContent = 'Analisis gagal';
                    } else {
                        // Tunggu gambar pratinjau selesai dimuat agar posisi bounding box akurat
                        if (!imgPreview.complete) {
                            await new Promise(r => { imgPreview.onload = r; });
                        }
                        renderPrediction(data, imgPreview);
                    }
                } catch (err) {
                    showAlert('Gagal menghubungi endpoint analisis. Pastikan server FastAPI aktif pada port 8001.');
                } finally {
                    loadingBox.classList.add('hidden');
                }
            };

            fileInput.addEventListener('change', (e) => {
                const file = e.target.files?.[0];
                if (file) processUploadedFile(file);
                fileInput.value = '';
            });

            // Drag & Drop Support
            ['dragenter', 'dragover'].forEach(evName => {
                dropzone.addEventListener(evName, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('border-cyan-400');
                });
            });
            ['dragleave', 'drop'].forEach(evName => {
                dropzone.addEventListener(evName, (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('border-cyan-400');
                });
            });
            dropzone.addEventListener('drop', (e) => {
                const file = e.dataTransfer?.files?.[0];
                if (file) processUploadedFile(file);
            });
        });
    </script>
    @endpush
@endsection
