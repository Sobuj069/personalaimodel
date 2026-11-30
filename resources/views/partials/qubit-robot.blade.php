{{-- Q.U.B.I.T. 24K GOLD 3D HOLOGRAPHIC COMPANION (MiMo-Style) --}}
@php
    $robotSize = $size ?? 'md'; // 'sm' | 'md' | 'lg'
    $frameDim = match ($robotSize) {
        'sm' => 'w-20 h-20',
        'lg' => 'w-52 h-52',
        default => 'w-36 h-36',
    };
@endphp

<div class="qubit-robot-wrap relative inline-flex items-center justify-center cursor-pointer select-none group {{ $frameDim }}"
     data-mood="idle"
     data-size="{{ $robotSize }}"
     onclick="if (typeof window.petQubitRobot === 'function') window.petQubitRobot(this)"
     title="Click to say hi to Q.U.B.I.T.!">

    {{-- Ambient Volumetric Gold Back-Glow --}}
    <div class="qubit-holo-aura pointer-events-none absolute inset-2 rounded-full"></div>

    {{-- MiMo-Style Sleek Chamfered Octagonal HUD Frame --}}
    <svg viewBox="0 0 220 220" class="qubit-hud-frame pointer-events-none absolute inset-0 w-full h-full z-20" xmlns="http://www.w3.org/2000/svg">
        {{-- Outer Thin Octagonal Bracket Segments (Clean MiMo-Style Gaps) --}}
        <g fill="none" stroke="#f5d061" stroke-linecap="round">
            {{-- Top-Left Corner --}}
            <path d="M22,74 L22,52 L52,22 L84,22" stroke-width="1.15" stroke-opacity="0.52" />
            {{-- Top-Right Corner --}}
            <path d="M136,22 L168,22 L198,52 L198,74" stroke-width="1.15" stroke-opacity="0.52" />
            {{-- Bottom-Right Corner --}}
            <path d="M198,146 L198,168 L168,198 L136,198" stroke-width="1.15" stroke-opacity="0.52" />
            {{-- Bottom-Left Corner --}}
            <path d="M84,198 L52,198 L22,168 L22,146" stroke-width="1.15" stroke-opacity="0.52" />

            {{-- Subtle Accent Ticks --}}
            <line x1="102" y1="16" x2="118" y2="16" stroke-width="1.2" stroke-opacity="0.65" />
            <line x1="102" y1="204" x2="118" y2="204" stroke-width="1.2" stroke-opacity="0.65" />
        </g>

        {{-- Faint Inner Octagon Wireframe --}}
        <polygon points="56,28 164,28 192,56 192,164 164,192 56,192 28,164 28,56"
                 fill="none" stroke="#d4af37" stroke-width="0.6" stroke-opacity="0.18" />

        {{-- Rotating Subtle Holographic Pulse Ring (Visible on Listening / Speaking / Busy) --}}
        <circle cx="110" cy="110" r="88" fill="none" stroke="#ffe594" stroke-width="0.9"
                stroke-dasharray="14 18 4 18" stroke-opacity="0" class="qubit-active-ring" />
    </svg>

    {{-- Floating Sparkle Heart on Pet --}}
    <div class="qubit-pet-heart pointer-events-none absolute -top-2 right-1 text-base opacity-0 transition-all duration-500 z-30">✨💛</div>

    {{-- 3D Perspective Projection Stage --}}
    <div class="qubit-holo-stage relative w-[88%] h-[88%] flex items-center justify-center z-10">
        <div class="qubit-holo-tilt relative w-full h-full flex items-center justify-center">
            {{-- Photorealistic 3D Gold Holographic Bust --}}
            <img src="{{ asset('images/qubit-hologram.jpg') }}"
                 alt="Q.U.B.I.T. 3D Gold Hologram"
                 draggable="false"
                 class="qubit-holo-img w-full h-full object-contain pointer-events-none select-none" />

            {{-- Subtle Holographic Scanline Sweep --}}
            <div class="qubit-holo-scan pointer-events-none absolute inset-0 overflow-hidden rounded-full">
                <div class="qubit-scan-beam"></div>
            </div>

            {{-- Soft Holographic Flicker & Volumetric Specular Sheen --}}
            <div class="qubit-holo-sheen pointer-events-none absolute inset-0 rounded-full"></div>
        </div>
    </div>

    {{-- Real-Time Floating Gold Neural Stardust Canvas --}}
    <canvas class="qubit-holo-particles pointer-events-none absolute inset-0 w-full h-full z-20"></canvas>
</div>

<style>
    .qubit-robot-wrap {
        perspective: 820px;
    }

    /* Ambient volumetric gold glow */
    .qubit-holo-aura {
        background: radial-gradient(circle at 50% 46%,
            rgba(255, 226, 138, 0.30) 0%,
            rgba(212, 175, 55, 0.14) 42%,
            rgba(180, 132, 27, 0.04) 68%,
            transparent 76%);
        filter: blur(10px);
        animation: holoAuraBreathe 4.2s ease-in-out infinite;
        transition: opacity 0.35s ease, transform 0.35s ease;
    }

    /* 3D floating stage */
    .qubit-holo-stage {
        transform-style: preserve-3d;
        animation: holoFloat 4.2s ease-in-out infinite;
    }

    .qubit-holo-tilt {
        transform-style: preserve-3d;
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: transform;
    }

    /* Seamless pitch-black removal + organic radial fade */
    .qubit-holo-img {
        mix-blend-mode: screen;
        -webkit-mask-image: radial-gradient(ellipse 68% 72% at 50% 48%, #000 58%, rgba(0, 0, 0, 0.7) 78%, transparent 100%);
        mask-image: radial-gradient(ellipse 68% 72% at 50% 48%, #000 58%, rgba(0, 0, 0, 0.7) 78%, transparent 100%);
        filter: contrast(1.12) brightness(1.06) saturate(1.18) drop-shadow(0 0 18px rgba(245, 208, 97, 0.45));
        transition: filter 0.25s ease, transform 0.35s ease;
        transform: translateZ(18px);
    }

    /* Subtle holographic scanlines + light sweep */
    .qubit-holo-scan {
        mix-blend-mode: screen;
        opacity: 0.42;
        background: repeating-linear-gradient(
            to bottom,
            rgba(255, 232, 158, 0.03) 0px,
            rgba(255, 232, 158, 0.03) 1px,
            transparent 1px,
            transparent 4px
        );
    }

    .qubit-scan-beam {
        position: absolute;
        left: 0;
        right: 0;
        height: 26%;
        top: -30%;
        background: linear-gradient(
            to bottom,
            transparent 0%,
            rgba(255, 236, 168, 0.14) 48%,
            rgba(255, 248, 214, 0.32) 52%,
            transparent 100%
        );
        animation: holoScanSweep 4.6s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }

    .qubit-holo-sheen {
        background: radial-gradient(circle at 50% 38%, rgba(255, 245, 204, 0.14) 0%, transparent 56%);
        mix-blend-mode: screen;
        opacity: 0.45;
        animation: holoFlicker 6s ease-in-out infinite;
    }

    .qubit-active-ring {
        transform-origin: 110px 110px;
        transition: stroke-opacity 0.35s ease;
    }

    /* Keyframes */
    @keyframes holoFloat {
        0%, 100% { transform: translateY(0px) scale(1); }
        50%      { transform: translateY(-4px) scale(1.018); }
    }

    @keyframes holoAuraBreathe {
        0%, 100% { opacity: 0.72; transform: scale(0.96); }
        50%      { opacity: 1;    transform: scale(1.06); }
    }

    @keyframes holoScanSweep {
        0%   { top: -30%; opacity: 0; }
        15%  { opacity: 0.9; }
        85%  { opacity: 0.7; }
        100% { top: 115%; opacity: 0; }
    }

    @keyframes holoFlicker {
        0%, 92%, 100% { opacity: 0.45; }
        94%           { opacity: 0.72; }
        96%           { opacity: 0.28; }
        98%           { opacity: 0.65; }
    }

    @keyframes holoSpin {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }

    @keyframes holoSpeakPulse {
        0%, 100% { filter: contrast(1.14) brightness(1.10) saturate(1.22) drop-shadow(0 0 18px rgba(245, 208, 97, 0.55)); transform: translateZ(18px) scale(1); }
        30%      { filter: contrast(1.18) brightness(1.28) saturate(1.30) drop-shadow(0 0 28px rgba(255, 232, 158, 0.85)); transform: translateZ(24px) scale(1.03); }
        60%      { filter: contrast(1.15) brightness(1.15) saturate(1.24) drop-shadow(0 0 20px rgba(245, 208, 97, 0.62)); transform: translateZ(20px) scale(1.012); }
        82%      { filter: contrast(1.18) brightness(1.24) saturate(1.28) drop-shadow(0 0 26px rgba(255, 232, 158, 0.78)); transform: translateZ(23px) scale(1.024); }
    }

    @keyframes holoSpeakNod {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        25%      { transform: translateY(-3px) rotate(-1.2deg); }
        70%      { transform: translateY(-1px) rotate(1.3deg); }
    }

    /* Mood States */
    .qubit-robot-wrap[data-mood="speaking"] .qubit-holo-stage {
        animation: holoSpeakNod 1.4s ease-in-out infinite;
    }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-holo-img {
        animation: holoSpeakPulse 0.65s ease-in-out infinite;
    }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-holo-aura {
        opacity: 1;
        transform: scale(1.14);
        animation-duration: 1.1s;
    }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-active-ring {
        stroke-opacity: 0.65;
        animation: holoSpin 7s linear infinite;
    }

    .qubit-robot-wrap[data-mood="listening"] .qubit-holo-img {
        filter: contrast(1.16) brightness(1.22) saturate(1.26) drop-shadow(0 0 26px rgba(255, 229, 148, 0.78));
        transform: translateZ(24px) scale(1.04);
    }
    .qubit-robot-wrap[data-mood="listening"] .qubit-active-ring {
        stroke-opacity: 0.75;
        animation: holoSpin 5s linear infinite reverse;
    }
    .qubit-robot-wrap[data-mood="listening"] .qubit-scan-beam {
        animation-duration: 2.1s;
    }

    .qubit-robot-wrap[data-mood="busy"] .qubit-holo-img {
        filter: contrast(1.18) brightness(1.14) saturate(1.28) drop-shadow(0 0 22px rgba(245, 208, 97, 0.65));
    }
    .qubit-robot-wrap[data-mood="busy"] .qubit-active-ring {
        stroke-opacity: 0.6;
        animation: holoSpin 3.2s linear infinite;
    }
    .qubit-robot-wrap[data-mood="busy"] .qubit-scan-beam {
        animation-duration: 1.5s;
    }

    .qubit-robot-wrap[data-mood="happy"] .qubit-holo-img,
    .qubit-robot-wrap.pet-active .qubit-holo-img {
        filter: contrast(1.14) brightness(1.28) saturate(1.34) drop-shadow(0 0 30px rgba(255, 236, 168, 0.92));
        transform: translateZ(26px) scale(1.05);
    }
    .qubit-robot-wrap.pet-active .qubit-pet-heart {
        opacity: 1;
        transform: translateY(-16px) scale(1.25);
    }

    .qubit-robot-wrap:hover .qubit-holo-img {
        filter: contrast(1.15) brightness(1.18) saturate(1.25) drop-shadow(0 0 24px rgba(255, 229, 148, 0.68));
    }
</style>

<script>
    if (!window._qubitRobotInitialized) {
        window._qubitRobotInitialized = true;
        window._qubitCurrentMood = 'idle';
        window._qubitLastMouseAt = 0;

        // 3D Holographic Mouse-Parallax Tilt
        window.addEventListener('mousemove', (e) => {
            window._qubitLastMouseAt = Date.now();
            const nx = (e.clientX / window.innerWidth - 0.5) * 2;   // -1 .. 1
            const ny = (e.clientY / window.innerHeight - 0.5) * 2;  // -1 .. 1
            const rotY = (nx * 14).toFixed(2);
            const rotX = (-ny * 10).toFixed(2);
            document.querySelectorAll('.qubit-holo-tilt').forEach(el => {
                el.style.transform = `rotateX(${rotX}deg) rotateY(${rotY}deg)`;
            });
        });

        // Gentle Autonomous 3D Holographic Gaze when Mouse is Idle
        setInterval(() => {
            if (Date.now() - window._qubitLastMouseAt < 2600) return;
            const mood = window._qubitCurrentMood;
            let rx = 0, ry = 0;
            if (mood === 'speaking') {
                ry = (Math.random() - 0.5) * 10;
                rx = (Math.random() - 0.5) * 6;
            } else if (mood === 'listening') {
                ry = -5 + (Math.random() - 0.5) * 4;
                rx = 3;
            } else if (mood === 'busy') {
                ry = (Math.random() > 0.5 ? 9 : -9);
                rx = 4;
            } else {
                const angles = [[0, 0], [3, 6], [2, -6], [-2, 4], [-1, -4], [0, 2]];
                [rx, ry] = angles[Math.floor(Math.random() * angles.length)];
            }
            document.querySelectorAll('.qubit-holo-tilt').forEach(el => {
                el.style.transform = `rotateX(${rx.toFixed(1)}deg) rotateY(${ry.toFixed(1)}deg)`;
            });
        }, 2200);

        // Real-Time Floating Gold Hologram Stardust Particles
        function initHoloParticles() {
            document.querySelectorAll('.qubit-holo-particles').forEach(canvas => {
                if (canvas._holoStarted) return;
                canvas._holoStarted = true;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const wrap = canvas.closest('.qubit-robot-wrap');
                const isSmall = wrap?.getAttribute('data-size') === 'sm';
                const count = isSmall ? 10 : 26;
                const size = isSmall ? 120 : 260;
                canvas.width = size;
                canvas.height = size;

                const particles = Array.from({ length: count }, () => ({
                    x: size * (0.18 + Math.random() * 0.64),
                    y: size * (0.15 + Math.random() * 0.78),
                    r: 0.7 + Math.random() * (isSmall ? 1.1 : 1.7),
                    vy: 0.14 + Math.random() * 0.34,
                    vx: (Math.random() - 0.5) * 0.18,
                    phase: Math.random() * Math.PI * 2,
                    bright: Math.random() > 0.55,
                }));

                function tick() {
                    ctx.clearRect(0, 0, size, size);
                    const mood = window._qubitCurrentMood || 'idle';
                    const speedMul = (mood === 'speaking' || mood === 'busy') ? 2.1 : (mood === 'listening' ? 1.5 : 1);
                    const alphaMul = (mood === 'speaking' || mood === 'happy') ? 1.25 : 1;

                    for (const p of particles) {
                        p.y -= p.vy * speedMul;
                        p.x += p.vx + Math.sin(p.phase) * 0.12;
                        p.phase += 0.035;

                        if (p.y < size * 0.1) {
                            p.y = size * (0.82 + Math.random() * 0.12);
                            p.x = size * (0.2 + Math.random() * 0.6);
                        }

                        const twinkle = 0.35 + 0.65 * Math.abs(Math.sin(p.phase));
                        const alpha = Math.min(1, twinkle * 0.85 * alphaMul);
                        ctx.beginPath();
                        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                        ctx.fillStyle = p.bright
                            ? `rgba(255, 246, 196, ${alpha.toFixed(2)})`
                            : `rgba(245, 208, 97, ${(alpha * 0.85).toFixed(2)})`;
                        ctx.shadowColor = '#f5d061';
                        ctx.shadowBlur = p.bright ? 8 : 4;
                        ctx.fill();
                    }
                    requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initHoloParticles);
        } else {
            initHoloParticles();
        }

        // Switch Hologram Mood Across All Instances ('idle' | 'happy' | 'busy' | 'listening' | 'speaking')
        window.setQubitRobotMood = function (mood) {
            window._qubitCurrentMood = mood || 'idle';
            document.querySelectorAll('.qubit-robot-wrap').forEach(wrap => {
                wrap.setAttribute('data-mood', window._qubitCurrentMood);
            });
        };

        // Interactive Pet / Greet Reaction When Clicked
        window.petQubitRobot = function (wrap) {
            wrap.classList.add('pet-active');
            window.setQubitRobotMood('happy');
            const greetings = [
                'Hehe! Ami tomar friend Q.U.B.I.T., bol ki help lagbe! 💛',
                'Ready achi Boss! Ajke ki kaj korbo? ✨',
                'Hi Boss! Tomar sob task ar mail ami dekhe rakhchi! 💛',
            ];
            if (typeof showToast === 'function') {
                showToast(greetings[Math.floor(Math.random() * greetings.length)], 'info');
            }
            clearTimeout(window._petTimer);
            window._petTimer = setTimeout(() => {
                wrap.classList.remove('pet-active');
                window.setQubitRobotMood('idle');
            }, 2200);
        };
    }
</script>
