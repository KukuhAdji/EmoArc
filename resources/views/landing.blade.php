@extends('layouts.app')

@section('title', 'Deteksi Emosi Wajah — ArcFace & ResNet50 | AffectNet & RF DAB')

@section('content')
    <!-- =====================================================================
         HERO SECTION (MATCHING REFERENCE DESIGN IN DEEP-BLUE NEURAL THEME)
         ===================================================================== -->
    <section class="relative pt-8 pb-14 lg:pt-14 lg:pb-20 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">

                <!-- LEFT COLUMN: Title, Description, Pill CTAs & Micro-Features -->
                <div class="lg:col-span-6 space-y-7">
                    <!-- Futuristic Neural Pill Tag -->
                    <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-blue-900/50 border border-sky-400/30 backdrop-blur-md">
                        <span class="w-2 h-2 rounded-full bg-sky-400 animate-ping"></span>
                        <span class="font-futuristic text-[11px] font-semibold tracking-widest uppercase text-sky-300">
                            Deep Metric Learning • Computer Vision
                        </span>
                    </div>

                    <!-- Main Required Title (#3) -->
                    <h1 class="font-display font-bold tracking-tight leading-[1.16]">
                        <span class="block text-3xl sm:text-4xl xl:text-[2.75rem] text-gradient-neural font-futuristic pb-1">
                            Deteksi Emosi Wajah
                        </span>
                        <span class="block text-2xl sm:text-3xl xl:text-[2.25rem] text-white mt-1">
                            Menggunakan ArcFace dengan basis ResNet50
                        </span>
                        <span class="block text-xl sm:text-2xl xl:text-[1.65rem] text-sky-200/90 font-semibold mt-2 leading-snug">
                            menggunakan dataset <span class="text-sky-300 border-b-2 border-sky-400/50 pb-0.5">AffectNet</span> dan <span class="text-cyan-300 border-b-2 border-cyan-400/50 pb-0.5">RF DAB</span>
                        </span>
                    </h1>

                    <!-- Subtitle Description -->
                    <p class="text-slate-300/90 text-sm sm:text-base leading-relaxed max-w-xl">
                        Sistem pengenalan ekspresi wajah berbasis jaringan saraf tiruan yang memetakan fitur mikro-ekspresi ke ruang sudut <strong class="text-sky-300 font-semibold">ArcFace</strong> melalui ekstraktor <strong class="text-sky-300 font-semibold">ResNet50</strong>. Analisis langsung via kamera maupun unggah foto secara instan tanpa perlu login.
                    </p>

                    <!-- Dual Pill Action Buttons (Matching Reference "Start for free" + "Contact us") -->
                    <div class="flex flex-wrap items-center gap-4 pt-1">
                        <a href="{{ route('scan') }}"
                           class="btn-neural-primary inline-flex items-center gap-3 px-7 py-3.5 rounded-full font-display font-semibold text-white text-sm sm:text-base">
                            <span class="w-6 h-6 rounded-full border border-white/60 flex items-center justify-center bg-white/10">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                            <span>Mulai Scan Wajah</span>
                        </a>

                        <a href="#about-website"
                           class="inline-flex items-center justify-center px-7 py-3.5 rounded-full bg-[#0b2048]/70 hover:bg-[#102c63]/85 border border-sky-300/30 hover:border-sky-300/60 font-display font-semibold text-sky-100 text-sm sm:text-base transition-all">
                            About Website
                        </a>
                    </div>

                    <!-- 3 Micro Bullet Points Below CTA (Matching Reference Layout) -->
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2 text-xs font-medium text-sky-200/80">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="text-sky-400">•</span> Tanpa login &amp; registrasi
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="text-sky-400">•</span> Webcam real-time &amp; upload citra
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="text-sky-400">•</span> 7 kelas ekspresi emosi
                        </span>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Frameless Transparent Face Illustration & Precision Scan Beam -->
                <div class="lg:col-span-6 flex items-center justify-center lg:justify-end">
                    <div class="relative w-full max-w-[560px] mx-auto lg:ml-auto lg:mr-0 translate-x-4 sm:translate-x-6 lg:translate-x-8 xl:translate-x-12">
                        <img src="{{ asset('images/face-analysis-hero.png') }}"
                             alt="Ilustrasi Pengolahan Citra Wajah"
                             class="w-full h-auto block select-none pointer-events-none">

                        <!-- Precision Scan Zone Locked Strictly Inside the Cyan Face Bounding Box -->
                        <div class="absolute overflow-hidden pointer-events-none"
                             style="left: 9.15%; top: 24.35%; width: 44.85%; height: 55.20%;">
                            <div class="absolute inset-x-0 h-[2px] bg-gradient-to-r from-cyan-400/40 via-cyan-200 to-cyan-400/40 shadow-[0_0_12px_2px_rgba(56,189,248,0.95)] animate-face-box-scan"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =================================================================
                 BOTTOM HIGHLIGHT BANNER + ARCHITECTURE LOGOS STRIP (REFERENCE)
                 ================================================================= -->
            <div class="mt-14 lg:mt-20 rounded-3xl glass-navy shadow-2xl shadow-blue-950/60 overflow-hidden">
                <!-- Top Announcement Strip -->
                <div class="px-6 py-4 border-b border-sky-400/15 flex flex-col sm:flex-row items-center justify-center gap-3 text-center text-xs sm:text-sm">
                    <p class="text-slate-200">
                        <strong class="text-white font-display font-semibold">Akses terbuka tanpa autentikasi login</strong> — Deteksi ekspresi wajah real-time siap diuji langsung melalui browser
                    </p>
                    <a href="{{ route('scan') }}" class="inline-flex items-center gap-1.5 font-display font-semibold text-sky-400 hover:text-cyan-300 transition">
                        <span class="w-4 h-4 rounded-full border border-sky-400/60 flex items-center justify-center text-[10px]">&rarr;</span>
                        <span>Coba Scan Sekarang</span>
                    </a>
                </div>

                <!-- Bottom 5 Core Tech Pillars Strip (Matching 5 Brand Logos Row in Reference) -->
                <div class="px-6 py-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-6 items-center justify-items-center bg-[#061533]/65">
                    <div class="flex items-center gap-2.5 text-sky-100/90 hover:text-white transition">
                        <svg class="w-6 h-6 text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 016.36 15.36L12 12V3z" fill="currentColor" fill-opacity="0.25"/>
                        </svg>
                        <span class="font-futuristic text-xs sm:text-sm font-bold tracking-wider">ARCFACE</span>
                    </div>

                    <div class="flex items-center gap-2.5 text-sky-100/90 hover:text-white transition">
                        <svg class="w-6 h-6 text-cyan-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="6" width="5" height="12" rx="1"/><rect x="9.5" y="4" width="5" height="16" rx="1"/><rect x="16" y="7" width="5" height="10" rx="1"/>
                        </svg>
                        <span class="font-display text-sm font-bold tracking-tight">ResNet-50</span>
                    </div>

                    <div class="flex items-center gap-2.5 text-sky-100/90 hover:text-white transition">
                        <svg class="w-6 h-6 text-blue-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>
                        </svg>
                        <span class="font-display text-sm font-bold tracking-tight">AffectNet</span>
                    </div>

                    <div class="flex items-center gap-2.5 text-sky-100/90 hover:text-white transition">
                        <svg class="w-6 h-6 text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10"/><circle cx="18" cy="17" r="2" fill="currentColor"/>
                        </svg>
                        <span class="font-futuristic text-xs sm:text-sm font-bold tracking-wider">RF DAB</span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 flex items-center gap-2.5 text-sky-100/90 hover:text-white transition">
                        <svg class="w-6 h-6 text-cyan-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" d="M4 12h2m3-6v12m3-9v6m3-10v14m3-7h2"/>
                        </svg>
                        <span class="font-futuristic text-xs font-bold tracking-widest">7-EMOTIONS</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =====================================================================
         SECTION: ABOUT WEBSITE (#about-website)
         ===================================================================== -->
    <section id="about-website" class="relative py-20 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Section Heading -->
            <div class="max-w-3xl mx-auto text-center space-y-4 mb-14">
                <span class="inline-block font-futuristic text-xs font-semibold uppercase tracking-[0.22em] text-sky-400 px-3.5 py-1 rounded-full bg-sky-500/10 border border-sky-400/25">
                    About Website
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-bold text-white leading-tight">
                    Arsitektur Jaringan Saraf Tiruan <span class="text-gradient-neural">ArcFace &amp; ResNet50</span>
                </h2>
                <p class="text-slate-300/85 text-sm sm:text-base leading-relaxed">
                    Platform ini menggabungkan ketangguhan ekstraksi fitur konvolusional residual 50-lapis dengan optimasi jarak sudut pada ruang hypersphere untuk mengenali emosi manusia secara presisi.
                </p>
            </div>

            <!-- 4 Core Pillar Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Card 1: ArcFace -->
                <div class="glass-navy glass-card-hover rounded-3xl p-6 space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-blue-600/25 border border-sky-400/35 flex items-center justify-center text-sky-300">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12L18.5 7.5M12 3v9" />
                        </svg>
                    </div>
                    <h3 class="font-futuristic text-base font-bold text-white tracking-wide">
                        ArcFace Margin
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300/85 leading-relaxed">
                        Menggunakan <em>Additive Angular Margin Loss</em> untuk memperbesar margin pemisah antar kelas ekspresi dan memadatkan distribusi intra-kelas pada ruang fitur.
                    </p>
                </div>

                <!-- Card 2: ResNet50 -->
                <div class="glass-navy glass-card-hover rounded-3xl p-6 space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-sky-600/25 border border-sky-400/35 flex items-center justify-center text-cyan-300">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            <circle cx="8" cy="6" r="1.5" fill="currentColor"/><circle cx="16" cy="12" r="1.5" fill="currentColor"/><circle cx="11" cy="18" r="1.5" fill="currentColor"/>
                        </svg>
                    </div>
                    <h3 class="font-futuristic text-base font-bold text-white tracking-wide">
                        Basis ResNet50
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300/85 leading-relaxed">
                        Backbone 50-layer Deep Residual Network dengan <em>skip connections</em> yang mengekstraksi tekstur halus kerutan mata, alis, dan kontur bibir tanpa degradasi gradien.
                    </p>
                </div>

                <!-- Card 3: Dataset AffectNet -->
                <div class="glass-navy glass-card-hover rounded-3xl p-6 space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600/25 border border-sky-400/35 flex items-center justify-center text-sky-300">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <ellipse cx="12" cy="6" rx="8" ry="3"/>
                            <path d="M4 6v6c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/>
                            <path d="M4 12v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/>
                        </svg>
                    </div>
                    <h3 class="font-futuristic text-base font-bold text-white tracking-wide">
                        Dataset AffectNet
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300/85 leading-relaxed">
                        Salah satu dataset ekspresi wajah <em>in-the-wild</em> terbesar yang memberikan keragaman usia, etnis, pencahayaan, dan orientasi wajah alami.
                    </p>
                </div>

                <!-- Card 4: Dataset RF DAB -->
                <div class="glass-navy glass-card-hover rounded-3xl p-6 space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-cyan-600/25 border border-sky-400/35 flex items-center justify-center text-cyan-300">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="font-futuristic text-base font-bold text-white tracking-wide">
                        Dataset RF DAB
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300/85 leading-relaxed">
                        Memperkuat generalisasi model pada ekspresi wajah dunia nyata dengan anotasi terkurasi sehingga prediksi emosi lebih stabil dan reliabel.
                    </p>
                </div>
            </div>

            <!-- Pipeline Flow & 7 Emotion Classes Strip -->
            <div class="mt-10 glass-navy rounded-3xl p-6 sm:p-8">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-1.5">
                        <p class="font-futuristic text-xs uppercase tracking-widest text-sky-400">
                            Klasifikasi 7 Ekspresi Dasar
                        </p>
                        <h3 class="font-display text-lg sm:text-xl font-bold text-white">
                            Spektrum Emosi Wajah yang Didukung Sistem
                        </h3>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        @foreach (['Happy (Senang)', 'Sad (Sedih)', 'Angry (Marah)', 'Surprise (Terkejut)', 'Fear (Takut)', 'Disgust (Jijik)', 'Neutral (Netral)'] as $emotionLabel)
                            <span class="px-3.5 py-2 rounded-xl bg-[#0a214d]/90 border border-sky-400/25 text-xs font-display font-medium text-sky-100 flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                                {{ $emotionLabel }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- =====================================================================
         SECTION: TIM PENGEMBANG (#tim-pengembang)
         ===================================================================== -->
    @php
        $timPengembang = [
            ['nama' => 'Widirga Putri Aditya Wardaningtyas', 'nim' => '23091397079', 'peran' => 'Data Engineer'],
            ['nama' => 'Dickrullah Brilian Akbar', 'nim' => '23091397087', 'peran' => 'Fullstack Web Developer'],
            ['nama' => 'Roberto Christian', 'nim' => '23091397101', 'peran' => 'UI/UX Designer'],
            ['nama' => 'Kukuh Adji Pramuktilaksono', 'nim' => '23091397103', 'peran' => 'AI Fullstack Engineer'],
        ];
    @endphp

    <section id="tim-pengembang" class="relative py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center space-y-4 mb-12">
                <span class="inline-block font-futuristic text-xs font-semibold uppercase tracking-[0.22em] text-cyan-300 px-3.5 py-1 rounded-full bg-cyan-500/10 border border-cyan-400/25">
                    Tim Pengembang
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-bold text-white">
                    Kolaborasi Riset &amp; Pengembangan Sistem
                </h2>
                <p class="text-slate-300/85 text-sm sm:text-base">
                    Dikembangkan sebagai proyek mata kuliah <strong class="text-sky-300">Manajemen Data dan Informasi</strong> — detail lengkap anggota kelompok beserta NIM dan dosen pengampu juga tercantum pada bagian footer halaman.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($timPengembang as $idx => $member)
                    <div class="glass-navy glass-card-hover rounded-3xl p-6 flex flex-col justify-between space-y-5 relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600/40 to-cyan-500/30 border border-sky-400/35 flex items-center justify-center font-futuristic font-bold text-sky-200">
                                0{{ $idx + 1 }}
                            </div>
                            <span class="font-mono-tech text-[11px] px-2.5 py-1 rounded-lg bg-sky-500/15 border border-sky-400/25 text-sky-300">
                                NIM {{ $member['nim'] }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <h3 class="font-display font-bold text-base text-white">
                                {{ $member['nama'] }}
                            </h3>
                            <p class="text-xs text-sky-200/75">
                                {{ $member['peran'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
