<!DOCTYPE html>
<html class="scroll-smooth" lang="vi">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>OptiMark OMR - Giải pháp chấm thi OMR tích hợp YOLOv8</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "background": "#f7f9ff",
                        "primary-fixed-dim": "#7dd3fc",
                        "error-container": "#ffdad6",
                        "on-error-container": "#93000a",
                        "inverse-on-surface": "#eef1f7",
                        "surface-container-high": "#e5e8ee",
                        "surface-dim": "#d7dae0",
                        "surface-container-highest": "#dfe3e8",
                        "surface-bright": "#f7f9ff",
                        "secondary-container": "#d0e1fb",
                        "on-secondary-container": "#54647a",
                        "secondary": "#505f76",
                        "primary-fixed": "#cce5ff",
                        "surface-container-lowest": "#ffffff",
                        "secondary-fixed-dim": "#b7c8e1",
                        "surface-container": "#ebeef4",
                        "surface-tint": "#0369a1",
                        "on-secondary-fixed-variant": "#38485d",
                        "tertiary": "#006947",
                        "outline": "#707881",
                        "tertiary-container": "#00855b",
                        "secondary-fixed": "#d3e4fe",
                        "surface": "#f7f9ff",
                        "outline-variant": "#bfc7d2",
                        "on-secondary-fixed": "#0b1c30",
                        "on-primary-fixed": "#001d31",
                        "surface-variant": "#dfe3e8",
                        "on-error": "#ffffff",
                        "tertiary-fixed-dim": "#4edea3",
                        "on-background": "#181c20",
                        "on-secondary": "#ffffff",
                        "on-tertiary-fixed-variant": "#005236",
                        "on-surface-variant": "#3f4850",
                        "inverse-primary": "#7dd3fc",
                        "on-primary": "#ffffff",
                        "on-surface": "#181c20",
                        "error": "#ba1a1a",
                        "on-primary-container": "#fdfcff",
                        "inverse-surface": "#2d3135",
                        "surface-container-low": "#f1f4fa",
                        "on-tertiary": "#ffffff",
                        "primary-container": "#0ea5e9",
                        "on-primary-fixed-variant": "#004b73",
                        "on-tertiary-container": "#f5fff6",
                        "tertiary-fixed": "#6ffbbe",
                        "on-tertiary-fixed": "#002113",
                        "primary": "#0284c7"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "bento-gap": "16px",
                        "margin-mobile": "16px",
                        "margin-tablet": "24px",
                        "container-max": "1440px",
                        "margin-desktop": "40px",
                        "unit": "4px",
                        "gutter": "24px"
                    },
                    "fontFamily": {
                        "body-lg": [
                            "Plus Jakarta Sans"
                        ],
                        "display-lg": [
                            "Plus Jakarta Sans"
                        ],
                        "body-md": [
                            "Plus Jakarta Sans"
                        ],
                        "headline-md": [
                            "Plus Jakarta Sans"
                        ],
                        "code-sm": [
                            "Plus Jakarta Sans"
                        ],
                        "body-sm": [
                            "Plus Jakarta Sans"
                        ],
                        "headline-sm": [
                            "Plus Jakarta Sans"
                        ],
                        "display-lg-mobile": [
                            "Plus Jakarta Sans"
                        ],
                        "label-md": [
                            "Plus Jakarta Sans"
                        ]
                    },
                    "fontSize": {
                        "body-lg": [
                            "18px",
                            {
                                "lineHeight": "1.6",
                                "fontWeight": "400"
                            }
                        ],
                        "display-lg": [
                            "48px",
                            {
                                "lineHeight": "1.2",
                                "letterSpacing": "-0.02em",
                                "fontWeight": "800"
                            }
                        ],
                        "body-md": [
                            "16px",
                            {
                                "lineHeight": "1.6",
                                "fontWeight": "400"
                            }
                        ],
                        "headline-md": [
                            "24px",
                            {
                                "lineHeight": "1.3",
                                "fontWeight": "700"
                            }
                        ],
                        "code-sm": [
                            "13px",
                            {
                                "lineHeight": "1.4",
                                "fontWeight": "500"
                            }
                        ],
                        "body-sm": [
                            "14px",
                            {
                                "lineHeight": "1.5",
                                "fontWeight": "400"
                            }
                        ],
                        "headline-sm": [
                            "20px",
                            {
                                "lineHeight": "1.4",
                                "fontWeight": "600"
                            }
                        ],
                        "display-lg-mobile": [
                            "32px",
                            {
                                "lineHeight": "1.2",
                                "fontWeight": "800"
                            }
                        ],
                        "label-md": [
                            "12px",
                            {
                                "lineHeight": "1",
                                "letterSpacing": "0.05em",
                                "fontWeight": "600"
                            }
                        ]
                    }
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .glass-panel {
                @apply bg-white/70 backdrop-blur-xl border border-white/40;
                box-shadow: 0 8px 30px rgba(2, 132, 199, 0.08);
            }

            .glass-card {
                @apply bg-white/60 backdrop-blur-lg border border-white/50 rounded-2xl;
                box-shadow: 0 4px 24px rgba(2, 132, 199, 0.06);
                transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            }

            .glass-card:hover {
                box-shadow: 0 18px 40px rgba(2, 132, 199, 0.14);
                border-color: rgba(125, 211, 252, 0.6);
            }

            /* Nút gradient sky chủ đạo */
            .btn-sky {
                background-image: linear-gradient(135deg, #0ea5e9 0%, #0284c7 50%, #0369a1 100%);
                background-size: 200% 200%;
                box-shadow: 0 10px 24px rgba(2, 132, 199, 0.30);
                transition: transform 0.25s ease, box-shadow 0.25s ease, background-position 0.6s ease;
            }

            .btn-sky:hover {
                background-position: 100% 100%;
                box-shadow: 0 16px 34px rgba(2, 132, 199, 0.42);
                transform: translateY(-2px);
            }

            /* Chữ gradient động */
            .text-gradient-sky {
                background-image: linear-gradient(120deg, #0ea5e9, #0284c7, #38bdf8, #0284c7);
                background-size: 300% 100%;
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                animation: gradientShift 6s ease-in-out infinite;
            }

            @keyframes gradientShift {

                0%,
                100% {
                    background-position: 0% 50%;
                }

                50% {
                    background-position: 100% 50%;
                }
            }

            /* Trôi nổi nhẹ cho thẻ hero */
            .animate-float {
                animation: float 6s ease-in-out infinite;
            }

            @keyframes float {

                0%,
                100% {
                    transform: translateY(0);
                }

                50% {
                    transform: translateY(-12px);
                }
            }

            .reveal {
                opacity: 0;
                transform: translateY(30px);
                transition: opacity 0.8s ease-out, transform 0.8s ease-out;
            }

            .reveal.active {
                opacity: 1;
                transform: translateY(0);
            }

            .scanner-line {
                background: linear-gradient(to bottom, transparent, rgba(14, 165, 233, 0.55), transparent);
                animation: scan 2.5s infinite linear;
                box-shadow: 0 0 14px rgba(14, 165, 233, 0.5);
            }

            @keyframes scan {
                0% {
                    top: -10%;
                    opacity: 0;
                }

                10% {
                    opacity: 1;
                }

                90% {
                    opacity: 1;
                }

                100% {
                    top: 110%;
                    opacity: 0;
                }
            }
        }
    </style>
</head>

<body
    class="bg-background text-on-surface font-body-md antialiased overflow-x-hidden selection:bg-primary-container selection:text-on-primary-container">
    <header
        class="fixed top-0 w-full z-50 bg-white/70 backdrop-blur-xl border-b border-white/40 shadow-sm transition-all duration-300">
        <div
            class="flex justify-between items-center h-16 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">
            <a class="flex items-center gap-2 group scale-95 hover:scale-100 transition-transform duration-200 ease-in-out"
                href="#">
                <span
                    class="material-symbols-outlined text-primary text-[28px] group-hover:rotate-12 transition-transform"
                    style="font-variation-settings: 'FILL' 1;">document_scanner</span>
                <span class="font-display-lg text-headline-sm font-extrabold tracking-tight text-primary">OptiMark
                    OMR</span>
            </a>
            <nav class="hidden md:flex items-center gap-8">
                <a class="text-primary font-bold border-b-2 border-primary pb-1 font-body-md text-body-md"
                    href="#hero">Trang chủ</a>
                <a class="text-secondary hover:text-primary transition-colors font-body-md text-body-md hover:bg-primary-container/10 px-3 py-1.5 rounded-md duration-300"
                    href="#features">Tính năng</a>
                <a class="text-secondary hover:text-primary transition-colors font-body-md text-body-md hover:bg-primary-container/10 px-3 py-1.5 rounded-md duration-300"
                    href="#architecture">Công nghệ</a>
                <a class="text-secondary hover:text-primary transition-colors font-body-md text-body-md hover:bg-primary-container/10 px-3 py-1.5 rounded-md duration-300"
                    href="#process">Quy trình</a>
                <a class="text-secondary hover:text-primary transition-colors font-body-md text-body-md hover:bg-primary-container/10 px-3 py-1.5 rounded-md duration-300"
                    href="#authors">Tác giả</a>
            </nav>
            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="btn-sky text-on-primary font-body-sm text-body-sm font-semibold px-5 py-2.5 rounded-lg flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">space_dashboard</span>
                        Vào hệ thống
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="font-body-sm text-body-sm font-semibold text-primary border-2 border-primary/60 px-5 py-2 rounded-lg flex items-center gap-2 hover:bg-primary hover:text-on-primary hover:border-primary hover:shadow-[0_8px_20px_rgba(2,132,199,0.25)] transition-all duration-300">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        Đăng nhập
                    </a>
                @endauth
            </div>
        </div>
    </header>
    <main class="pt-[64px] pb-20">
        <section
            class="relative min-h-[921px] flex items-center pt-12 pb-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto overflow-hidden"
            id="hero">
            <div class="absolute inset-0 z-0 opacity-40">
                <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-primary-container blur-[120px] rounded-full mix-blend-multiply animate-pulse"
                    style="animation-duration: 8s;"></div>
                <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-secondary-container blur-[100px] rounded-full mix-blend-multiply animate-pulse"
                    style="animation-duration: 10s;"></div>
            </div>
            <div class="absolute inset-0 z-0 opacity-20 pointer-events-none"
                style="background-image: radial-gradient(#7dd3fc 1px, transparent 1px); background-size: 32px 32px;">
            </div>
            <div class="absolute inset-0 w-full h-full z-0 opacity-30" style="display:block;">
                <canvas id="shader-canvas-ANIMATION_2" style="display:block;width:100%;height:100%"></canvas>
                <script>
                    (function() {
                        const canvas = document.getElementById('shader-canvas-ANIMATION_2');

                        function syncSize() {
                            const w = canvas.clientWidth || 1280;
                            const h = canvas.clientHeight || 720;
                            if (canvas.width !== w || canvas.height !== h) {
                                canvas.width = w;
                                canvas.height = h;
                            }
                        }
                        if (typeof ResizeObserver !== 'undefined') {
                            new ResizeObserver(syncSize).observe(canvas);
                        }
                        syncSize();

                        const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
                        if (!gl) return;
                        const vs = `attribute vec2 a_position;
varying vec2 v_texCoord;
void main() {
  v_texCoord = a_position * 0.5 + 0.5;
  gl_Position = vec4(a_position, 0.0, 1.0);
}`;
                        const fs = `precision highp float;
uniform float u_time;
uniform vec2 u_resolution;

void main() {
    vec2 uv = gl_FragCoord.xy / u_resolution.xy;
    float scanline = sin(uv.y * 100.0 + u_time * 5.0) * 0.02;
    float glow = 0.05 / length(vec2(uv.x, uv.y - fract(u_time * 0.2)));
    
    vec3 color = vec3(0.0078, 0.5176, 0.7804);
    color *= (0.8 + scanline);
    color += vec3(0.1, 0.3, 0.5) * glow;
    
    gl_FragColor = vec4(color, 0.05);
}`;

                        function cs(type, src) {
                            const s = gl.createShader(type);
                            gl.shaderSource(s, src);
                            gl.compileShader(s);
                            return s;
                        }
                        const prog = gl.createProgram();
                        gl.attachShader(prog, cs(gl.VERTEX_SHADER, vs));
                        gl.attachShader(prog, cs(gl.FRAGMENT_SHADER, fs));
                        gl.linkProgram(prog);
                        gl.useProgram(prog);
                        const buf = gl.createBuffer();
                        gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
                        const pos = gl.getAttribLocation(prog, 'a_position');
                        gl.enableVertexAttribArray(pos);
                        gl.vertexAttribPointer(pos, 2, gl.FLOAT, false, 0, 0);
                        const uTime = gl.getUniformLocation(prog, 'u_time');
                        const uRes = gl.getUniformLocation(prog, 'u_resolution');
                        const uMouse = gl.getUniformLocation(prog, 'u_mouse');

                        let mouse = {
                            x: canvas.width / 2,
                            y: canvas.height / 2
                        };
                        window.addEventListener('mousemove', (event) => {
                            const rect = canvas.getBoundingClientRect();
                            if (rect.width && rect.height) {
                                const nx = (event.clientX - rect.left) / rect.width;
                                const ny = 1.0 - (event.clientY - rect.top) / rect.height;
                                mouse.x = nx * canvas.width;
                                mouse.y = ny * canvas.height;
                            }
                        });

                        function render(t) {
                            if (typeof ResizeObserver === 'undefined') syncSize();
                            gl.viewport(0, 0, canvas.width, canvas.height);
                            if (uTime) gl.uniform1f(uTime, t * 0.001);
                            if (uRes) gl.uniform2f(uRes, canvas.width, canvas.height);
                            if (uMouse) gl.uniform2f(uMouse, mouse.x, mouse.y);
                            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
                            requestAnimationFrame(render);
                        }
                        render(0);
                    })();
                </script>
            </div>
            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-gutter items-center">
                <div class="lg:col-span-6 flex flex-col gap-6 reveal">
                    <div
                        class="inline-flex items-center gap-2 bg-surface-container-highest/50 backdrop-blur-sm border border-outline-variant/30 px-4 py-1.5 rounded-full w-max">
                        <span class="material-symbols-outlined text-primary text-sm">memory</span>
                        <span class="font-label-md text-label-md text-primary uppercase tracking-wider">AI Server
                            FastAPI &amp; Trợ lý ảo Claude</span>
                    </div>
                    <h1
                        class="font-display-lg-mobile md:font-display-lg text-display-lg-mobile md:text-display-lg text-on-surface">
                        Giải pháp chấm thi OMR <br /><span class="text-gradient-sky">tích hợp
                            YOLOv8</span>
                    </h1>
                    <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl">
                        Hệ thống chấm thi trắc nghiệm hiện đại ứng dụng thị giác máy tính. Sử dụng sức mạnh của OpenCV
                        cho tiền xử lý và mạng nơ-ron YOLOv8 để nhận diện bài làm với độ chính xác học thuật, vượt qua
                        giới hạn của OMR truyền thống.
                    </p>
                    <div class="flex flex-wrap gap-4 pt-4">
                        <a href="{{ route('login') }}"
                            class="btn-sky text-on-primary font-headline-sm text-headline-sm px-8 py-3.5 rounded-xl flex items-center gap-2">
                            Bắt đầu ngay
                            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                        </a>
                        <a href="#process"
                            class="glass-card font-headline-sm text-headline-sm text-secondary px-8 py-3.5 hover:text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px]">play_circle</span>
                            Xem quy trình
                        </a>
                    </div>
                    <div class="grid grid-cols-3 gap-4 pt-8 border-t border-outline-variant/30 mt-4">
                        <div>
                            <div class="font-headline-md text-headline-md text-primary">YOLOv8</div>
                            <div class="font-body-sm text-body-sm text-secondary">Nhận diện điểm ảnh</div>
                        </div>
                        <div>
                            <div class="font-headline-md text-headline-md text-primary">SIFT</div>
                            <div class="font-body-sm text-body-sm text-secondary">Căn chỉnh góc quay</div>
                        </div>
                        <div>
                            <div class="font-headline-md text-headline-md text-primary">AI Bot</div>
                            <div class="font-body-sm text-body-sm text-secondary">Phân tích kết quả</div>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-6 relative mt-12 lg:mt-0 reveal" style="transition-delay: 200ms;">
                    <div class="glass-panel rounded-2xl p-6 relative overflow-hidden group animate-float">
                        <div class="absolute left-0 w-full h-1 scanner-line z-20 pointer-events-none"></div>
                        <div class="flex justify-between items-start mb-6 border-b border-outline-variant/30 pb-4">
                            <div>
                                <h3 class="font-headline-sm text-headline-sm text-on-surface">Bài thi: Hệ điều hành
                                    Linux</h3>
                                <p class="font-body-sm text-body-sm text-secondary">Mã đề: 101 • Lớp B022TT2</p>
                            </div>
                            <div
                                class="bg-tertiary-container/10 text-tertiary font-headline-md text-headline-md px-4 py-2 rounded-lg border border-tertiary/20 flex flex-col items-center">
                                <span>8.5</span>
                                <span
                                    class="font-label-md text-label-md uppercase tracking-wider text-tertiary/80">Điểm</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-5 gap-3 mb-6 relative">
                            <svg class="absolute inset-0 w-full h-full pointer-events-none opacity-30"
                                style="z-index: 1;">
                                <path d="M40 20 Q 80 50 120 20 T 200 60" fill="none" stroke="#7dd3fc"
                                    stroke-dasharray="4 4" stroke-width="1.5"></path>
                                <path d="M40 80 Q 100 80 160 120 T 280 80" fill="none" stroke="#7dd3fc"
                                    stroke-width="1"></path>
                            </svg>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10 shadow-sm">
                                <span
                                    class="w-6 h-6 rounded-full bg-tertiary text-on-tertiary flex items-center justify-center font-code-sm text-code-sm">A</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span
                                    class="w-6 h-6 rounded-full border-2 border-outline-variant flex items-center justify-center font-code-sm text-code-sm text-outline-variant">B</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span
                                    class="w-6 h-6 rounded-full border-2 border-outline-variant flex items-center justify-center font-code-sm text-code-sm text-outline-variant">C</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span
                                    class="w-6 h-6 rounded-full border-2 border-outline-variant flex items-center justify-center font-code-sm text-code-sm text-outline-variant">D</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span class="font-body-sm text-body-sm text-secondary">Câu 1</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-error-container relative z-10 shadow-sm">
                                <span
                                    class="w-6 h-6 rounded-full bg-error text-on-error flex items-center justify-center font-code-sm text-code-sm">A</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span
                                    class="w-6 h-6 rounded-full border-2 border-outline-variant flex items-center justify-center font-code-sm text-code-sm text-outline-variant">B</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10 shadow-sm">
                                <span
                                    class="w-6 h-6 rounded-full bg-error text-on-error flex items-center justify-center font-code-sm text-code-sm">C</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span
                                    class="w-6 h-6 rounded-full border-2 border-outline-variant flex items-center justify-center font-code-sm text-code-sm text-outline-variant">D</span>
                            </div>
                            <div
                                class="flex items-center justify-center p-2 rounded-lg bg-surface-container-lowest border border-outline-variant relative z-10">
                                <span class="font-body-sm text-body-sm text-secondary">Câu 14</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <div
                                class="flex items-center gap-2 bg-tertiary-container/10 border border-tertiary-container/30 px-3 py-2 rounded-md">
                                <span class="material-symbols-outlined text-tertiary text-sm">check_circle</span>
                                <span class="font-body-sm text-body-sm text-tertiary-fixed-dim">Đã nhận diện: Lệch góc
                                    15 độ (SIFT) - Đã tự động căn chỉnh.</span>
                            </div>
                            <div
                                class="flex items-center gap-2 bg-error-container/40 border border-error/20 px-3 py-2 rounded-md">
                                <span class="material-symbols-outlined text-error text-sm">warning</span>
                                <span class="font-body-sm text-body-sm text-on-error-container">Cảnh báo lỗi: Tô đúp
                                    câu 14 (Trạng thái DOUBLE).</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="py-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto bg-surface"
            id="features">
            <div class="text-center mb-16 reveal">
                <h2
                    class="font-display-lg-mobile md:font-display-lg text-display-lg-mobile md:text-display-lg text-on-surface mb-4">
                    Kiến trúc lõi vượt trội</h2>
                <p class="font-body-lg text-body-lg text-secondary max-w-2xl mx-auto">Thiết kế theo dạng module rời
                    rạc, đảm bảo hiệu năng cao và dễ dàng mở rộng trong môi trường học thuật.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-bento-gap">
                <div class="glass-card p-6 reveal hover:-translate-y-1 transition-transform duration-300">
                    <div class="w-12 h-12 rounded-xl bg-primary-container/20 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-primary"
                            style="font-variation-settings: 'FILL' 1;">crop_free</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">Tiền xử lý ảnh (OpenCV)</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">Phát hiện 4 góc giấy thi, cắt và xoay
                        ảnh tự động bằng thuật toán SIFT, tối ưu hóa đầu vào cho mô hình AI.</p>
                </div>
                <div class="glass-card p-6 reveal hover:-translate-y-1 transition-transform duration-300"
                    style="transition-delay: 100ms;">
                    <div class="w-12 h-12 rounded-xl bg-tertiary-container/20 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-tertiary"
                            style="font-variation-settings: 'FILL' 1;">hub</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">Mạng nơ-ron YOLOv8</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">Huấn luyện chuyên biệt để nhận diện
                        bong bóng trắc nghiệm với độ trễ tính bằng mili-giây trên CPU thông thường.</p>
                </div>
                <div class="glass-card p-6 reveal hover:-translate-y-1 transition-transform duration-300"
                    style="transition-delay: 200ms;">
                    <div class="w-12 h-12 rounded-xl bg-secondary-container/30 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-secondary"
                            style="font-variation-settings: 'FILL' 1;">grading</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">Phân loại 4 trạng thái</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">Phân biệt chính xác: Trống (EMPTY), Tô
                        một đáp án (SINGLE), Tô nhiều đáp án (DOUBLE), và Xóa hỏng (ERROR).</p>
                </div>
                <div class="glass-card p-6 md:col-span-2 lg:col-span-2 bg-gradient-to-br from-white/60 to-primary-container/10 reveal flex flex-col md:flex-row gap-6 items-center"
                    style="transition-delay: 300ms;">
                    <div class="flex-1">
                        <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center mb-4">
                            <span class="material-symbols-outlined text-primary"
                                style="font-variation-settings: 'FILL' 1;">smart_toy</span>
                        </div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">Trợ lý AI (Claude API)</h3>
                        <p class="font-body-md text-body-md text-on-surface-variant mb-4">Tích hợp Chatbot thông minh
                            hỗ trợ giảng viên truy vấn thống kê điểm số, tìm kiếm sinh viên và đưa ra nhận xét phổ điểm
                            bằng ngôn ngữ tự nhiên.</p>
                        <button
                            class="text-primary font-body-sm text-body-sm font-semibold hover:underline underline-offset-4 flex items-center gap-1">Tìm
                            hiểu thêm <span class="material-symbols-outlined text-[16px]">arrow_forward</span></button>
                    </div>
                    <div
                        class="w-full md:w-1/3 h-32 rounded-xl bg-surface-container-lowest border border-outline-variant/30 flex items-center justify-center relative overflow-hidden">
                        <div
                            class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjIiIGZpbGw9IiNlNWU4ZWUiLz48L3N2Zz4=')] bg-repeat opacity-50">
                        </div>
                        <span class="material-symbols-outlined text-4xl text-primary animate-pulse">forum</span>
                    </div>
                </div>
                <div class="glass-card p-6 reveal hover:-translate-y-1 transition-transform duration-300"
                    style="transition-delay: 400ms;">
                    <div class="w-12 h-12 rounded-xl bg-surface-variant flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-on-surface-variant"
                            style="font-variation-settings: 'FILL' 1;">admin_panel_settings</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">Quản trị phân quyền</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">Hệ thống phân quyền chặt chẽ giữa Quản
                        trị viên (Admin) và Giảng viên, đảm bảo tính bảo mật dữ liệu thi cử.</p>
                </div>
            </div>
        </section>
        <section
            class="py-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto border-t border-outline-variant/20"
            id="architecture">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                <div class="reveal">
                    <h2
                        class="font-display-lg-mobile md:font-display-lg text-display-lg-mobile md:text-display-lg text-on-surface mb-6">
                        Kiến trúc Microservices</h2>
                    <p class="font-body-lg text-body-lg text-secondary mb-8">
                        Tách biệt hoàn toàn luồng xử lý Web và AI để đảm bảo tính ổn định và khả năng mở rộng.
                    </p>
                    <div
                        class="space-y-6 relative before:absolute before:inset-y-0 before:left-3 before:w-px before:bg-outline-variant/50">
                        <div class="relative pl-10">
                            <div
                                class="absolute left-1.5 top-1.5 w-3 h-3 rounded-full bg-primary ring-4 ring-primary-container/20">
                            </div>
                            <h4 class="font-headline-sm text-headline-sm text-primary mb-1">Laravel Web (Backend &amp;
                                UI)</h4>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Xử lý xác thực, quản lý cơ sở
                                dữ liệu MySQL, tạo kỳ thi, chấm điểm dựa trên kết quả trả về và hiển thị giao diện người
                                dùng.</p>
                        </div>
                        <div class="relative pl-10">
                            <div
                                class="absolute left-1.5 top-1.5 w-3 h-3 rounded-full bg-tertiary ring-4 ring-tertiary-container/20">
                            </div>
                            <h4 class="font-headline-sm text-headline-sm text-tertiary mb-1">FastAPI AI Server (Python)
                            </h4>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Engine nhận diện độc lập. Nhận
                                ảnh bài thi từ Laravel qua API, thực thi pipeline OpenCV &amp; YOLOv8, và trả về mảng
                                JSON kết quả nhận diện thô.</p>
                        </div>
                    </div>
                </div>
                <div class="h-[400px] rounded-2xl glass-panel relative overflow-hidden reveal"
                    style="transition-delay: 200ms;">
                    <div class="absolute inset-0 w-full h-full" style="display:block;">
                        <script src="https://ajax.googleapis.com/ajax/libs/threejs/r125/three.min.js"></script>
                        <div id="threejs-container-ANIMATION_3" style="width:100%;height:100%"></div>
                        <script>
                            (function() {
                                const container = document.getElementById('threejs-container-ANIMATION_3');
                                const devicePixelRatio = window.devicePixelRatio || 1;
                                const width = container.clientWidth || window.innerWidth;
                                const height = container.clientHeight || window.innerHeight;

                                const scene = new THREE.Scene();
                                const camera = new THREE.PerspectiveCamera(75, width / height, 0.1, 1000);
                                const renderer = new THREE.WebGLRenderer({
                                    alpha: true,
                                    antialias: true
                                });
                                renderer.setSize(width, height);
                                container.appendChild(renderer.domElement);

                                const geometry = new THREE.SphereGeometry(2, 32, 32);
                                const material = new THREE.MeshPhongMaterial({
                                    color: 0x0284c7,
                                    wireframe: true,
                                    transparent: true,
                                    opacity: 0.8
                                });
                                const core = new THREE.Mesh(geometry, material);
                                scene.add(core);

                                const light = new THREE.PointLight(0xffffff, 1, 100);
                                light.position.set(5, 5, 5);
                                scene.add(light);
                                scene.add(new THREE.AmbientLight(0x404040));

                                camera.position.z = 5;

                                function animate() {
                                    requestAnimationFrame(animate);
                                    core.rotation.y += 0.005;
                                    core.rotation.z += 0.002;
                                    const scale = 1 + Math.sin(Date.now() * 0.002) * 0.05;
                                    core.scale.set(scale, scale, scale);
                                    renderer.render(scene, camera);
                                }

                                window.addEventListener('resize', () => {
                                    const w = container.clientWidth;
                                    const h = container.clientHeight;
                                    renderer.setSize(w, h);
                                    camera.aspect = w / h;
                                    camera.updateProjectionMatrix();
                                });

                                animate();
                            })();
                        </script>
                    </div>
                    <div
                        class="absolute bottom-4 left-4 bg-surface-container-lowest/80 backdrop-blur-md px-3 py-1.5 rounded text-code-sm font-code-sm text-secondary border border-outline-variant/50">
                        Render: WebGL / API Data Flow
                    </div>
                </div>
            </div>
        </section>
        <section
            class="py-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto bg-surface-container-low rounded-3xl my-12"
            id="process">
            <div class="text-center mb-16 reveal">
                <h2
                    class="font-display-lg-mobile md:font-display-lg text-display-lg-mobile md:text-display-lg text-on-surface mb-4">
                    Quy trình tự động hóa</h2>
                <p class="font-body-lg text-body-lg text-secondary max-w-2xl mx-auto">Từ thiết lập kỳ thi đến công bố
                    kết quả chỉ với vài thao tác cơ bản.</p>
            </div>
            <div class="max-w-3xl mx-auto">
                <div
                    class="relative before:absolute before:inset-y-0 before:left-[27px] before:w-0.5 before:bg-gradient-to-b before:from-primary before:via-tertiary before:to-surface-variant">
                    <div class="relative pl-16 py-4 reveal group">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-primary flex items-center justify-center font-label-md text-label-md text-primary group-hover:bg-primary group-hover:text-white transition-colors z-10 shadow-sm">
                            1</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Tạo kỳ thi &amp; Gán đề</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Giảng viên tạo thông tin kỳ
                            thi, lớp học và tải lên danh sách sinh viên.</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 100ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-primary flex items-center justify-center font-label-md text-label-md text-primary group-hover:bg-primary group-hover:text-white transition-colors z-10 shadow-sm">
                            2</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Nhập đáp án chuẩn</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Thiết lập đáp án cho từng mã
                            đề thi qua giao diện lưới trực quan.</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 200ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-primary flex items-center justify-center font-label-md text-label-md text-primary group-hover:bg-primary group-hover:text-white transition-colors z-10 shadow-sm">
                            3</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Upload phiếu làm bài</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Chụp hoặc scan phiếu OMR của
                            sinh viên (hỗ trợ tải lên hàng loạt qua file ZIP hoặc ảnh lẻ).</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 300ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-tertiary flex items-center justify-center font-label-md text-label-md text-tertiary group-hover:bg-tertiary group-hover:text-white transition-colors z-10 shadow-sm">
                            4</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">AI Server nhận dạng</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">FastAPI nhận ảnh, tiền xử lý
                            góc chụp, và dùng YOLOv8 để trích xuất ma trận câu trả lời thô.</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 400ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-primary flex items-center justify-center font-label-md text-label-md text-primary group-hover:bg-primary group-hover:text-white transition-colors z-10 shadow-sm">
                            5</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Laravel tính điểm</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Khớp dữ liệu AI trả về với
                            đáp án chuẩn, tính toán điểm số và gắn cờ các lỗi tô sai quy cách.</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 500ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-secondary flex items-center justify-center font-label-md text-label-md text-secondary group-hover:bg-secondary group-hover:text-white transition-colors z-10 shadow-sm">
                            6</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Giảng viên hiệu chỉnh</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Xem lại ảnh crop từng câu bị
                            lỗi và sửa điểm thủ công nếu cần thiết trực tiếp trên giao diện.</p>
                    </div>
                    <div class="relative pl-16 py-4 reveal group" style="transition-delay: 600ms;">
                        <div
                            class="absolute left-4 top-5 w-8 h-8 rounded-full bg-surface-container-lowest border-2 border-outline-variant flex items-center justify-center font-label-md text-label-md text-outline-variant z-10 shadow-sm">
                            7</div>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Công bố &amp; Thống kê</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Xuất bảng điểm ra Excel và sử
                            dụng trợ lý Claude để phân tích phổ điểm chất lượng đề thi.</p>
                    </div>
                </div>
            </div>
        </section>
        <section class="py-24 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto" id="authors">
            <div
                class="glass-card p-10 max-w-4xl mx-auto border-t-[4px] border-t-primary reveal flex flex-col md:flex-row items-center gap-10">
                <div
                    class="w-full md:w-1/3 flex flex-col items-center text-center border-b md:border-b-0 md:border-r border-outline-variant/30 pb-6 md:pb-0 md:pr-6">
                    <span class="material-symbols-outlined text-[64px] text-surface-tint mb-4"
                        style="font-variation-settings: 'FILL' 0, 'wght' 200;">school</span>
                    <h3 class="font-headline-md text-headline-md text-on-surface mb-1">Khoa TT&amp;TT</h3>
                    <p class="font-body-sm text-body-sm text-secondary">Đại học Kiên Giang</p>
                </div>
                <div class="w-full md:w-2/3 space-y-6">
                    <div>
                        <p class="font-label-md text-label-md text-primary uppercase tracking-widest mb-1">Sinh viên
                            thực hiện</p>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">Tăng Nhật Phát</h4>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">MSSV: 22082006212 • Lớp: B022TT2
                        </p>
                    </div>
                    <div>
                        <p class="font-label-md text-label-md text-tertiary uppercase tracking-widest mb-1">Giảng viên
                            hướng dẫn</p>
                        <h4 class="font-headline-sm text-headline-sm text-on-surface">ThS. Lê Quang Nhường</h4>
                    </div>
                    <div class="pt-4 border-t border-outline-variant/20 inline-block">
                        <span
                            class="bg-surface-container px-3 py-1 rounded text-code-sm font-code-sm upercase text-secondary">Khóa
                            luận tốt nghiệp</span>
                    </div>
                </div>
            </div>
        </section>
    </main>
    <footer
        class="w-full py-12 border-t border-outline-variant bg-surface-container-lowest dark:bg-surface-dim mt-auto">
        <div
            class="flex flex-col md:flex-row justify-between items-center px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto gap-gutter text-center md:text-left">
            <div class="flex flex-col items-center md:items-start mb-6 md:mb-0">
                <span class="font-display-lg text-headline-sm font-bold text-on-surface mb-2">OptiMark OMR</span>
                <p class="font-body-sm text-body-sm text-on-surface-variant max-w-md">Sẵn sàng tối ưu hóa công việc
                    giảng dạy? Trải nghiệm công nghệ nhận diện quang học thế hệ mới ngay hôm nay.</p>
            </div>
            <div class="flex flex-col items-center md:items-end">
                <nav class="flex flex-wrap justify-center md:justify-end gap-6 mb-6">
                    <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-primary underline-offset-4 hover:underline opacity-80 hover:opacity-100 transition-opacity"
                        href="#">Documentation</a>
                    <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-primary underline-offset-4 hover:underline opacity-80 hover:opacity-100 transition-opacity"
                        href="#">Privacy Policy</a>
                    <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-primary underline-offset-4 hover:underline opacity-80 hover:opacity-100 transition-opacity"
                        href="#">Institutional Terms</a>
                    <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-primary underline-offset-4 hover:underline opacity-80 hover:opacity-100 transition-opacity"
                        href="#">Research Lab</a>
                </nav>
                <p class="font-body-sm text-body-sm text-primary dark:text-primary-fixed">© 2024 OptiMark OMR. Academic
                    Precision in Optical Mark Recognition.<br />Phát triển bởi Tăng Nhật Phát &amp; ThS. Lê Quang
                    Nhường.</p>
            </div>
        </div>
    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                    }
                });
            }, {
                threshold: 0.1
            });

            document.querySelectorAll('.reveal').forEach((el) => {
                observer.observe(el);
            });
        });
    </script>
</body>

</html>
