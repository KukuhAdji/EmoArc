<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Deteksi Emosi Wajah Menggunakan ArcFace dengan basis ResNet50 menggunakan dataset AffectNet dan RF DAB — Sistem AI Computer Vision Tanpa Login.">

    <title>@yield('title', 'EmoArc AI — Deteksi Emosi Wajah ArcFace & ResNet50')</title>

    <!-- Google Fonts: Futuristic, Modern & Neural Tech Aesthetic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Orbitron:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="relative min-h-screen text-slate-100 antialiased selection:bg-sky-500/30 selection:text-sky-200 flex flex-col">

    <!-- =====================================================================
         GLOBAL DEEP-BLUE NEURAL NETWORK BACKGROUND (SHARED ACROSS ALL PAGES)
         ===================================================================== -->
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <!-- Deep Royal / Sapphire Blue Ambient Glows -->
        <div class="absolute -top-36 -left-32 w-[34rem] h-[34rem] rounded-full bg-blue-700/25 blur-[130px]"></div>
        <div class="absolute top-1/4 -right-28 w-[30rem] h-[30rem] rounded-full bg-sky-600/20 blur-[125px]"></div>
        <div class="absolute -bottom-40 left-1/3 w-[38rem] h-[38rem] rounded-full bg-indigo-800/30 blur-[140px]"></div>

        <!-- Subtle Tech Coordinate Grid -->
        <div class="absolute inset-0 opacity-[0.06]"
             style="background-image: linear-gradient(to right, #60a5fa 1px, transparent 1px), linear-gradient(to bottom, #60a5fa 1px, transparent 1px); background-size: 64px 64px;">
        </div>

        <!-- Interactive Scroll-Driven Artificial Neural Network Canvas -->
        <canvas id="neural-bg-canvas" class="absolute inset-0 w-full h-full"></canvas>
    </div>

    <!-- =====================================================================
         TOP NAVBAR (NO LOGIN — DIRECT PUBLIC ACCESS)
         ===================================================================== -->
    <header class="sticky top-0 z-50 w-full backdrop-blur-xl bg-[#071531]/75 border-b border-sky-400/15">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">

                <!-- Left: Futuristic Rounded-Square Brand Mark (Inspired by Reference Design) -->
                <a href="{{ route('landing') }}" class="flex items-center gap-3.5 group">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-600 via-sky-500 to-cyan-400 p-[1px] shadow-lg shadow-sky-500/25 group-hover:shadow-sky-400/45 transition-all">
                        <div class="w-full h-full rounded-[15px] bg-[#07142e] flex items-center justify-center relative overflow-hidden">
                            <svg class="w-6 h-6 text-sky-400 group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m12 0h2a2 2 0 002-2v-2" />
                                <circle cx="9" cy="10" r="1.2" fill="currentColor" />
                                <circle cx="15" cy="10" r="1.2" fill="currentColor" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 15c.8.8 1.6 1.2 2.5 1.2s1.7-.4 2.5-1.2" />
                            </svg>
                        </div>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-futuristic text-sm sm:text-base font-bold tracking-wider text-white">
                            EMO<span class="text-sky-400">ARC</span>
                        </span>
                        <span class="font-mono-tech text-[10px] text-sky-300/75 tracking-widest uppercase">
                            ResNet50 • Neural AI
                        </span>
                    </div>
                </a>

                <!-- Center: Primary Navigation Links (Scan, About Website, Tim Pengembang) -->
                <nav class="hidden md:flex items-center gap-2 bg-[#0b1f47]/70 border border-sky-400/20 rounded-full px-2.5 py-1.5 shadow-inner shadow-sky-950/50">
                    <a href="{{ route('scan') }}"
                       class="px-5 py-2 rounded-full text-sm font-display font-medium transition-all flex items-center gap-2 {{ request()->routeIs('scan') ? 'bg-sky-500/25 text-sky-200 border border-sky-400/40 shadow-sm shadow-sky-500/20' : 'text-slate-200 hover:text-white hover:bg-sky-500/15' }}">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                        Scan
                    </a>
                    <a href="{{ url('/#about-website') }}"
                       class="px-5 py-2 rounded-full text-sm font-display font-medium text-slate-200 hover:text-white hover:bg-sky-500/15 transition-all">
                        About Website
                    </a>
                    <a href="{{ url('/#tim-pengembang') }}"
                       class="px-5 py-2 rounded-full text-sm font-display font-medium text-slate-200 hover:text-white hover:bg-sky-500/15 transition-all">
                        Tim Pengembang
                    </a>
                </nav>

                <!-- Right: Neural Telemetry Pill & Quick Scan Action (No Login Needed) -->
                <div class="hidden md:flex items-center gap-3">
                    <div class="hidden lg:flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#0b1e44]/80 border border-sky-400/20 text-[11px] font-mono-tech text-sky-300/90">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span id="neural-scroll-readout">ResNet-1 • Sync 0%</span>
                    </div>

                    <a href="{{ route('scan') }}"
                       title="Langsung Gunakan Tanpa Login"
                       class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-sky-500/15 hover:bg-sky-500/25 border border-sky-400/35 text-xs font-display font-semibold text-sky-100 transition-all group">
                        <span>Tanpa Login</span>
                        <span class="w-6 h-6 rounded-full bg-sky-400/20 border border-sky-300/40 flex items-center justify-center group-hover:translate-x-0.5 transition-transform">
                            <svg class="w-3.5 h-3.5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </a>
                </div>

                <!-- Mobile Hamburger Button -->
                <button type="button"
                        id="mobile-menu-btn"
                        aria-label="Buka Menu Navigasi"
                        class="md:hidden inline-flex items-center justify-center p-2.5 rounded-xl bg-[#0c214a] border border-sky-400/25 text-sky-200 hover:text-white hover:border-sky-400/50 transition">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path id="mobile-menu-icon" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div id="mobile-menu-panel" class="hidden md:hidden border-t border-sky-400/15 bg-[#071531]/95 backdrop-blur-xl">
            <div class="px-4 py-4 space-y-2">
                <a href="{{ route('scan') }}" class="flex items-center justify-between px-4 py-3 rounded-xl bg-sky-500/15 border border-sky-400/30 font-display font-semibold text-sky-200">
                    <span class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                        Scan Emosi Wajah
                    </span>
                    <span class="text-[11px] font-mono-tech uppercase px-2 py-0.5 rounded bg-sky-400/20 text-sky-200">Tanpa Login</span>
                </a>
                <a href="{{ url('/#about-website') }}" class="block px-4 py-3 rounded-xl text-slate-200 hover:bg-sky-500/10 font-display font-medium">
                    About Website
                </a>
                <a href="{{ url('/#tim-pengembang') }}" class="block px-4 py-3 rounded-xl text-slate-200 hover:bg-sky-500/10 font-display font-medium">
                    Tim Pengembang
                </a>
            </div>
        </div>

        <!-- Scroll-Driven Neural Progress Line -->
        <div class="w-full h-[2px] bg-sky-950/60 overflow-hidden">
            <div id="neural-scroll-progress" class="h-full w-full bg-gradient-to-r from-blue-500 via-sky-400 to-cyan-300 origin-left scale-x-0 transition-transform duration-150"></div>
        </div>
    </header>

    <!-- =====================================================================
         MAIN PAGE CONTENT
         ===================================================================== -->
    <main class="relative z-10 flex-1">
        @yield('content')
    </main>

    <!-- =====================================================================
         FOOTER: IDENTITAS ANGGOTA KELOMPOK (NAMA & NIM) & DOSEN PENGAMPU
         ===================================================================== -->
    @php
        // Data Anggota Kelompok & Dosen Pengampu (Silakan sesuaikan Nama & NIM lengkap kelompok Anda)
        $dosenPengampu = [
            'nama' => 'Salamun Rohman Nudin, S.Kom., M.Kom.',
            'matakuliah' => 'Manajemen Data dan Informasi',
            'institusi' => 'Universitas Negeri Surabaya (UNESA)',
        ];

        $anggotaKelompok = [
            ['nama' => 'Widirga Putri Aditya Wardaningtyas', 'nim' => '23091397079'],
            ['nama' => 'Dickrullah Brilian Akbar', 'nim' => '23091397087'],
            ['nama' => 'Roberto Christian', 'nim' => '23091397101'],
            ['nama' => 'Kukuh Adji Pramuktilaksono', 'nim' => '23091397103'],
        ];
    @endphp

    <footer class="relative z-10 mt-20 border-t border-sky-400/20 bg-[#051026]/85 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pb-12 border-b border-sky-400/15">

                <!-- Column 1: System Identity & Architecture Summary -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-400 p-[1px]">
                            <div class="w-full h-full rounded-[11px] bg-[#07142e] flex items-center justify-center">
                                <svg class="w-5 h-5 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m12 0h2a2 2 0 002-2v-2" />
                                    <circle cx="9" cy="10" r="1.2" fill="currentColor" />
                                    <circle cx="15" cy="10" r="1.2" fill="currentColor" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 15c.8.8 1.6 1.2 2.5 1.2s1.7-.4 2.5-1.2" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <p class="font-futuristic text-base font-bold tracking-wider text-white">
                                EMO<span class="text-sky-400">ARC</span> NEURAL SYSTEM
                            </p>
                            <p class="font-mono-tech text-[11px] text-sky-300/75">
                                ArcFace • ResNet50 • AffectNet & RF DAB
                            </p>
                        </div>
                    </div>

                    <p class="text-sm text-slate-300/85 leading-relaxed">
                        Deteksi Emosi Wajah Menggunakan <span class="text-sky-300 font-medium">ArcFace</span> dengan basis <span class="text-sky-300 font-medium">ResNet50</span> menggunakan dataset <span class="text-sky-300 font-medium">AffectNet</span> dan <span class="text-sky-300 font-medium">RF DAB</span>. Dirancang untuk analisis ekspresi wajah secara terbuka tanpa autentikasi login.
                    </p>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('scan') }}" class="px-3.5 py-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500/25 border border-sky-400/25 text-xs font-display font-medium text-sky-200 transition">
                            Scan Wajah
                        </a>
                        <a href="{{ url('/#about-website') }}" class="px-3.5 py-1.5 rounded-lg bg-slate-800/60 hover:bg-sky-500/15 border border-sky-400/15 text-xs font-display font-medium text-slate-300 transition">
                            About Website
                        </a>
                        <a href="{{ url('/#tim-pengembang') }}" class="px-3.5 py-1.5 rounded-lg bg-slate-800/60 hover:bg-sky-500/15 border border-sky-400/15 text-xs font-display font-medium text-slate-300 transition">
                            Tim Pengembang
                        </a>
                    </div>
                </div>

                <!-- Column 2: Dosen Pengampu Mata Kuliah -->
                <div class="lg:col-span-3 space-y-3">
                    <h3 class="font-futuristic text-xs font-semibold uppercase tracking-widest text-sky-400 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                        Dosen Pengampu
                    </h3>
                    <div class="p-4 rounded-2xl bg-[#0b1f46]/70 border border-sky-400/20 space-y-2">
                        <p class="font-display font-semibold text-white text-sm leading-snug">
                            {{ $dosenPengampu['nama'] }}
                        </p>
                        <div class="pt-1 border-t border-sky-400/15 space-y-1">
                            <p class="text-xs text-sky-200/90 font-medium">
                                Mata Kuliah: {{ $dosenPengampu['matakuliah'] }}
                            </p>
                            <p class="text-[11px] font-mono-tech text-slate-400">
                                {{ $dosenPengampu['institusi'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Column 3: Anggota Kelompok (Nama & NIM) -->
                <div class="lg:col-span-4 space-y-3">
                    <h3 class="font-futuristic text-xs font-semibold uppercase tracking-widest text-sky-400 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                        Anggota Kelompok
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2.5">
                        @foreach ($anggotaKelompok as $anggota)
                            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-[#0b1f46]/65 border border-sky-400/15 hover:border-sky-400/40 transition">
                                <span class="font-display text-xs sm:text-sm font-medium text-slate-100 truncate">
                                    {{ $anggota['nama'] }}
                                </span>
                                <span class="shrink-0 font-mono-tech text-[11px] px-2.5 py-0.5 rounded-md bg-sky-500/15 border border-sky-400/25 text-sky-300">
                                    NIM {{ $anggota['nim'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>

            <!-- Bottom Copyright Bar -->
            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <p>
                    &copy; {{ date('Y') }} <span class="text-sky-300 font-medium">Tim Pengembang EmoArc AI</span> — Proyek Mata Kuliah {{ $dosenPengampu['matakuliah'] }}.
                </p>
                <p class="font-mono-tech text-[11px] text-sky-300/70">
                    PUBLIC ACCESS • NO AUTHENTICATION REQUIRED
                </p>
            </div>
        </div>
    </footer>

    <!-- Mobile Menu Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('mobile-menu-btn');
            const panel = document.getElementById('mobile-menu-panel');
            if (btn && panel) {
                btn.addEventListener('click', () => {
                    panel.classList.toggle('hidden');
                });
                panel.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => panel.classList.add('hidden'));
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
