<!-- IRON MAN / Q.U.B.I.T. RICH GOLD HOLOGRAPHIC HUD BACKGROUND -->
<div id="qubit-ironman-bg" class="fixed inset-0 pointer-events-none overflow-hidden z-0">
    <!-- Deep Obsidian + Radial Arc Reactor Ambient Glow -->
    <div class="absolute inset-0" style="
        background:
            radial-gradient(circle at 50% 48%, rgba(245, 208, 97, 0.16) 0%, rgba(184, 134, 11, 0.08) 28%, rgba(8, 6, 3, 0.94) 68%, #040302 100%);
    "></div>

    <!-- Hexagonal Stark Armor Mesh -->
    <svg class="absolute inset-0 w-full h-full opacity-[0.12]" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="qubit-hex" width="56" height="98" patternUnits="userSpaceOnUse" patternTransform="scale(0.9)">
                <path d="M28 0 L56 16 L56 49 L28 65 L0 49 L0 16 Z M28 65 L28 98 M0 49 L0 82 L28 98 L56 82 L56 49"
                      fill="none" stroke="#d4af37" stroke-width="0.7" />
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#qubit-hex)" />
    </svg>

    <!-- Live Interactive Quantum Neural Particle Canvas -->
    <canvas id="qubit-bg-canvas" class="absolute inset-0 w-full h-full opacity-80"></canvas>

    <!-- Giant Centered Iron Man Holographic HUD Rings + Visor Arcs -->
    <div id="qubit-parallax-layer" class="absolute inset-0 flex items-center justify-center transition-transform duration-300 ease-out">
        <svg viewBox="0 0 1200 800" class="w-[115vw] h-[115vh] max-w-none opacity-[0.38]" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="goldCoreHalo" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#fff4c2" stop-opacity="0.55" />
                    <stop offset="35%" stop-color="#f5d061" stop-opacity="0.20" />
                    <stop offset="100%" stop-color="#d4af37" stop-opacity="0" />
                </radialGradient>
                <linearGradient id="radarSweep" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#ffe594" stop-opacity="0" />
                    <stop offset="100%" stop-color="#ffe594" stop-opacity="0.45" />
                </linearGradient>
                <filter id="goldGlow">
                    <feGaussianBlur stdDeviation="2.5" result="blur" />
                    <feMerge>
                        <feMergeNode in="blur" />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>

            <!-- Central Arc-Reactor Soft Glow -->
            <circle cx="600" cy="400" r="240" fill="url(#goldCoreHalo)" />

            <!-- Outer Giant Rotating Calibration Ring -->
            <g class="origin-center" style="transform-origin: 600px 400px; animation: spinCW 55s linear infinite;">
                <circle cx="600" cy="400" r="335" fill="none" stroke="#d4af37" stroke-width="1.2" stroke-dasharray="4 10" opacity="0.7" />
                <circle cx="600" cy="400" r="318" fill="none" stroke="#f5d061" stroke-width="2.5" stroke-dasharray="85 45 25 45 140 60" opacity="0.65" filter="url(#goldGlow)" />
                <circle cx="600" cy="400" r="304" fill="none" stroke="#b8860b" stroke-width="1" stroke-dasharray="2 16" opacity="0.8" />
            </g>

            <!-- Counter-Rotating Segmented Stark Tech Ring -->
            <g class="origin-center" style="transform-origin: 600px 400px; animation: spinCCW 34s linear infinite;">
                <circle cx="600" cy="400" r="258" fill="none" stroke="#ffe594" stroke-width="4" stroke-dasharray="55 75 18 75 90 95" opacity="0.6" filter="url(#goldGlow)" />
                <circle cx="600" cy="400" r="242" fill="none" stroke="#d4af37" stroke-width="1" opacity="0.55" />
                <circle cx="600" cy="400" r="230" fill="none" stroke="#f5d061" stroke-width="1.5" stroke-dasharray="8 8" opacity="0.5" />
            </g>

            <!-- Radar Sweep Beam -->
            <g class="origin-center" style="transform-origin: 600px 400px; animation: spinCW 12s linear infinite;">
                <path d="M600 400 L600 142 A258 258 0 0 1 782 218 Z" fill="url(#radarSweep)" opacity="0.22" />
                <line x1="600" y1="400" x2="600" y2="142" stroke="#ffe594" stroke-width="1.4" opacity="0.75" />
            </g>

            <!-- Inner Precision Reactor Ring -->
            <g class="origin-center" style="transform-origin: 600px 400px; animation: spinCW 22s linear infinite;">
                <circle cx="600" cy="400" r="168" fill="none" stroke="#ffe28a" stroke-width="2" stroke-dasharray="30 22 10 22" opacity="0.8" />
                <polygon points="600,260 721,330 721,470 600,540 479,470 479,330" fill="none" stroke="#d4af37" stroke-width="1.1" opacity="0.55" />
            </g>

            <!-- Crosshair Reticle Lines -->
            <g stroke="#f5d061" stroke-width="0.9" opacity="0.45">
                <line x1="210" y1="400" x2="410" y2="400" stroke-dasharray="14 6" />
                <line x1="790" y1="400" x2="990" y2="400" stroke-dasharray="14 6" />
                <line x1="600" y1="35" x2="600" y2="145" stroke-dasharray="10 6" />
                <line x1="600" y1="655" x2="600" y2="765" stroke-dasharray="10 6" />
            </g>

            <!-- Left Iron Man Helmet Visor Arc & Telemetry Ticks -->
            <g stroke="#f5d061" fill="#ffe28a" opacity="0.65">
                <path d="M165 130 C 75 265, 75 535, 165 670" fill="none" stroke-width="2.2" filter="url(#goldGlow)" />
                <path d="M185 165 C 105 280, 105 520, 185 635" fill="none" stroke-width="1" stroke-dasharray="6 8" opacity="0.7" />
                <line x1="115" y1="260" x2="145" y2="260" stroke-width="1.5" />
                <line x1="100" y1="330" x2="132" y2="330" stroke-width="1.5" />
                <line x1="94" y1="400" x2="136" y2="400" stroke-width="2.2" />
                <line x1="100" y1="470" x2="132" y2="470" stroke-width="1.5" />
                <line x1="115" y1="540" x2="145" y2="540" stroke-width="1.5" />
                <text x="54" y="404" font-family="Orbitron, monospace" font-size="11" letter-spacing="2" stroke="none">Q-01</text>
                <text x="64" y="264" font-family="JetBrains Mono, monospace" font-size="10" stroke="none">+20</text>
                <text x="64" y="544" font-family="JetBrains Mono, monospace" font-size="10" stroke="none">-20</text>
            </g>

            <!-- Right Iron Man Helmet Visor Arc & Telemetry Ticks -->
            <g stroke="#f5d061" fill="#ffe28a" opacity="0.65">
                <path d="M1035 130 C 1125 265, 1125 535, 1035 670" fill="none" stroke-width="2.2" filter="url(#goldGlow)" />
                <path d="M1015 165 C 1095 280, 1095 520, 1015 635" fill="none" stroke-width="1" stroke-dasharray="6 8" opacity="0.7" />
                <line x1="1055" y1="260" x2="1085" y2="260" stroke-width="1.5" />
                <line x1="1068" y1="330" x2="1100" y2="330" stroke-width="1.5" />
                <line x1="1064" y1="400" x2="1106" y2="400" stroke-width="2.2" />
                <line x1="1068" y1="470" x2="1100" y2="470" stroke-width="1.5" />
                <line x1="1055" y1="540" x2="1085" y2="540" stroke-width="1.5" />
                <text x="1114" y="404" font-family="Orbitron, monospace" font-size="11" letter-spacing="2" stroke="none">MK85</text>
                <text x="1112" y="264" font-family="JetBrains Mono, monospace" font-size="10" stroke="none">98%</text>
                <text x="1112" y="544" font-family="JetBrains Mono, monospace" font-size="10" stroke="none">SYNC</text>
            </g>
        </svg>
    </div>

    <!-- Subtle Holographic Horizon Scan Beam -->
    <div class="absolute inset-x-0 h-28 opacity-25" style="
        background: linear-gradient(180deg, transparent 0%, rgba(245, 208, 97, 0.22) 50%, transparent 100%);
        animation: hudScanVertical 9s linear infinite;
    "></div>
</div>

<style>
    @keyframes hudScanVertical {
        0% { transform: translateY(-20vh); }
        100% { transform: translateY(115vh); }
    }
</style>

<script>
    (function initQubitIronManBg() {
        const canvas = document.getElementById('qubit-bg-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        let w = 0, h = 0;
        const particles = [];
        const COUNT = 48;
        let mouse = { x: -999, y: -999 };

        function resize() {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        for (let i = 0; i < COUNT; i++) {
            particles.push({
                x: Math.random() * w,
                y: Math.random() * h,
                vx: (Math.random() - 0.5) * 0.42,
                vy: (Math.random() - 0.5) * 0.42,
                r: Math.random() * 1.9 + 0.7,
            });
        }

        const parallax = document.getElementById('qubit-parallax-layer');
        window.addEventListener('mousemove', (e) => {
            mouse.x = e.clientX;
            mouse.y = e.clientY;
            if (parallax) {
                const dx = (e.clientX / w - 0.5) * -18;
                const dy = (e.clientY / h - 0.5) * -14;
                parallax.style.transform = `translate3d(${dx}px, ${dy}px, 0)`;
            }
        });

        function draw() {
            ctx.clearRect(0, 0, w, h);

            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > w) p.vx *= -1;
                if (p.y < 0 || p.y > h) p.vy *= -1;

                // Particle glow dot
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(255, 226, 138, 0.72)';
                ctx.fill();

                // Connect nearby quantum nodes
                for (let j = i + 1; j < particles.length; j++) {
                    const q = particles[j];
                    const dist = Math.hypot(p.x - q.x, p.y - q.y);
                    if (dist < 135) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = `rgba(212, 175, 55, ${(1 - dist / 135) * 0.28})`;
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }

                // Interactive laser link to cursor
                const mDist = Math.hypot(p.x - mouse.x, p.y - mouse.y);
                if (mDist < 170) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.strokeStyle = `rgba(255, 232, 156, ${(1 - mDist / 170) * 0.45})`;
                    ctx.lineWidth = 1;
                    ctx.stroke();
                }
            }
            requestAnimationFrame(draw);
        }
        draw();
    })();
</script>
