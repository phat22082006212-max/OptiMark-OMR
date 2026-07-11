<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0ea5e9">
    <title>OptiMark OMR - Website hỗ trợ chấm điểm phiếu trả lời trắc nghiệm</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        ink: '#075985',
                        navy: '#0369a1',
                        sky: {
                            DEFAULT: '#38bdf8',
                            300: '#7dd3fc'
                        },
                        cyan: {
                            DEFAULT: '#67e8f9',
                            50: '#ecfeff',
                            300: '#a5f3fc'
                        },
                        aqua: '#bae6fd',
                        mint: '#22d3ee',
                        violet: {
                            DEFAULT: '#675cff',
                            300: '#aaa4ff'
                        },
                        slateblue: '#0284c7'
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif']
                    },
                    boxShadow: {
                        glow: '0 0 66px rgba(103,232,249,.34)',
                        soft: '0 24px 80px rgba(3,105,161,.26)',
                        card: '0 18px 64px rgba(3,78,118,.34)'
                    }
                }
            }
        }
    </script>

    <style>
        :root {
            --mx: 50%;
            --my: 50%;
        }

        * {
            box-sizing: border-box;
        }

        html {
            background: #075985;
        }

        body {
            margin: 0;
            color: #f4fbff;
            background:
                radial-gradient(circle at 12% 0%, rgba(255, 255, 255, .30), transparent 32%),
                radial-gradient(circle at 90% 14%, rgba(125, 211, 252, .24), transparent 30%),
                linear-gradient(180deg, #38bdf8 0%, #0ea5e9 20%, #0284c7 48%, #0369a1 74%, #075985 100%);
            overflow-x: hidden;
        }

        ::selection {
            background: rgba(145, 228, 255, .38);
            color: #fff;
        }

        .site-shell {
            width: min(1440px, calc(100% - 32px));
            margin-inline: auto;
        }

        @media (min-width: 768px) {
            .site-shell {
                width: min(1440px, calc(100% - 64px));
            }
        }

        @media (min-width: 1280px) {
            .site-shell {
                width: min(1440px, calc(100% - 96px));
            }
        }

        .noise {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            opacity: .04;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.45'/%3E%3C/svg%3E");
        }

        .grid-bg {
            background-image:
                linear-gradient(rgba(148, 163, 184, .07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, .07) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: linear-gradient(to bottom, black 25%, transparent 92%);
        }

        .glass {
            background: linear-gradient(145deg, rgba(7, 89, 133, .72), rgba(3, 105, 161, .48));
            border: 1px solid rgba(224, 247, 255, .24);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .16), 0 24px 80px rgba(3, 72, 110, .34);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .glass-dark {
            background: linear-gradient(160deg, rgba(3, 105, 161, .90), rgba(7, 89, 133, .84));
            border: 1px solid rgba(186, 230, 253, .25);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .13), 0 24px 80px rgba(3, 72, 110, .36);
            backdrop-filter: blur(18px);
        }

        .text-gradient {
            color: transparent;
            background-image: linear-gradient(120deg, #ffffff 0%, #ecfeff 30%, #a5f3fc 62%, #7dd3fc 100%);
            background-size: 200% auto;
            background-clip: text;
            -webkit-background-clip: text;
            animation: textFlow 8s ease-in-out infinite;
        }

        @keyframes textFlow {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(40px);
            opacity: .65;
            pointer-events: none;
            animation: orbFloat 10s ease-in-out infinite;
        }

        @keyframes orbFloat {

            0%,
            100% {
                transform: translate3d(0, 0, 0) scale(1);
            }

            50% {
                transform: translate3d(20px, -24px, 0) scale(1.08);
            }
        }

        .nav-link {
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            left: 50%;
            right: 50%;
            bottom: -8px;
            height: 2px;
            border-radius: 999px;
            background: linear-gradient(90deg, #a5f3fc, #38bdf8);
            transition: left .25s ease, right .25s ease;
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            left: 0;
            right: 0;
        }

        .hero-glow {
            background: radial-gradient(circle at var(--mx) var(--my), rgba(145, 228, 255, .22), transparent 24%);
        }

        .btn-primary {
            background: linear-gradient(135deg, #38bdf8 0%, #0ea5e9 48%, #0369a1 100%);
            box-shadow: 0 16px 45px rgba(14, 165, 233, .38), inset 0 1px 0 rgba(255, 255, 255, .38);
            transition: transform .25s ease, box-shadow .25s ease, filter .25s ease;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 22px 60px rgba(14, 165, 233, .52);
            filter: saturate(1.15);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .14);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .05);
            transition: transform .25s ease, background .25s ease, border-color .25s ease;
        }

        .btn-secondary:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, .11);
            border-color: rgba(103, 232, 249, .38);
        }

        .hero-stage {
            min-height: 620px;
            perspective: 1600px;
            transform-style: preserve-3d;
        }

        .hero-panel {
            transform-style: preserve-3d;
            transform: rotateX(5deg) rotateY(-8deg);
            transition: transform .25s ease-out;
        }

        .float-chip {
            animation: chipFloat 5s ease-in-out infinite;
        }

        .float-chip:nth-child(2) {
            animation-delay: -1.4s;
        }

        .float-chip:nth-child(3) {
            animation-delay: -2.8s;
        }

        @keyframes chipFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .scan-line {
            position: absolute;
            left: 2%;
            right: 2%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #91e4ff 30%, #fff 50%, #91e4ff 70%, transparent);
            filter: drop-shadow(0 0 10px #67e8f9);
            animation: scan 3.2s ease-in-out infinite;
        }

        @keyframes scan {
            0% {
                top: 10%;
                opacity: 0;
            }

            12% {
                opacity: 1;
            }

            88% {
                opacity: 1;
            }

            100% {
                top: 90%;
                opacity: 0;
            }
        }

        .sheet-dot {
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            border: 1px solid rgba(148, 163, 184, .65);
            background: rgba(255, 255, 255, .78);
            box-shadow: inset 0 0 0 3px rgba(255, 255, 255, .8);
        }

        .sheet-dot.filled {
            background: #0f172a;
            border-color: #0f172a;
        }

        .sheet-dot.detected {
            outline: 2px solid #1fc3f3;
            outline-offset: 2px;
        }

        .sheet-dot.error {
            outline: 2px solid #fb7185;
            outline-offset: 2px;
        }

        .tilt-card {
            transform-style: preserve-3d;
            transition: transform .18s ease-out, border-color .25s ease, box-shadow .25s ease;
            will-change: transform;
        }

        .tilt-card:hover {
            border-color: rgba(145, 228, 255, .40);
            box-shadow: 0 26px 80px rgba(3, 51, 78, .38);
        }

        .tilt-card>* {
            transform: translateZ(18px);
        }

        .icon-orbit {
            position: relative;
            isolation: isolate;
        }

        .icon-orbit::before {
            content: '';
            position: absolute;
            inset: -10px;
            border: 1px dashed rgba(103, 232, 249, .28);
            border-radius: 9999px;
            animation: spin 10s linear infinite;
            z-index: -1;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .metric-ring {
            --value: 75;
            width: 118px;
            aspect-ratio: 1;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: conic-gradient(#67e8f9 calc(var(--value) * 1%), rgba(255, 255, 255, .10) 0);
            position: relative;
        }

        .metric-ring::before {
            content: '';
            position: absolute;
            inset: 8px;
            border-radius: inherit;
            background: #075985;
            border: 1px solid rgba(255, 255, 255, .08);
        }

        .metric-ring>span {
            position: relative;
            z-index: 1;
        }

        .architecture-grid {
            background-image: radial-gradient(circle, rgba(103, 232, 249, .20) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .flow-line {
            position: absolute;
            height: 2px;
            background: linear-gradient(90deg, transparent, #91e4ff, #675cff, transparent);
            overflow: hidden;
        }

        .flow-line::after {
            content: '';
            position: absolute;
            top: -3px;
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: white;
            box-shadow: 0 0 16px #67e8f9;
            animation: dataFlow 2.2s linear infinite;
        }

        @keyframes dataFlow {
            from {
                left: -5%;
            }

            to {
                left: 105%;
            }
        }

        .step-line {
            background: linear-gradient(90deg, rgba(145, 228, 255, .20), rgba(103, 92, 255, .58), rgba(145, 228, 255, .20));
        }

        .marquee-track {
            animation: marquee 22s linear infinite;
            width: max-content;
        }

        @keyframes marquee {
            to {
                transform: translateX(-50%);
            }
        }

        .reveal-item {
            opacity: 0;
            transform: translateY(28px);
        }

        .mobile-menu {
            max-height: 0;
            opacity: 0;
            overflow: hidden;
            transition: max-height .35s ease, opacity .25s ease;
        }

        .mobile-menu.open {
            max-height: 460px;
            opacity: 1;
        }

        /* Độ tương phản chữ: sáng, rõ trên toàn bộ nền sky-blue. */
        body {
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body .text-white {
            color: #ffffff !important;
            text-shadow: 0 1px 2px rgba(3, 61, 94, .28);
        }

        body .text-slate-200 {
            color: #f5fcff !important;
        }

        body .text-slate-300 {
            color: #eaf9ff !important;
        }

        body .text-slate-400 {
            color: #d7f3ff !important;
        }

        body .text-slate-500 {
            color: #bdeaff !important;
        }

        body .text-slate-600 {
            color: #a8def5 !important;
        }

        body .text-slate-300\/75 {
            color: #e6f8ff !important;
        }

        body .text-slate-300\/65 {
            color: #def5ff !important;
        }

        body .text-slate-300\/60 {
            color: #d8f2ff !important;
        }

        body .text-sky\/70 {
            color: #e6fbff !important;
        }

        .text-gradient {
            filter: drop-shadow(0 3px 14px rgba(3, 75, 115, .48));
        }

        .light-sheet,
        .light-sheet * {
            text-shadow: none !important;
        }

        .light-sheet .text-slate-500 {
            color: #64748b !important;
        }

        .light-sheet .text-slate-900 {
            color: #0f172a !important;
        }

        .light-sheet .text-white {
            color: #ffffff !important;
        }

        section[id] {
            scroll-margin-top: 88px;
        }

        img,
        svg,
        canvas {
            max-width: 100%;
        }

        h1,
        h2,
        h3,
        h4,
        p,
        a,
        span {
            overflow-wrap: anywhere;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        @media (max-width: 1023px) {
            .hero-stage {
                min-height: 560px;
            }

            .hero-panel {
                transform: none !important;
            }
        }

        @media (max-width: 767px) {
            .site-shell {
                width: min(calc(100% - 24px), 1440px);
            }

            #site-header .site-shell {
                gap: 10px;
            }

            .brand-subtitle {
                max-width: 170px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                letter-spacing: .14em !important;
            }

            .hero-copy {
                position: relative;
                z-index: 2;
            }

            .hero-stage {
                min-height: 720px;
                width: 100%;
            }

            .hero-panel {
                inset-inline: 0;
                width: 100% !important;
            }

            .float-chip {
                display: none !important;
            }

            .glass,
            .glass-dark {
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
            }
        }

        @media (max-width: 479px) {
            #hero .site-shell {
                gap: 34px;
                padding-top: 42px;
                padding-bottom: 54px;
            }

            #hero h1 {
                font-size: clamp(2.15rem, 10.5vw, 2.75rem);
                line-height: 1.1;
            }

            .hero-copy .magnetic {
                width: 100%;
                justify-content: center;
            }

            .hero-stage {
                min-height: 820px;
            }

            .hero-panel>.glass {
                padding: .65rem;
                border-radius: 24px;
            }

            .hero-panel>.glass>div {
                border-radius: 20px;
                padding: .75rem;
            }

            .metric-ring {
                width: 104px;
            }

            .mobile-menu.open {
                max-height: 520px;
            }
        }

        @media (max-width: 359px) {
            .brand-subtitle {
                display: none;
            }

            .hero-stage {
                min-height: 875px;
            }

            #site-header .site-shell {
                width: calc(100% - 16px);
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: .001ms !important;
            }

            .reveal-item {
                opacity: 1 !important;
                transform: none !important;
            }
        }
    </style>
</head>

<body class="font-sans antialiased">
    <div class="noise"></div>

    <header id="site-header"
        class="fixed inset-x-0 top-0 z-50 border-b border-white/15 bg-ink/80 backdrop-blur-2xl shadow-[0_10px_35px_rgba(3,80,120,.22)] transition-all duration-300">
        <div class="site-shell flex h-[76px] items-center justify-between">
            <a href="#hero" class="group flex items-center gap-3" aria-label="OptiMark OMR">
                <span
                    class="relative grid h-11 w-11 place-items-center rounded-2xl border border-cyan/20 bg-gradient-to-br from-cyan/20 to-violet/20 shadow-glow">
                    <span
                        class="material-symbols-outlined text-[26px] text-cyan transition-transform duration-300 group-hover:rotate-12"
                        style="font-variation-settings:'FILL' 1">document_scanner</span>
                    <span
                        class="absolute -right-1 -top-1 h-3 w-3 rounded-full border-2 border-ink bg-emerald-400"></span>
                </span>
                <span>
                    <span class="block text-[17px] font-extrabold tracking-tight text-white">OptiMark OMR</span>
                    <span
                        class="block text-[10px] font-semibold uppercase tracking-[.28em] brand-subtitle text-cyan-50">Khoa
                        Thông tin & Truyền thông</span>
                </span>
            </a>

            <nav class="hidden items-center gap-7 lg:flex" aria-label="Điều hướng chính">
                <a class="nav-link active text-sm font-semibold text-white" href="#hero">Trang chủ</a>
                <a class="nav-link text-sm font-semibold text-slate-300 hover:text-white" href="#metrics">Kết quả</a>
                <a class="nav-link text-sm font-semibold text-slate-300 hover:text-white" href="#features">Tính năng</a>
                <a class="nav-link text-sm font-semibold text-slate-300 hover:text-white" href="#architecture">Kiến
                    trúc</a>
                <a class="nav-link text-sm font-semibold text-slate-300 hover:text-white" href="#process">Quy trình</a>
                <a class="nav-link text-sm font-semibold text-slate-300 hover:text-white" href="#authors">Tác giả</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="btn-primary hidden items-center gap-2 rounded-xl px-5 py-3 text-sm font-bold text-white sm:flex">
                        <span class="material-symbols-outlined text-[19px]">space_dashboard</span>
                        Vào hệ thống
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="btn-primary hidden items-center gap-2 rounded-xl px-5 py-3 text-sm font-bold text-white sm:flex">
                        <span class="material-symbols-outlined text-[19px]">login</span>
                        Đăng nhập
                    </a>
                @endauth

                <button id="menu-toggle"
                    class="grid h-11 w-11 place-items-center rounded-xl border border-white/10 bg-white/5 text-white lg:hidden"
                    aria-expanded="false" aria-controls="mobile-menu" aria-label="Mở menu">
                    <span class="material-symbols-outlined">menu</span>
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="mobile-menu border-t border-white/10 bg-ink/95 lg:hidden">
            <div class="site-shell flex flex-col gap-1 py-4">
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-white hover:bg-white/5" href="#hero">Trang
                    chủ</a>
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white"
                    href="#metrics">Kết quả</a>
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white"
                    href="#features">Tính năng</a>
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white"
                    href="#architecture">Kiến trúc</a>
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white"
                    href="#process">Quy trình</a>
                <a class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white"
                    href="#authors">Tác giả</a>
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="btn-primary mt-3 flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold text-white">Vào
                        hệ thống</a>
                @else
                    <a href="{{ route('login') }}"
                        class="btn-primary mt-3 flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold text-white">Đăng
                        nhập</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section id="hero" class="hero-glow relative isolate min-h-screen overflow-hidden pt-[76px]">
            <div class="grid-bg absolute inset-0 -z-20"></div>
            <div class="orb left-[-8rem] top-20 h-72 w-72 bg-cyan/30"></div>
            <div class="orb right-[-4rem] top-40 h-96 w-96 bg-violet/20" style="animation-delay:-3s"></div>
            <div class="orb bottom-0 left-[38%] h-60 w-60 bg-sky/15" style="animation-delay:-5s"></div>

            <div
                class="site-shell grid min-h-[calc(100vh-76px)] grid-cols-1 items-center gap-14 py-16 lg:grid-cols-12 lg:py-20">
                <div class="relative z-10 lg:col-span-6 xl:col-span-6">
                    <div class="hero-copy">
                        <div
                            class="mb-6 inline-flex items-center gap-2 rounded-full border border-cyan/20 bg-cyan/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[.2em] text-cyan">
                            <span class="relative flex h-2 w-2">
                                <span
                                    class="absolute inline-flex h-full w-full animate-ping rounded-full bg-cyan opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-cyan"></span>
                            </span>
                            Laravel • FastAPI • OpenCV • YOLOv8n
                        </div>

                        <h1
                            class="max-w-4xl text-4xl font-extrabold leading-[1.08] tracking-[-.04em] text-white sm:text-5xl lg:text-6xl xl:text-7xl">
                            Website hỗ trợ chấm điểm
                            <span class="text-gradient block">phiếu trả lời trắc nghiệm.</span>
                        </h1>

                        <p class="mt-7 max-w-2xl text-base leading-8 text-slate-300 sm:text-lg">
                            OptiMark OMR tiếp nhận ảnh chụp hoặc ảnh quét phiếu chuẩn, căn chỉnh bằng OpenCV, SIFT và
                            Homography, nhận dạng ô trả lời bằng YOLOv8n, sau đó đối chiếu đáp án theo mã đề để Laravel
                            tính điểm, lưu cảnh báo và hỗ trợ giảng viên kiểm tra trước khi công bố.
                        </p>

                        <div class="mt-9 flex flex-wrap gap-4">
                            <a href="{{ route('login') }}"
                                class="btn-primary magnetic inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-sm font-extrabold text-white sm:text-base">
                                Trải nghiệm hệ thống
                                <span class="material-symbols-outlined text-[20px]">arrow_outward</span>
                            </a>
                            <a href="#demo"
                                class="btn-secondary magnetic inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-sm font-bold text-white sm:text-base">
                                <span class="material-symbols-outlined text-[20px] text-cyan">play_circle</span>
                                Xem mô phỏng
                            </a>
                        </div>

                        <div class="mt-10 grid max-w-2xl grid-cols-2 gap-4 sm:grid-cols-4">
                            <div class="glass rounded-2xl p-4">
                                <p class="counter text-2xl font-extrabold text-white" data-target="40">0</p>
                                <p class="mt-1 text-xs font-semibold text-slate-400">Câu / phiếu</p>
                            </div>
                            <div class="glass rounded-2xl p-4">
                                <p class="text-2xl font-extrabold text-white"><span class="counter"
                                        data-target="97.4" data-decimals="1">0</span>%</p>
                                <p class="mt-1 text-xs font-semibold text-slate-400">mAP@0.5</p>
                            </div>
                            <div class="glass rounded-2xl p-4">
                                <p class="text-2xl font-extrabold text-white"><span class="counter"
                                        data-target="60">0</span></p>
                                <p class="mt-1 text-xs font-semibold text-slate-400">Phiếu thử nghiệm</p>
                            </div>
                            <div class="glass rounded-2xl p-4">
                                <p class="text-2xl font-extrabold text-white"><span class="counter"
                                        data-target="2400">0</span></p>
                                <p class="mt-1 text-xs font-semibold text-slate-400">Câu đối chiếu</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hero-stage relative lg:col-span-6 xl:col-span-6" id="hero-stage">
                    <canvas id="hero-canvas" class="absolute inset-0 h-full w-full opacity-90"></canvas>

                    <div id="hero-panel"
                        class="hero-panel absolute inset-x-2 top-1/2 z-10 mx-auto w-[min(94%,620px)] -translate-y-1/2">
                        <div class="glass relative overflow-hidden rounded-[30px] p-4 shadow-card sm:p-5">
                            <div class="absolute inset-0 bg-gradient-to-br from-white/10 via-transparent to-cyan/5">
                            </div>
                            <div class="relative rounded-[24px] border border-white/10 bg-[#075985]/95 p-4 sm:p-5">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-4">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-11 w-11 place-items-center rounded-2xl bg-cyan/10 text-cyan">
                                            <span class="material-symbols-outlined">document_scanner</span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-extrabold text-white">Đang xử lý phiếu trả lời</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-400">Ảnh minh họa • Mã
                                                đề 101</p>
                                        </div>
                                    </div>
                                    <div
                                        class="rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-3 py-2 text-right">
                                        <p class="text-lg font-extrabold text-emerald-300">8,5</p>
                                        <p class="text-[9px] font-bold uppercase tracking-[.18em] text-emerald-300/70">
                                            Điểm minh họa</p>
                                    </div>
                                </div>

                                <div class="mt-4 grid gap-4 sm:grid-cols-[1.15fr_.85fr]">
                                    <div
                                        class="light-sheet relative overflow-hidden rounded-2xl bg-slate-100 p-4 text-slate-900 shadow-inner">
                                        <div class="scan-line"></div>
                                        <div
                                            class="mb-3 flex items-center justify-between border-b border-slate-300 pb-2">
                                            <div>
                                                <p class="text-[10px] font-extrabold uppercase tracking-widest">Phiếu
                                                    trả lời</p>
                                                <p class="text-[8px] text-slate-500">OptiMark OMR</p>
                                            </div>
                                            <div
                                                class="grid h-8 w-8 place-items-center rounded-lg bg-slate-900 text-[9px] font-bold text-white">
                                                101</div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                            @for ($column = 0; $column < 4; $column++)
                                                <div class="space-y-1.5">
                                                    @for ($row = 1; $row <= 10; $row++)
                                                        <div class="flex items-center gap-1">
                                                            <span
                                                                class="w-4 text-[7px] font-bold text-slate-500">{{ $column * 10 + $row }}</span>
                                                            @for ($answer = 0; $answer < 4; $answer++)
                                                                @php
                                                                    $question = $column * 10 + $row;
                                                                    $filled = ($question + $answer) % 4 === 0;
                                                                    $detected = $question % 7 === 0 && $answer === 1;
                                                                    $error =
                                                                        $question === 14 && in_array($answer, [0, 2]);
                                                                @endphp
                                                                <span
                                                                    class="sheet-dot {{ $filled ? 'filled' : '' }} {{ $detected ? 'detected' : '' }} {{ $error ? 'error' : '' }}"></span>
                                                            @endfor
                                                        </div>
                                                    @endfor
                                                </div>
                                            @endfor
                                        </div>
                                        <div class="mt-4 grid grid-cols-3 gap-2">
                                            <div class="h-2 rounded-full bg-slate-300"></div>
                                            <div class="h-2 rounded-full bg-slate-300"></div>
                                            <div class="h-2 rounded-full bg-slate-300"></div>
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-3">
                                        <div class="rounded-2xl border border-cyan/15 bg-cyan/5 p-4">
                                            <div class="mb-3 flex items-center justify-between">
                                                <span class="text-[11px] font-bold text-cyan">AI Server</span>
                                                <span
                                                    class="rounded-full bg-cyan/10 px-2 py-1 text-[9px] font-bold text-cyan">LIVE</span>
                                            </div>
                                            <div class="space-y-3">
                                                <div>
                                                    <div class="mb-1 flex justify-between text-[10px] text-slate-400">
                                                        <span>Căn chỉnh ảnh</span><span>Hoàn tất</span></div>
                                                    <div class="h-1.5 overflow-hidden rounded-full bg-white/5">
                                                        <div
                                                            class="h-full w-full rounded-full bg-gradient-to-r from-cyan to-sky">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="mb-1 flex justify-between text-[10px] text-slate-400">
                                                        <span>YOLOv8n mAP@0.5</span><span>97,4%</span></div>
                                                    <div class="h-1.5 overflow-hidden rounded-full bg-white/5">
                                                        <div
                                                            class="h-full w-[97.4%] rounded-full bg-gradient-to-r from-cyan to-violet">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="mb-1 flex justify-between text-[10px] text-slate-400">
                                                        <span>Điểm minh họa</span><span>8,5/10</span></div>
                                                    <div class="h-1.5 overflow-hidden rounded-full bg-white/5">
                                                        <div
                                                            class="h-full w-[85%] rounded-full bg-gradient-to-r from-emerald-400 to-cyan">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="rounded-2xl border border-emerald-400/15 bg-emerald-400/5 p-3">
                                            <div class="flex gap-2">
                                                <span
                                                    class="material-symbols-outlined text-[18px] text-emerald-300">check_circle</span>
                                                <div>
                                                    <p class="text-[10px] font-bold text-emerald-200">Đã căn chỉnh ảnh
                                                    </p>
                                                    <p class="mt-1 text-[9px] leading-4 text-slate-400">SIFT, FLANN và
                                                        Homography đưa ảnh về mặt phẳng chuẩn.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="rounded-2xl border border-rose-400/15 bg-rose-400/5 p-3">
                                            <div class="flex gap-2">
                                                <span
                                                    class="material-symbols-outlined text-[18px] text-rose-300">warning</span>
                                                <div>
                                                    <p class="text-[10px] font-bold text-rose-200">Cảnh báo câu 14</p>
                                                    <p class="mt-1 text-[9px] leading-4 text-slate-400">Phát hiện nhiều
                                                        hơn một đáp án.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="float-chip glass absolute left-0 top-[16%] z-20 hidden items-center gap-2 rounded-2xl px-4 py-3 text-xs font-bold text-white sm:flex">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-cyan/10 text-cyan"><span
                                class="material-symbols-outlined text-[19px]">auto_fix_high</span></span>
                        Tự động căn phiếu
                    </div>
                    <div
                        class="float-chip glass absolute bottom-[12%] right-0 z-20 hidden items-center gap-2 rounded-2xl px-4 py-3 text-xs font-bold text-white sm:flex">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-violet/10 text-violet-300"><span
                                class="material-symbols-outlined text-[19px]">neurology</span></span>
                        YOLOv8n nhận dạng
                    </div>
                    <div
                        class="float-chip glass absolute right-[5%] top-[7%] z-20 hidden items-center gap-2 rounded-2xl px-4 py-3 text-xs font-bold text-white xl:flex">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 shadow-[0_0_16px_#34d399]"></span>
                        AI Server Online
                    </div>
                </div>
            </div>

            <div
                class="absolute bottom-6 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-2 text-[10px] font-bold uppercase tracking-[.28em] text-slate-500 lg:flex">
                Cuộn để khám phá
                <span class="material-symbols-outlined animate-bounce text-cyan">keyboard_arrow_down</span>
            </div>
        </section>

        <section class="overflow-hidden border-y border-white/5 bg-white/[.025] py-5">
            <div class="marquee-track flex items-center gap-4 pr-4">
                @for ($repeat = 0; $repeat < 2; $repeat++)
                    @foreach (['Laravel', 'FastAPI', 'Python', 'OpenCV', 'YOLOv8n', 'MySQL', 'SIFT', 'Homography', 'Claude API', 'Tailwind CSS'] as $tech)
                        <div
                            class="flex items-center gap-2 rounded-full border border-white/8 bg-white/5 px-5 py-2 text-xs font-bold text-slate-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-cyan"></span>{{ $tech }}
                        </div>
                    @endforeach
                @endfor
            </div>
        </section>

        <section id="metrics" class="relative py-24 sm:py-28">
            <div class="orb -left-24 top-1/2 h-72 w-72 bg-cyan/10"></div>
            <div class="site-shell relative">
                <div class="reveal-item mx-auto max-w-3xl text-center">
                    <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Kết quả thực
                        nghiệm</span>
                    <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Kết quả huấn
                        luyện và thực nghiệm của đề tài</h2>
                    <p class="mx-auto mt-5 max-w-2xl text-base leading-8 text-slate-400">Mô hình YOLOv8n được huấn
                        luyện 100 epoch trên Kaggle; các chỉ số dưới đây lấy từ tập kiểm định và đợt thực nghiệm 60
                        phiếu.</p>
                </div>

                <div class="mt-14 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="tilt-card glass reveal-item rounded-[28px] p-6">
                        <div class="flex items-center justify-between">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-cyan/10 text-cyan"><span
                                    class="material-symbols-outlined">target</span></span>
                            <span
                                class="rounded-full border border-cyan/15 bg-cyan/5 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-cyan">Validation</span>
                        </div>
                        <p class="mt-7 text-4xl font-extrabold text-white"><span class="counter" data-target="92.8"
                                data-decimals="1">0</span>%</p>
                        <p class="mt-2 text-sm font-bold text-slate-200">Precision</p>
                        <p class="mt-3 text-sm leading-6 text-slate-300/75">Tỷ lệ dự đoán đúng trong tổng số các ô được
                            mô hình phát hiện.</p>
                    </article>

                    <article class="tilt-card glass reveal-item rounded-[28px] p-6">
                        <div class="flex items-center justify-between">
                            <span
                                class="grid h-12 w-12 place-items-center rounded-2xl bg-violet/10 text-violet-300"><span
                                    class="material-symbols-outlined">search_check</span></span>
                            <span
                                class="rounded-full border border-violet/15 bg-violet/5 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-violet-300">Validation</span>
                        </div>
                        <p class="mt-7 text-4xl font-extrabold text-white"><span class="counter" data-target="98.3"
                                data-decimals="1">0</span>%</p>
                        <p class="mt-2 text-sm font-bold text-slate-200">Recall</p>
                        <p class="mt-3 text-sm leading-6 text-slate-300/75">Tỷ lệ các ô thật được mô hình phát hiện
                            đúng trên tập kiểm định.</p>
                    </article>

                    <article class="tilt-card glass reveal-item rounded-[28px] p-6">
                        <div class="flex items-center justify-between">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sky/10 text-sky"><span
                                    class="material-symbols-outlined">analytics</span></span>
                            <span
                                class="rounded-full border border-sky/15 bg-sky/5 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-sky">YOLOv8n</span>
                        </div>
                        <p class="mt-7 text-4xl font-extrabold text-white"><span class="counter" data-target="97.4"
                                data-decimals="1">0</span>%</p>
                        <p class="mt-2 text-sm font-bold text-slate-200">mAP@0.5</p>
                        <p class="mt-3 text-sm leading-6 text-slate-300/75">Độ chính xác trung bình tại ngưỡng IoU bằng
                            0,5.</p>
                    </article>

                    <article class="tilt-card glass reveal-item rounded-[28px] p-6">
                        <div class="flex items-center justify-between">
                            <span
                                class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-400/10 text-emerald-300"><span
                                    class="material-symbols-outlined">monitoring</span></span>
                            <span
                                class="rounded-full border border-emerald-400/15 bg-emerald-400/5 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300">YOLOv8n</span>
                        </div>
                        <p class="mt-7 text-4xl font-extrabold text-white"><span class="counter" data-target="90.3"
                                data-decimals="1">0</span>%</p>
                        <p class="mt-2 text-sm font-bold text-slate-200">mAP@0.5:0.95</p>
                        <p class="mt-3 text-sm leading-6 text-slate-300/75">Độ chính xác trung bình qua nhiều ngưỡng
                            IoU từ 0,5 đến 0,95.</p>
                    </article>
                </div>

                <div class="mt-8 grid gap-5 lg:grid-cols-2">
                    <article
                        class="reveal-item rounded-[32px] border border-white/10 bg-gradient-to-br from-cyan/10 via-white/[.035] to-sky/10 p-6 sm:p-8">
                        <span
                            class="inline-flex rounded-full bg-white/5 px-3 py-1 text-[10px] font-bold uppercase tracking-[.2em] text-cyan">Dữ
                            liệu huấn luyện</span>
                        <h3 class="mt-4 text-2xl font-extrabold text-white">YOLOv8n nhận dạng hai trạng thái ô trả lời
                        </h3>
                        <p class="mt-4 text-sm leading-7 text-slate-300/75">Tập dữ liệu gồm hai lớp <strong
                                class="text-white">bubble_filled</strong> và <strong
                                class="text-white">bubble_empty</strong>, được chia 80% cho huấn luyện và 20% cho kiểm
                            định.</p>
                        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white"><span class="counter"
                                        data-target="404">0</span></p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Ảnh dữ liệu</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white"><span class="counter"
                                        data-target="22197">0</span></p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Tổng nhãn</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white">2</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Lớp nhận dạng</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white">100</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Epoch</p>
                            </div>
                        </div>
                    </article>

                    <article
                        class="reveal-item rounded-[32px] border border-white/10 bg-gradient-to-br from-violet/10 via-white/[.035] to-cyan/10 p-6 sm:p-8">
                        <span
                            class="inline-flex rounded-full bg-white/5 px-3 py-1 text-[10px] font-bold uppercase tracking-[.2em] text-violet-300">Thực
                            nghiệm 60 phiếu</span>
                        <h3 class="mt-4 text-2xl font-extrabold text-white">2.400/2.400 câu được nhận dạng đúng trong
                            phạm vi đối chiếu</h3>
                        <p class="mt-4 text-sm leading-7 text-slate-300/75">Hệ thống xử lý được toàn bộ 60 phiếu; 35
                            phiếu chấm đúng hoàn toàn, 25 phiếu được gắn cờ để kiểm tra và không có phiếu nào không chấm
                            được.</p>
                        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white">60</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Phiếu thử nghiệm</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-white">35</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Đúng hoàn toàn</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-rose-200">25</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Phiếu kiểm tra</p>
                            </div>
                            <div class="rounded-2xl border border-white/8 bg-black/10 p-4 text-center">
                                <p class="text-2xl font-extrabold text-cyan">31</p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-300/65">Cảnh báo</p>
                            </div>
                        </div>
                        <p class="mt-5 text-xs leading-6 text-slate-300/60">Các kết quả này chỉ phản ánh tập phiếu
                            chuẩn và điều kiện thực nghiệm của khóa luận; ảnh mờ, thiếu sáng, mất góc hoặc lệch mạnh vẫn
                            cần được kiểm tra lại.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="features" class="relative border-y border-white/5 bg-white/[.025] py-24 sm:py-28">
            <div class="site-shell">
                <div class="grid gap-8 lg:grid-cols-[.9fr_1.1fr] lg:items-end">
                    <div class="reveal-item">
                        <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Hệ sinh thái chức
                            năng</span>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Không chỉ
                            nhận dạng, mà là một quy trình chấm thi hoàn chỉnh</h2>
                    </div>
                    <p class="reveal-item max-w-2xl text-base leading-8 text-slate-400 lg:justify-self-end">Hệ thống
                        phục vụ ba nhóm người dùng gồm quản trị viên, giảng viên và sinh viên; hỗ trợ quản lý dữ liệu,
                        chấm điểm, rà soát cảnh báo, công bố kết quả và tra cứu bằng trợ lý AI.</p>
                </div>

                <div class="mt-14 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @php
                        $features = [
                            [
                                'crop_free',
                                'OpenCV, SIFT & Homography',
                                'Căn chỉnh ảnh phiếu',
                                'Tìm điểm đặc trưng, biến đổi phối cảnh, chuẩn hóa ảnh và cắt các vùng mã sinh viên, mã đề, số thứ tự và đáp án.',
                            ],
                            [
                                'neurology',
                                'YOLOv8n',
                                'Nhận dạng ô trả lời',
                                'Phát hiện hai lớp bubble_filled và bubble_empty, sau đó ánh xạ thành đáp án A, B, C hoặc D của từng câu.',
                            ],
                            [
                                'warning',
                                'Kiểm soát kết quả',
                                'Cảnh báo cần rà soát',
                                'Ghi nhận bỏ trống, tô nhiều đáp án, mã đề không khớp hoặc không nhận dạng được mã sinh viên.',
                            ],
                            [
                                'database',
                                'Laravel & MySQL',
                                'Quản lý nghiệp vụ',
                                'Quản lý tài khoản, phân quyền, học phần, sinh viên, kỳ thi, mã đề, nhóm thi, đáp án, bài chấm và nhật ký hiệu chỉnh.',
                            ],
                            [
                                'smart_toy',
                                'Claude API',
                                'Trợ lý AI giảng viên',
                                'Hỗ trợ giảng viên tra cứu dữ liệu hệ thống bằng ngôn ngữ tự nhiên dưới sự kiểm soát của Laravel.',
                            ],
                            [
                                'download',
                                'Excel & PDF',
                                'Công bố và xuất kết quả',
                                'Tổng hợp bảng điểm, lọc kết quả theo kỳ thi, mã đề hoặc nhóm thi và công bố cho sinh viên.',
                            ],
                        ];
                    @endphp
                    @foreach ($features as $index => $feature)
                        <article class="tilt-card glass-dark reveal-item group rounded-[28px] p-6 sm:p-7">
                            <div class="flex items-start justify-between gap-4">
                                <span
                                    class="icon-orbit grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-cyan/15 to-violet/15 text-cyan">
                                    <span class="material-symbols-outlined">{{ $feature[0] }}</span>
                                </span>
                                <span
                                    class="text-[10px] font-extrabold uppercase tracking-[.2em] text-slate-500">0{{ $index + 1 }}</span>
                            </div>
                            <p class="mt-7 text-[11px] font-extrabold uppercase tracking-[.18em] text-cyan">
                                {{ $feature[1] }}</p>
                            <h3 class="mt-2 text-xl font-extrabold text-white">{{ $feature[2] }}</h3>
                            <p class="mt-4 text-sm leading-7 text-slate-400">{{ $feature[3] }}</p>
                            <div
                                class="mt-6 flex items-center gap-2 text-xs font-bold text-slate-500 transition-colors group-hover:text-cyan">
                                Tìm hiểu chi tiết <span
                                    class="material-symbols-outlined text-[17px] transition-transform group-hover:translate-x-1">arrow_forward</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="demo" class="relative py-24 sm:py-28">
            <div class="orb right-[-8rem] top-1/3 h-96 w-96 bg-violet/10"></div>
            <div class="site-shell relative">
                <div class="reveal-item mx-auto max-w-3xl text-center">
                    <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Mô phỏng tương tác</span>
                    <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Một phiếu thi đi
                        qua hệ thống như thế nào?</h2>
                    <p class="mx-auto mt-5 max-w-2xl text-base leading-8 text-slate-400">Mô phỏng trực quan luồng xử lý
                        từ ảnh gốc đến kết quả có cảnh báo.</p>
                </div>

                <div
                    class="reveal-item mt-14 grid gap-5 rounded-[34px] border border-white/10 bg-white/[.035] p-4 shadow-card sm:p-6 lg:grid-cols-[1.1fr_.9fr]">
                    <div
                        class="relative min-h-[500px] overflow-hidden rounded-[28px] border border-white/10 bg-gradient-to-br from-[#0ea5e9] to-[#075985] p-5 sm:p-7">
                        <div class="absolute inset-0 architecture-grid opacity-40"></div>
                        <div class="relative flex items-center justify-between">
                            <div>
                                <p class="text-sm font-extrabold text-white">Pipeline xử lý ảnh</p>
                                <p class="mt-1 text-xs text-slate-500">FastAPI AI Server</p>
                            </div>
                            <span
                                class="flex items-center gap-2 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1.5 text-[10px] font-bold text-emerald-300">
                                <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span> Online
                            </span>
                        </div>

                        <div class="relative mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            @foreach ([['image', 'Ảnh gốc'], ['crop_rotate', 'Căn chỉnh'], ['filter_center_focus', 'Nhận dạng'], ['fact_check', 'Kết quả']] as $stage)
                                <div class="rounded-2xl border border-white/10 bg-white/5 p-4 text-center">
                                    <span
                                        class="material-symbols-outlined text-[28px] text-cyan">{{ $stage[0] }}</span>
                                    <p class="mt-2 text-[11px] font-bold text-slate-300">{{ $stage[1] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="relative mt-8 grid gap-4 sm:grid-cols-[.8fr_1.2fr]">
                            <div class="rounded-3xl border border-white/10 bg-black/15 p-4">
                                <div class="aspect-[3/4] rounded-2xl bg-slate-100 p-4 text-slate-900 shadow-inner"
                                    style="transform:rotate(-4deg)">
                                    <div class="h-2 w-24 rounded-full bg-slate-900"></div>
                                    <div class="mt-3 h-1.5 w-full rounded-full bg-slate-300"></div>
                                    <div class="mt-5 grid grid-cols-4 gap-2">
                                        @for ($i = 0; $i < 40; $i++)
                                            <div class="flex gap-1">
                                                <span
                                                    class="h-2.5 w-2.5 rounded-full border border-slate-400 {{ $i % 4 === 0 ? 'bg-slate-900' : '' }}"></span>
                                                <span
                                                    class="h-2.5 w-2.5 rounded-full border border-slate-400 {{ $i % 7 === 0 ? 'bg-slate-900' : '' }}"></span>
                                                <span class="h-2.5 w-2.5 rounded-full border border-slate-400"></span>
                                                <span class="h-2.5 w-2.5 rounded-full border border-slate-400"></span>
                                            </div>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-3">
                                <div class="rounded-2xl border border-cyan/15 bg-cyan/5 p-4">
                                    <div class="flex items-center justify-between text-xs"><span
                                            class="font-bold text-slate-300">01. SIFT + FLANN</span><span
                                            class="text-cyan">Hoàn tất</span></div>
                                    <p class="mt-2 text-[11px] leading-5 text-slate-500">Tìm điểm đặc trưng và ghép cặp
                                        với mẫu phiếu chuẩn.</p>
                                </div>
                                <div class="rounded-2xl border border-violet/15 bg-violet/5 p-4">
                                    <div class="flex items-center justify-between text-xs"><span
                                            class="font-bold text-slate-300">02. Homography</span><span
                                            class="text-violet-300">Hoàn tất</span></div>
                                    <p class="mt-2 text-[11px] leading-5 text-slate-500">Biến đổi phối cảnh, đưa ảnh về
                                        đúng mặt phẳng chuẩn.</p>
                                </div>
                                <div class="rounded-2xl border border-emerald-400/15 bg-emerald-400/5 p-4">
                                    <div class="flex items-center justify-between text-xs"><span
                                            class="font-bold text-slate-300">03. YOLOv8n</span><span
                                            class="text-emerald-300">40 câu</span></div>
                                    <p class="mt-2 text-[11px] leading-5 text-slate-500">Xác định trạng thái ô đã tô và
                                        chưa tô theo vùng đáp án.</p>
                                </div>
                                <div class="rounded-2xl border border-rose-400/15 bg-rose-400/5 p-4">
                                    <div class="flex items-center justify-between text-xs"><span
                                            class="font-bold text-slate-300">04. Kiểm tra quy tắc</span><span
                                            class="text-rose-300">1 cảnh báo</span></div>
                                    <p class="mt-2 text-[11px] leading-5 text-slate-500">Phát hiện câu 14 có nhiều hơn
                                        một đáp án được chọn.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5">
                        <div class="glass-dark rounded-[28px] p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[.18em] text-cyan">Kết quả minh họa
                                    </p>
                                    <h3 class="mt-2 text-2xl font-extrabold text-white">Kết quả chấm minh họa</h3>
                                    <p class="mt-1 text-sm text-slate-500">40 câu • Mã đề 101</p>
                                </div>
                                <span
                                    class="grid h-16 w-16 place-items-center rounded-2xl border border-emerald-400/20 bg-emerald-400/10 text-2xl font-extrabold text-emerald-300">8,5</span>
                            </div>
                            <div class="mt-6 grid grid-cols-3 gap-3">
                                <div class="rounded-2xl bg-white/5 p-4 text-center">
                                    <p class="text-xl font-extrabold text-white">34</p>
                                    <p class="mt-1 text-[10px] text-slate-500">Câu đúng</p>
                                </div>
                                <div class="rounded-2xl bg-white/5 p-4 text-center">
                                    <p class="text-xl font-extrabold text-white">5</p>
                                    <p class="mt-1 text-[10px] text-slate-500">Câu sai</p>
                                </div>
                                <div class="rounded-2xl bg-white/5 p-4 text-center">
                                    <p class="text-xl font-extrabold text-rose-300">1</p>
                                    <p class="mt-1 text-[10px] text-slate-500">Cảnh báo</p>
                                </div>
                            </div>
                        </div>

                        <div class="glass-dark flex-1 rounded-[28px] p-6">
                            <div class="flex items-center justify-between">
                                <h3 class="text-base font-extrabold text-white">Nhật ký xử lý</h3>
                                <span class="material-symbols-outlined text-cyan">history</span>
                            </div>
                            <div class="mt-5 space-y-5">
                                @foreach ([['cloud_upload', 'Ảnh đã được tải lên', 'Ảnh phiếu minh họa'], ['crop_rotate', 'Đã căn chỉnh phối cảnh', 'Sai lệch 15°'], ['neurology', 'YOLOv8n hoàn tất', '40 câu đã được ánh xạ'], ['warning', 'Đưa vào danh sách kiểm tra', 'Câu 14 tô nhiều đáp án']] as $log)
                                    <div class="flex gap-3">
                                        <span
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/5 text-cyan"><span
                                                class="material-symbols-outlined text-[19px]">{{ $log[0] }}</span></span>
                                        <div>
                                            <p class="text-xs font-bold text-slate-200">{{ $log[1] }}</p>
                                            <p class="mt-1 text-[10px] text-slate-500">{{ $log[2] }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="architecture" class="border-y border-white/5 bg-white/[.025] py-24 sm:py-28">
            <div class="site-shell">
                <div class="grid gap-8 lg:grid-cols-[.9fr_1.1fr] lg:items-end">
                    <div class="reveal-item">
                        <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Kiến trúc
                            Microservices</span>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Tách Web và
                            AI để dễ bảo trì, nâng cấp và mở rộng</h2>
                    </div>
                    <p class="reveal-item max-w-2xl text-base leading-8 text-slate-400 lg:justify-self-end">Laravel phụ
                        trách giao diện, nghiệp vụ, phân quyền và lưu trữ dữ liệu; FastAPI đảm nhận xử lý ảnh và nhận
                        dạng. Hai thành phần giao tiếp qua HTTP/API và trao đổi kết quả dưới dạng JSON.</p>
                </div>

                <div
                    class="reveal-item architecture-grid relative mt-14 min-h-[650px] overflow-hidden rounded-[34px] border border-white/10 bg-[#075985] p-5 shadow-card sm:p-8">
                    <div
                        class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(31,195,243,.12),transparent_42%)]">
                    </div>
                    <div class="relative grid min-h-[580px] items-center gap-8 lg:grid-cols-[1fr_.34fr_1fr]">
                        <div class="space-y-4">
                            <div class="glass tilt-card rounded-[28px] p-6">
                                <div class="flex items-center gap-4">
                                    <span
                                        class="grid h-14 w-14 place-items-center rounded-2xl bg-violet/10 text-violet-300"><span
                                            class="material-symbols-outlined">web</span></span>
                                    <div>
                                        <p class="text-lg font-extrabold text-white">Laravel Web</p>
                                        <p class="text-xs text-slate-500">Backend • Blade • Tailwind CSS</p>
                                    </div>
                                </div>
                                <div class="mt-6 grid grid-cols-2 gap-3">
                                    @foreach (['Xác thực & phân quyền', 'Quản lý kỳ thi', 'Tính điểm', 'Công bố kết quả'] as $item)
                                        <div
                                            class="rounded-xl bg-white/5 px-3 py-3 text-[11px] font-semibold text-slate-300">
                                            {{ $item }}</div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="glass tilt-card rounded-[28px] p-6">
                                <div class="flex items-center gap-4">
                                    <span
                                        class="grid h-14 w-14 place-items-center rounded-2xl bg-sky/10 text-sky"><span
                                            class="material-symbols-outlined">database</span></span>
                                    <div>
                                        <p class="text-lg font-extrabold text-white">MySQL Database</p>
                                        <p class="text-xs text-slate-500">Kỳ thi • Đáp án • Bài chấm</p>
                                    </div>
                                </div>
                                <div class="mt-5 flex flex-wrap gap-2">
                                    @foreach (['exams', 'exam_codes', 'answer_keys', 'submissions', 'submission_review_logs'] as $table)
                                        <span
                                            class="rounded-full border border-white/8 bg-white/5 px-3 py-1.5 text-[10px] font-bold text-slate-400">{{ $table }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="relative hidden h-full items-center justify-center lg:flex">
                            <div class="absolute left-0 right-0 top-[38%] h-[2px] bg-white/5"></div>
                            <div class="flow-line left-0 right-0 top-[38%]"></div>
                            <div class="absolute left-0 right-0 top-[62%] h-[2px] bg-white/5"></div>
                            <div class="flow-line left-0 right-0 top-[62%]" style="animation-direction:reverse"></div>
                            <div
                                class="glass relative z-10 grid h-28 w-28 place-items-center rounded-full text-center shadow-glow">
                                <div><span class="material-symbols-outlined text-3xl text-cyan">sync_alt</span>
                                    <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">HTTP
                                        / JSON</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="glass tilt-card rounded-[28px] p-6">
                                <div class="flex items-center gap-4">
                                    <span
                                        class="grid h-14 w-14 place-items-center rounded-2xl bg-emerald-400/10 text-emerald-300"><span
                                            class="material-symbols-outlined">memory</span></span>
                                    <div>
                                        <p class="text-lg font-extrabold text-white">FastAPI AI Server</p>
                                        <p class="text-xs text-slate-500">Python • OpenCV • YOLOv8n</p>
                                    </div>
                                </div>
                                <div class="mt-6 grid grid-cols-2 gap-3">
                                    @foreach (['SIFT + FLANN', 'Homography', 'ROI & Crop', 'YOLO Inference'] as $item)
                                        <div
                                            class="rounded-xl bg-white/5 px-3 py-3 text-[11px] font-semibold text-slate-300">
                                            {{ $item }}</div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="glass tilt-card rounded-[28px] p-6">
                                <div class="flex items-center gap-4">
                                    <span
                                        class="grid h-14 w-14 place-items-center rounded-2xl bg-violet/10 text-violet-300"><span
                                            class="material-symbols-outlined">smart_toy</span></span>
                                    <div>
                                        <p class="text-lg font-extrabold text-white">Trợ lý AI Claude</p>
                                        <p class="text-xs text-slate-500">Tra cứu dữ liệu bằng ngôn ngữ tự nhiên</p>
                                    </div>
                                </div>
                                <p class="mt-5 text-sm leading-7 text-slate-400">Hỗ trợ giảng viên hỏi nhanh về điểm
                                    số, sinh viên, mã đề và phổ điểm mà không cần viết câu lệnh truy vấn.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="process" class="relative py-24 sm:py-28">
            <div class="site-shell">
                <div class="reveal-item mx-auto max-w-3xl text-center">
                    <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Quy trình vận hành</span>
                    <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Từ thiết lập kỳ
                        thi đến công bố điểm</h2>
                    <p class="mx-auto mt-5 max-w-2xl text-base leading-8 text-slate-400">Bảy bước được tổ chức rõ ràng
                        để giảng viên có thể theo dõi và kiểm soát toàn bộ quá trình.</p>
                </div>

                <div class="relative mt-16">
                    <div class="step-line absolute left-[7%] right-[7%] top-7 hidden h-px lg:block"></div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-7">
                        @php
                            $steps = [
                                ['add_box', 'Tạo kỳ thi', 'Thiết lập học phần, học kỳ, năm học, thang điểm và số câu.'],
                                ['key', 'Quản lý đáp án', 'Nhập thủ công hoặc quét phiếu đáp án mẫu theo từng mã đề.'],
                                [
                                    'upload_file',
                                    'Tải phiếu trả lời',
                                    'Tải một hoặc nhiều ảnh phiếu của sinh viên lên hệ thống.',
                                ],
                                [
                                    'memory',
                                    'AI Server xử lý',
                                    'Căn chỉnh ảnh, cắt vùng thông tin và nhận dạng bằng YOLOv8n.',
                                ],
                                [
                                    'calculate',
                                    'Laravel tính điểm',
                                    'Đối chiếu khóa đáp án theo mã đề, tính điểm và lưu cảnh báo.',
                                ],
                                [
                                    'rule',
                                    'Rà soát kết quả',
                                    'Giảng viên xem ảnh, hiệu chỉnh và lưu nhật ký thay đổi khi cần.',
                                ],
                                [
                                    'campaign',
                                    'Công bố kết quả',
                                    'Xuất Excel/PDF và cho sinh viên xem kết quả sau khi xác nhận.',
                                ],
                            ];
                        @endphp
                        @foreach ($steps as $index => $step)
                            <article
                                class="reveal-item relative rounded-[24px] border border-white/10 bg-white/[.04] p-5 transition hover:-translate-y-1 hover:border-cyan/25 hover:bg-white/[.065]">
                                <div
                                    class="relative z-10 grid h-14 w-14 place-items-center rounded-2xl border border-cyan/20 bg-ink text-cyan shadow-glow">
                                    <span class="material-symbols-outlined">{{ $step[0] }}</span>
                                </div>
                                <p class="mt-5 text-[10px] font-extrabold uppercase tracking-[.2em] text-slate-500">
                                    Bước {{ $index + 1 }}</p>
                                <h3 class="mt-2 text-sm font-extrabold text-white">{{ $step[1] }}</h3>
                                <p class="mt-2 text-[11px] leading-5 text-slate-500">{{ $step[2] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-white/5 bg-white/[.025] py-24 sm:py-28">
            <div class="site-shell grid items-center gap-10 lg:grid-cols-[.9fr_1.1fr]">
                <div class="reveal-item">
                    <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Trợ lý AI cho giảng
                        viên</span>
                    <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-5xl">Hỏi dữ liệu bằng
                        ngôn ngữ tự nhiên</h2>
                    <p class="mt-5 max-w-xl text-base leading-8 text-slate-400">Giảng viên có thể tra cứu điểm số, sinh
                        viên, kỳ thi, mã đề và các bài có cảnh báo bằng câu hỏi ngôn ngữ tự nhiên.</p>
                    <div class="mt-8 space-y-3">
                        @foreach (['Có bao nhiêu phiếu cần kiểm tra lại?', 'Thống kê các loại cảnh báo trong đợt chấm', 'Tìm kết quả của sinh viên theo mã sinh viên'] as $question)
                            <div
                                class="flex items-center gap-3 rounded-2xl border border-white/8 bg-white/[.035] px-4 py-3 text-sm text-slate-300">
                                <span
                                    class="material-symbols-outlined text-[18px] text-cyan">prompt_suggestion</span>{{ $question }}
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="reveal-item glass relative overflow-hidden rounded-[32px] p-4 sm:p-6">
                    <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-violet/15 blur-3xl"></div>
                    <div class="relative rounded-[26px] border border-white/8 bg-[#075985] p-5">
                        <div class="flex items-center justify-between border-b border-white/8 pb-4">
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid h-11 w-11 place-items-center rounded-2xl bg-violet/10 text-violet-300"><span
                                        class="material-symbols-outlined">smart_toy</span></span>
                                <div>
                                    <p class="text-sm font-extrabold text-white">Trợ lý OptiMark</p>
                                    <p class="text-[10px] text-slate-500">Kết nối Claude API</p>
                                </div>
                            </div>
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400 shadow-[0_0_14px_#34d399]"></span>
                        </div>
                        <div class="mt-5 space-y-4">
                            <div
                                class="ml-auto max-w-[85%] rounded-2xl rounded-tr-md bg-cyan/10 px-4 py-3 text-sm leading-6 text-cyan-50">
                                Hãy thống kê cảnh báo trong đợt thực nghiệm 60 phiếu.</div>
                            <div
                                class="max-w-[92%] rounded-2xl rounded-tl-md border border-white/8 bg-white/5 px-4 py-4 text-sm leading-7 text-slate-300">
                                Đợt thực nghiệm có <strong class="text-white">60 phiếu</strong>, trong đó <strong
                                    class="text-rose-300">25 phiếu cần kiểm tra</strong> và ghi nhận <strong
                                    class="text-cyan">31 cảnh báo</strong>: 10 bỏ trống, 15 tô nhiều đáp án, 2 mã đề
                                không khớp và 4 thiếu mã sinh viên.
                                <div class="mt-4 grid grid-cols-3 gap-2">
                                    <div class="rounded-xl bg-black/15 p-3 text-center">
                                        <p class="text-lg font-extrabold text-white">60</p>
                                        <p class="text-[9px] text-slate-500">Tổng phiếu</p>
                                    </div>
                                    <div class="rounded-xl bg-black/15 p-3 text-center">
                                        <p class="text-lg font-extrabold text-rose-300">25</p>
                                        <p class="text-[9px] text-slate-500">Phiếu kiểm tra</p>
                                    </div>
                                    <div class="rounded-xl bg-black/15 p-3 text-center">
                                        <p class="text-lg font-extrabold text-cyan">31</p>
                                        <p class="text-[9px] text-slate-500">Cảnh báo</p>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="flex items-center gap-3 rounded-2xl border border-white/8 bg-black/10 px-4 py-3">
                                <input
                                    class="w-full border-0 bg-transparent p-0 text-sm text-white placeholder:text-slate-600 focus:ring-0"
                                    placeholder="Nhập câu hỏi cho trợ lý..." disabled>
                                <button class="grid h-9 w-9 place-items-center rounded-xl bg-cyan text-ink"
                                    disabled><span class="material-symbols-outlined text-[19px]">send</span></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="authors" class="py-24 sm:py-28">
            <div class="site-shell">
                <div
                    class="reveal-item overflow-hidden rounded-[34px] border border-white/10 bg-gradient-to-br from-cyan/10 via-white/[.035] to-violet/10 p-6 shadow-card sm:p-10">
                    <div class="grid items-center gap-10 lg:grid-cols-[.7fr_1.3fr]">
                        <div
                            class="relative min-h-[300px] overflow-hidden rounded-[28px] border border-white/10 bg-[#075985] p-8">
                            <div class="architecture-grid absolute inset-0 opacity-30"></div>
                            <div class="relative flex h-full flex-col items-center justify-center text-center">
                                <span
                                    class="grid h-24 w-24 place-items-center rounded-[28px] border border-cyan/20 bg-cyan/10 text-cyan shadow-glow">
                                    <span class="material-symbols-outlined text-[52px]"
                                        style="font-variation-settings:'wght' 250">school</span>
                                </span>
                                <h3 class="mt-6 text-2xl font-extrabold text-white">Khoa Thông tin & Truyền thông</h3>
                                <p class="mt-2 text-sm text-slate-400">Trường Đại học Kiên Giang</p>
                                <span
                                    class="mt-5 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-[10px] font-bold uppercase tracking-[.2em] text-cyan">Khóa
                                    luận tốt nghiệp 2026</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-xs font-extrabold uppercase tracking-[.28em] text-cyan">Thông tin đề
                                tài</span>
                            <h2 class="mt-4 text-3xl font-extrabold tracking-[-.035em] text-white sm:text-4xl">Xây dựng
                                website hỗ trợ chấm điểm phiếu trả lời trắc nghiệm</h2>
                            <p class="mt-5 text-base leading-8 text-slate-400">Đề tài xây dựng website hỗ trợ chấm điểm
                                tự động từ ảnh phiếu chuẩn của Trường Đại học Kiên Giang, phục vụ ba vai trò quản trị
                                viên, giảng viên và sinh viên; kết hợp Laravel, FastAPI, OpenCV và YOLOv8n.</p>

                            <div class="mt-8 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-[.2em] text-cyan">Sinh viên
                                        thực hiện</p>
                                    <h3 class="mt-3 text-lg font-extrabold text-white">Tăng Nhật Phát</h3>
                                    <p class="mt-2 text-sm text-slate-500">MSSV: 22082006212 • Lớp: B022TT2</p>
                                </div>
                                <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-[.2em] text-violet-300">
                                        Giảng viên hướng dẫn</p>
                                    <h3 class="mt-3 text-lg font-extrabold text-white">ThS. Lê Quang Nhường</h3>
                                    <p class="mt-2 text-sm text-slate-500">Hướng dẫn chuyên môn và đánh giá đề tài</p>
                                </div>
                            </div>

                            <div class="mt-6 flex flex-wrap gap-2">
                                @foreach (['Laravel', 'Blade & Tailwind CSS', 'MySQL', 'FastAPI', 'OpenCV', 'YOLOv8n', 'Claude API', 'Kaggle'] as $tag)
                                    <span
                                        class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-[10px] font-bold text-slate-400">{{ $tag }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="pb-24 sm:pb-28">
            <div class="site-shell">
                <div
                    class="reveal-item relative overflow-hidden rounded-[36px] border border-cyan/20 bg-gradient-to-br from-[#0a80b8] via-[#075b87] to-[#064568] px-6 py-14 text-center shadow-glow sm:px-10 sm:py-20">
                    <div class="grid-bg absolute inset-0 opacity-30"></div>
                    <div class="orb left-[10%] top-0 h-52 w-52 bg-cyan/20"></div>
                    <div class="orb bottom-0 right-[10%] h-52 w-52 bg-violet/20"></div>
                    <div class="relative mx-auto max-w-3xl">
                        <span
                            class="inline-flex rounded-full border border-white/10 bg-white/5 px-4 py-2 text-[10px] font-extrabold uppercase tracking-[.25em] text-cyan">OptiMark
                            OMR</span>
                        <h2 class="mt-6 text-3xl font-extrabold tracking-[-.04em] text-white sm:text-5xl">Sẵn sàng
                            chuyển từ chấm thủ công sang quy trình số?</h2>
                        <p class="mx-auto mt-5 max-w-2xl text-base leading-8 text-slate-300">Đăng nhập để quản lý kỳ
                            thi, tải phiếu, xem cảnh báo và công bố kết quả trên cùng một nền tảng.</p>
                        <div class="mt-9 flex flex-wrap justify-center gap-4">
                            <a href="{{ route('login') }}"
                                class="btn-primary magnetic inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-sm font-extrabold text-white sm:text-base">
                                Bắt đầu ngay <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                            <a href="#architecture"
                                class="btn-secondary magnetic inline-flex items-center gap-2 rounded-2xl px-7 py-4 text-sm font-bold text-white sm:text-base">
                                Xem kiến trúc hệ thống
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-white/5 bg-[#043653] py-12">
        <div class="site-shell">
            <div class="grid gap-10 lg:grid-cols-[1.2fr_.8fr]">
                <div>
                    <a href="#hero" class="inline-flex items-center gap-3">
                        <span
                            class="grid h-11 w-11 place-items-center rounded-2xl border border-cyan/20 bg-cyan/10 text-cyan"><span
                                class="material-symbols-outlined">document_scanner</span></span>
                        <span><span class="block font-extrabold text-white">OptiMark OMR</span><span
                                class="block text-[10px] uppercase tracking-[.2em] text-slate-600">Khoa Thông tin &
                                Truyền thông</span></span>
                    </a>
                    <p class="mt-5 max-w-xl text-sm leading-7 text-slate-500">Website hỗ trợ quản lý kỳ thi, nhận dạng
                        phiếu trả lời bằng xử lý ảnh và YOLOv8n, rà soát cảnh báo, lưu trữ và công bố kết quả.</p>
                </div>
                <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:justify-self-end">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-white">Khám phá</p>
                        <div class="mt-4 space-y-3 text-sm text-slate-500"><a class="block hover:text-cyan"
                                href="#features">Tính năng</a><a class="block hover:text-cyan"
                                href="#architecture">Kiến trúc</a><a class="block hover:text-cyan"
                                href="#process">Quy trình</a></div>
                    </div>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-white">Hệ thống</p>
                        <div class="mt-4 space-y-3 text-sm text-slate-500"><a class="block hover:text-cyan"
                                href="{{ route('login') }}">Đăng nhập</a><a class="block hover:text-cyan"
                                href="#authors">Tác giả</a><a class="block hover:text-cyan" href="#metrics">Kết
                                quả</a></div>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-white">Công nghệ</p>
                        <div class="mt-4 space-y-3 text-sm text-slate-500"><span class="block">Laravel</span><span
                                class="block">FastAPI</span><span class="block">YOLOv8n</span></div>
                    </div>
                </div>
            </div>
            <div
                class="mt-10 flex flex-col gap-3 border-t border-white/5 pt-6 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                <p>© 2026 OptiMark OMR. Phát triển phục vụ khóa luận tốt nghiệp.</p>
                <p>Tăng Nhật Phát • ThS. Lê Quang Nhường</p>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Mobile navigation
            const toggle = document.getElementById('menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            toggle?.addEventListener('click', () => {
                const open = mobileMenu.classList.toggle('open');
                toggle.setAttribute('aria-expanded', String(open));
                toggle.querySelector('.material-symbols-outlined').textContent = open ? 'close' : 'menu';
            });
            mobileMenu?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
                mobileMenu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.querySelector('.material-symbols-outlined').textContent = 'menu';
            }));

            // Header depth on scroll
            const header = document.getElementById('site-header');
            const updateHeader = () => {
                const scrolled = window.scrollY > 20;
                header.style.backgroundColor = scrolled ? 'rgba(5,73,110,.94)' : 'rgba(5,73,110,.70)';
                header.style.boxShadow = scrolled ? '0 18px 50px rgba(3,51,78,.40)' : 'none';
            };
            updateHeader();
            window.addEventListener('scroll', updateHeader, {
                passive: true
            });

            // Cursor glow
            document.addEventListener('pointermove', (event) => {
                document.documentElement.style.setProperty('--mx', `${event.clientX}px`);
                document.documentElement.style.setProperty('--my', `${event.clientY}px`);
            }, {
                passive: true
            });

            // GSAP reveal and counters
            if (window.gsap && window.ScrollTrigger && !reducedMotion) {
                gsap.registerPlugin(ScrollTrigger);

                gsap.from('.hero-copy > *', {
                    y: 32,
                    opacity: 0,
                    duration: .9,
                    stagger: .12,
                    ease: 'power3.out',
                    delay: .15
                });

                gsap.from('#hero-panel', {
                    y: 40,
                    opacity: 0,
                    scale: .94,
                    duration: 1.15,
                    ease: 'power3.out',
                    delay: .35
                });

                gsap.utils.toArray('.reveal-item').forEach((element) => {
                    gsap.to(element, {
                        opacity: 1,
                        y: 0,
                        duration: .85,
                        ease: 'power3.out',
                        scrollTrigger: {
                            trigger: element,
                            start: 'top 86%',
                            once: true
                        }
                    });
                });

                const formatCounter = (number, decimals = 0) => new Intl.NumberFormat('vi-VN', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                }).format(number);

                gsap.utils.toArray('.counter').forEach((counter) => {
                    const target = Number(counter.dataset.target || 0);
                    const decimals = Number(counter.dataset.decimals || 0);
                    const value = {
                        current: 0
                    };
                    gsap.to(value, {
                        current: target,
                        duration: 1.6,
                        ease: 'power2.out',
                        scrollTrigger: {
                            trigger: counter,
                            start: 'top 90%',
                            once: true
                        },
                        onUpdate: () => counter.textContent = formatCounter(value.current, decimals)
                    });
                });
            } else {
                document.querySelectorAll('.reveal-item').forEach(el => {
                    el.style.opacity = '1';
                    el.style.transform = 'none';
                });
                document.querySelectorAll('.counter').forEach(counter => {
                    counter.textContent = new Intl.NumberFormat('vi-VN', {
                        minimumFractionDigits: Number(counter.dataset.decimals || 0),
                        maximumFractionDigits: Number(counter.dataset.decimals || 0)
                    }).format(Number(counter.dataset.target || 0));
                });
            }

            // 3D tilt cards
            if (!reducedMotion && window.matchMedia('(pointer:fine)').matches) {
                document.querySelectorAll('.tilt-card').forEach(card => {
                    card.addEventListener('pointermove', (event) => {
                        const rect = card.getBoundingClientRect();
                        const x = (event.clientX - rect.left) / rect.width - .5;
                        const y = (event.clientY - rect.top) / rect.height - .5;
                        card.style.transform =
                            `perspective(1000px) rotateX(${y * -7}deg) rotateY(${x * 9}deg) translateY(-3px)`;
                    });
                    card.addEventListener('pointerleave', () => card.style.transform = '');
                });

                // Magnetic buttons
                document.querySelectorAll('.magnetic').forEach(button => {
                    button.addEventListener('pointermove', (event) => {
                        const rect = button.getBoundingClientRect();
                        const x = event.clientX - rect.left - rect.width / 2;
                        const y = event.clientY - rect.top - rect.height / 2;
                        button.style.transform =
                            `translate(${x * .08}px, ${y * .08}px) translateY(-3px)`;
                    });
                    button.addEventListener('pointerleave', () => button.style.transform = '');
                });

                // Hero panel parallax
                const heroStage = document.getElementById('hero-stage');
                const heroPanel = document.getElementById('hero-panel');
                heroStage?.addEventListener('pointermove', (event) => {
                    const rect = heroStage.getBoundingClientRect();
                    const x = (event.clientX - rect.left) / rect.width - .5;
                    const y = (event.clientY - rect.top) / rect.height - .5;
                    heroPanel.style.transform =
                        `translateY(-50%) rotateX(${4 - y * 7}deg) rotateY(${-8 + x * 10}deg)`;
                });
                heroStage?.addEventListener('pointerleave', () => {
                    heroPanel.style.transform = 'translateY(-50%) rotateX(5deg) rotateY(-8deg)';
                });
            }

            // Active nav item
            const sections = [...document.querySelectorAll('main section[id]')];
            const navLinks = [...document.querySelectorAll('.nav-link')];
            const sectionObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    navLinks.forEach(link => link.classList.toggle('active', link.getAttribute(
                        'href') === `#${entry.target.id}`));
                });
            }, {
                rootMargin: '-35% 0px -55% 0px'
            });
            sections.forEach(section => sectionObserver.observe(section));

            // Three.js hero: lightweight AI network + floating OMR plane
            if (window.THREE && !reducedMotion) {
                const canvas = document.getElementById('hero-canvas');
                const stage = document.getElementById('hero-stage');
                const renderer = new THREE.WebGLRenderer({
                    canvas,
                    alpha: true,
                    antialias: true
                });
                renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.6));

                const scene = new THREE.Scene();
                const camera = new THREE.PerspectiveCamera(42, 1, .1, 100);
                camera.position.set(0, 0, 8);

                const group = new THREE.Group();
                scene.add(group);

                const pointGeometry = new THREE.BufferGeometry();
                const count = 95;
                const positions = new Float32Array(count * 3);
                for (let i = 0; i < count; i++) {
                    positions[i * 3] = (Math.random() - .5) * 8;
                    positions[i * 3 + 1] = (Math.random() - .5) * 7;
                    positions[i * 3 + 2] = (Math.random() - .5) * 3;
                }
                pointGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                const points = new THREE.Points(pointGeometry, new THREE.PointsMaterial({
                    color: 0x91e4ff,
                    size: .045,
                    transparent: true,
                    opacity: .75
                }));
                group.add(points);

                const linePositions = [];
                for (let i = 0; i < count; i++) {
                    for (let j = i + 1; j < count; j++) {
                        const ax = positions[i * 3],
                            ay = positions[i * 3 + 1],
                            az = positions[i * 3 + 2];
                        const bx = positions[j * 3],
                            by = positions[j * 3 + 1],
                            bz = positions[j * 3 + 2];
                        const distance = Math.hypot(ax - bx, ay - by, az - bz);
                        if (distance < .72) linePositions.push(ax, ay, az, bx, by, bz);
                    }
                }
                const linesGeometry = new THREE.BufferGeometry();
                linesGeometry.setAttribute('position', new THREE.Float32BufferAttribute(linePositions, 3));
                const lines = new THREE.LineSegments(linesGeometry, new THREE.LineBasicMaterial({
                    color: 0x0298e0,
                    transparent: true,
                    opacity: .12
                }));
                group.add(lines);

                const ringMaterial = new THREE.MeshBasicMaterial({
                    color: 0x1fc3f3,
                    wireframe: true,
                    transparent: true,
                    opacity: .18
                });
                const ring1 = new THREE.Mesh(new THREE.TorusGeometry(2.4, .018, 8, 120), ringMaterial);
                ring1.rotation.x = Math.PI * .35;
                group.add(ring1);
                const ring2 = new THREE.Mesh(new THREE.TorusGeometry(3.2, .014, 8, 120), new THREE
                    .MeshBasicMaterial({
                        color: 0x675cff,
                        wireframe: true,
                        transparent: true,
                        opacity: .10
                    }));
                ring2.rotation.y = Math.PI * .4;
                group.add(ring2);

                const resize = () => {
                    const width = stage.clientWidth;
                    const height = stage.clientHeight;
                    renderer.setSize(width, height, false);
                    camera.aspect = width / height;
                    camera.updateProjectionMatrix();
                };
                resize();
                new ResizeObserver(resize).observe(stage);

                let mx = 0,
                    my = 0;
                stage.addEventListener('pointermove', (event) => {
                    const rect = stage.getBoundingClientRect();
                    mx = ((event.clientX - rect.left) / rect.width - .5) * .35;
                    my = ((event.clientY - rect.top) / rect.height - .5) * .25;
                }, {
                    passive: true
                });

                const clock = new THREE.Clock();
                const render = () => {
                    const t = clock.getElapsedTime();
                    group.rotation.y += (mx - group.rotation.y) * .025;
                    group.rotation.x += (-my - group.rotation.x) * .025;
                    points.rotation.z = t * .025;
                    lines.rotation.z = t * .018;
                    ring1.rotation.z = t * .08;
                    ring2.rotation.x = t * .045;
                    renderer.render(scene, camera);
                    requestAnimationFrame(render);
                };
                render();
            }
        });
    </script>
</body>

</html>
