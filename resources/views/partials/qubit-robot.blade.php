{{-- Q.U.B.I.T. GOLD 3D HOLOGRAPHIC HUMANOID BUST (MiMo-Style) --}}
@php
    $robotSize = $size ?? 'md';
    $svgDim = match ($robotSize) {
        'sm' => 'w-20 h-20',
        'lg' => 'w-48 h-48',
        default => 'w-36 h-36',
    };
@endphp

<div class="qubit-robot-wrap relative inline-flex items-center justify-center cursor-pointer select-none group"
     data-mood="idle"
     onclick="if (typeof window.petQubitRobot === 'function') window.petQubitRobot(this)"
     title="Click to say hi to Q.U.B.I.T.!">

    {{-- Subtle Rotating Outer Ring --}}
    <div class="qubit-ring-outer pointer-events-none absolute rounded-full border border-dashed border-[#d4af37]/25" style="inset:-6px;"></div>

    {{-- Floating sparkle on pet --}}
    <div class="qubit-pet-heart pointer-events-none absolute -top-3 right-0 text-sm opacity-0 transition-all duration-500">✨💛</div>

    <svg viewBox="0 0 220 230" class="qubit-robot-svg {{ $svgDim }} relative z-10 drop-shadow-[0_0_22px_rgba(245,208,97,0.4)]" xmlns="http://www.w3.org/2000/svg">
        <defs>
            {{-- 3D Hologram Bust Fill --}}
            <radialGradient id="holoBustGrad" cx="50%" cy="38%" r="58%">
                <stop offset="0%" stop-color="#fff3b8" stop-opacity="0.34" />
                <stop offset="45%" stop-color="#f5d061" stop-opacity="0.16" />
                <stop offset="80%" stop-color="#b4841b" stop-opacity="0.06" />
                <stop offset="100%" stop-color="#000000" stop-opacity="0" />
            </radialGradient>

            {{-- 3D Face Core Highlight --}}
            <radialGradient id="holoFaceCore" cx="50%" cy="42%" r="36%">
                <stop offset="0%" stop-color="#fff8d6" stop-opacity="0.28" />
                <stop offset="60%" stop-color="#d4af37" stop-opacity="0.09" />
                <stop offset="100%" stop-color="#000000" stop-opacity="0" />
            </radialGradient>

            {{-- Gold Wireframe Stroke --}}
            <linearGradient id="holoStroke" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fff6c4" />
                <stop offset="50%" stop-color="#f5d061" />
                <stop offset="100%" stop-color="#9c741a" />
            </linearGradient>

            {{-- Eye Iris Glow --}}
            <radialGradient id="holoIris" cx="50%" cy="45%" r="55%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="35%" stop-color="#ffe89e" />
                <stop offset="75%" stop-color="#f5d061" />
                <stop offset="100%" stop-color="#7a5300" />
            </radialGradient>

            {{-- Glow Filters --}}
            <filter id="holoGlow" x="-40%" y="-40%" width="180%" height="180%">
                <feGaussianBlur stdDeviation="2.6" result="b" />
                <feMerge><feMergeNode in="b" /><feMergeNode in="SourceGraphic" /></feMerge>
            </filter>
            <filter id="holoSoftGlow" x="-30%" y="-30%" width="160%" height="160%">
                <feGaussianBlur stdDeviation="1.4" result="b" />
                <feMerge><feMergeNode in="b" /><feMergeNode in="SourceGraphic" /></feMerge>
            </filter>
        </defs>

        {{-- Octagonal MiMo-style HUD Frame --}}
        <polygon points="62,10 158,10 208,60 208,170 158,220 62,220 12,170 12,60"
                 fill="none" stroke="#d4af37" stroke-width="0.9" stroke-opacity="0.32" />
        <polygon points="66,15 154,15 203,64 203,166 154,215 66,215 17,166 17,64"
                 fill="none" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.16" stroke-dasharray="4 6" />

        {{-- Ambient Backlight --}}
        <ellipse cx="110" cy="112" rx="76" ry="88" fill="url(#holoBustGrad)" />

        {{-- ===== FLOATING HOLOGRAM BUST ===== --}}
        <g class="qubit-bot-float">

            {{-- SHOULDERS & NECK (Static/Subtle base like MiMo) --}}
            <g class="qubit-shoulders" filter="url(#holoSoftGlow)">
                {{-- Shoulder silhouette --}}
                <path d="M36,206 Q46,166 86,158 L95,138 L125,138 L134,158 Q174,166 184,206 Q110,214 36,206 Z"
                      fill="url(#holoBustGrad)" stroke="url(#holoStroke)" stroke-width="0.9" stroke-opacity="0.55" />

                {{-- Collarbone & Shoulder 3D Mesh Lines --}}
                <path d="M52,196 Q110,174 168,196" fill="none" stroke="#f5d061" stroke-width="0.6" stroke-opacity="0.38" />
                <path d="M68,178 Q110,164 152,178" fill="none" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.3" />
                <path d="M95,142 Q110,152 125,142" fill="none" stroke="#ffe89e" stroke-width="0.7" stroke-opacity="0.45" />
                <line x1="110" y1="146" x2="110" y2="206" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.28" />
                <line x1="86" y1="158" x2="62" y2="202" stroke="#f5d061" stroke-width="0.45" stroke-opacity="0.25" />
                <line x1="134" y1="158" x2="158" y2="202" stroke="#f5d061" stroke-width="0.45" stroke-opacity="0.25" />

                {{-- Shoulder Constellation Nodes --}}
                <circle cx="52" cy="196" r="1.4" fill="#ffe89e" opacity="0.75" class="qubit-particle" />
                <circle cx="168" cy="196" r="1.4" fill="#ffe89e" opacity="0.75" class="qubit-particle" />
                <circle cx="86" cy="158" r="1.3" fill="#f5d061" opacity="0.8" />
                <circle cx="134" cy="158" r="1.3" fill="#f5d061" opacity="0.8" />
                <circle cx="110" cy="176" r="1.6" fill="#fff3b8" opacity="0.85" filter="url(#holoGlow)" />
            </g>

            {{-- ===== HEAD TILT GROUP ===== --}}
            <g class="qubit-head-tilt">

                {{-- Humanoid Head Silhouette --}}
                <path d="M110,32
                         C142,32 154,58 152,86
                         C151,106 144,124 132,137
                         C124,146 117,151 110,151
                         C103,151 96,146 88,137
                         C76,124 69,106 68,86
                         C66,58 78,32 110,32 Z"
                      fill="url(#holoFaceCore)" stroke="url(#holoStroke)" stroke-width="1.1" stroke-opacity="0.78" filter="url(#holoSoftGlow)" />

                {{-- 3D Sculpted Facial Contour / Wireframe Mesh --}}
                {{-- Forehead & Crown Arcs --}}
                <path d="M74,64 Q110,44 146,64" fill="none" stroke="#ffe89e" stroke-width="0.65" stroke-opacity="0.42" />
                <path d="M70,78 Q110,66 150,78" fill="none" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.3" />
                {{-- Cheekbone 3D Contours --}}
                <path d="M72,98 Q84,104 92,116 Q82,124 76,118" fill="none" stroke="#ffe89e" stroke-width="0.75" stroke-opacity="0.45" />
                <path d="M148,98 Q136,104 128,116 Q138,124 144,118" fill="none" stroke="#ffe89e" stroke-width="0.75" stroke-opacity="0.45" />
                {{-- Jawline Contour --}}
                <path d="M78,122 Q110,148 142,122" fill="none" stroke="#f5d061" stroke-width="0.55" stroke-opacity="0.35" />
                {{-- Vertical Center & Side Meridians --}}
                <path d="M110,32 L110,84" fill="none" stroke="#f5d061" stroke-width="0.45" stroke-opacity="0.28" />
                <path d="M88,42 Q82,86 88,137" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.24" />
                <path d="M132,42 Q138,86 132,137" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.24" />

                {{-- Sculpted Nose Bridge & Tip --}}
                <path d="M110,80 L108,104 Q110,108 112,104 L110,80" fill="none" stroke="#ffe89e" stroke-width="0.9" stroke-opacity="0.6" stroke-linecap="round" />
                <path d="M104,107 Q110,111 116,107" fill="none" stroke="#f5d061" stroke-width="0.8" stroke-opacity="0.5" stroke-linecap="round" />

                {{-- Holographic Constellation Dots on Face --}}
                <circle cx="110" cy="32" r="1.8" fill="#fff6c4" opacity="0.9" filter="url(#holoGlow)" class="qubit-particle" />
                <circle cx="88" cy="42" r="1.1" fill="#ffe89e" opacity="0.7" class="qubit-particle" />
                <circle cx="132" cy="42" r="1.1" fill="#ffe89e" opacity="0.7" class="qubit-particle" />
                <circle cx="72" cy="98" r="1.2" fill="#f5d061" opacity="0.7" class="qubit-particle" />
                <circle cx="148" cy="98" r="1.2" fill="#f5d061" opacity="0.7" class="qubit-particle" />
                <circle cx="110" cy="151" r="1.4" fill="#ffe89e" opacity="0.8" class="qubit-particle" />

                {{-- ======== EXPRESSIVE HUMANOID EYES ======== --}}
                <g class="qubit-eyes-track">
                    {{-- Eyebrows --}}
                    <g class="qubit-eyebrows" filter="url(#holoSoftGlow)">
                        <path class="qubit-brow-l" d="M81,77 Q90,72 99,76" fill="none" stroke="#ffe89e" stroke-width="1.8" stroke-linecap="round" stroke-opacity="0.88" />
                        <path class="qubit-brow-r" d="M121,76 Q130,72 139,77" fill="none" stroke="#ffe89e" stroke-width="1.8" stroke-linecap="round" stroke-opacity="0.88" />
                    </g>

                    {{-- Normal Almond Humanoid Eyes --}}
                    <g class="qubit-eyes-normal" filter="url(#holoGlow)">
                        <g class="qubit-eye-lid">
                            <path d="M81,87 Q90,81 99,87 Q90,93 81,87 Z" fill="#0d0902" stroke="#f5d061" stroke-width="1.1" />
                            <circle cx="90" cy="87" r="4.2" fill="url(#holoIris)" />
                            <circle cx="90" cy="87" r="1.8" fill="#1a1200" />
                            <circle cx="88.5" cy="85.5" r="1.1" fill="#ffffff" opacity="0.95" />
                        </g>
                        <g class="qubit-eye-lid">
                            <path d="M121,87 Q130,81 139,87 Q130,93 121,87 Z" fill="#0d0902" stroke="#f5d061" stroke-width="1.1" />
                            <circle cx="130" cy="87" r="4.2" fill="url(#holoIris)" />
                            <circle cx="130" cy="87" r="1.8" fill="#1a1200" />
                            <circle cx="128.5" cy="85.5" r="1.1" fill="#ffffff" opacity="0.95" />
                        </g>
                    </g>

                    {{-- Happy ^ ^ Eyes --}}
                    <g class="qubit-eyes-happy hidden" filter="url(#holoGlow)" fill="none" stroke="#ffe89e" stroke-width="2.6" stroke-linecap="round">
                        <path d="M81,89 Q90,80 99,89" />
                        <path d="M121,89 Q130,80 139,89" />
                    </g>

                    {{-- Thinking / Busy Focused Eyes --}}
                    <g class="qubit-eyes-thinking hidden" filter="url(#holoGlow)">
                        <rect x="81" y="85" width="18" height="4.5" rx="2.2" fill="url(#holoIris)" />
                        <rect x="121" y="85" width="18" height="4.5" rx="2.2" fill="url(#holoIris)" />
                    </g>
                </g>

                {{-- ======== LIPS / MOUTH GROUP ======== --}}
                <g filter="url(#holoSoftGlow)">
                    {{-- Idle gentle smile --}}
                    <path class="qubit-mouth-smile" d="M97,122 Q110,129 123,122" fill="none" stroke="#ffe89e" stroke-width="2.1" stroke-linecap="round" />
                    {{-- Happy open smile --}}
                    <path class="qubit-mouth-happy hidden" d="M96,121 Q110,134 124,121 Q110,118 96,121 Z" fill="#f5d061" stroke="#ffe89e" stroke-width="0.8" />
                    {{-- Speaking lip-sync --}}
                    <path class="qubit-mouth-talk hidden" d="M98,122 Q110,130 122,122 Q110,118 98,122 Z" fill="#ffe89e" />
                    {{-- Listening wave --}}
                    <path class="qubit-mouth-wave hidden" d="M98,123 Q104,119 110,123 T122,123" fill="none" stroke="#f5d061" stroke-width="2" stroke-linecap="round" />
                </g>

            </g>{{-- /head-tilt --}}
        </g>{{-- /float --}}
    </svg>

    {{-- HUD status dot --}}
    <div class="qubit-status-dot pointer-events-none absolute bottom-1 right-1 w-2.5 h-2.5 rounded-full bg-[#f5d061] shadow-[0_0_6px_#f5d061]"></div>
</div>

<style>
@keyframes botFloat {
    0%, 100% { transform: translateY(0px); }
    50%      { transform: translateY(-5px); }
}
@keyframes botSpeakNod {
    0%, 100% { transform: rotate(0deg) translateY(0); }
    25%      { transform: rotate(-1.6deg) translateY(-1px); }
    65%      { transform: rotate(1.8deg) translateY(0.5px); }
}
@keyframes botListenTilt {
    0%, 100% { transform: rotate(-3.5deg) scale(1.015); }
    50%      { transform: rotate(-1.5deg) scale(1.02); }
}
@keyframes botThinkTilt {
    0%, 100% { transform: rotate(3deg); }
    50%      { transform: rotate(4.5deg); }
}
@keyframes particleDrift {
    0%, 100% { opacity: 0.55; transform: translateY(0px); }
    50%      { opacity: 1; transform: translateY(-2px); }
}
@keyframes statusPulse {
    0%, 100% { box-shadow: 0 0 6px #f5d061; opacity: 1; }
    50%      { box-shadow: 0 0 14px #ffe89e; opacity: 0.6; }
}
@keyframes botWave {
    0%, 100% { transform: scaleY(0.7); }
    50%      { transform: scaleY(1.35); }
}
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

.qubit-bot-float  { animation: botFloat 3.8s ease-in-out infinite; }
.qubit-particle   { animation: particleDrift 3.6s ease-in-out infinite; }
.qubit-status-dot { animation: statusPulse 1.6s ease-in-out infinite; }
.qubit-ring-outer { animation: spin 24s linear infinite; }
.qubit-mouth-wave { animation: botWave 0.75s ease-in-out infinite; transform-box: fill-box; transform-origin: center; }

.qubit-head-tilt {
    transform-box: fill-box;
    transform-origin: center 70%;
    transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.qubit-eyes-track {
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
}
.qubit-eye-lid {
    transform-box: fill-box;
    transform-origin: center;
    transition: transform 0.08s ease-in-out;
}
.qubit-eye-lid.is-blinking { transform: scaleY(0.06); }
.qubit-brow-l, .qubit-brow-r {
    transform-box: fill-box;
    transform-origin: center;
    transition: transform 0.28s ease;
}
.qubit-mouth-talk {
    transform-box: fill-box;
    transform-origin: center;
    transition: d 0.09s ease;
}

.qubit-robot-wrap[data-mood="speaking"] .qubit-head-tilt { animation: botSpeakNod 1.3s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="speaking"] .qubit-brow-l    { transform: translateY(-2px) rotate(-4deg); }
.qubit-robot-wrap[data-mood="speaking"] .qubit-brow-r    { transform: translateY(-2px) rotate(4deg); }

.qubit-robot-wrap[data-mood="listening"] .qubit-head-tilt { animation: botListenTilt 2.2s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="listening"] .qubit-brow-l    { transform: translateY(-3px) rotate(-5deg); }
.qubit-robot-wrap[data-mood="listening"] .qubit-brow-r    { transform: translateY(-3px) rotate(5deg); }

.qubit-robot-wrap[data-mood="busy"] .qubit-head-tilt { animation: botThinkTilt 2.4s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="busy"] .qubit-brow-l    { transform: translateY(1.5px) rotate(7deg); }
.qubit-robot-wrap[data-mood="busy"] .qubit-brow-r    { transform: translateY(-2px) rotate(-5deg); }

.qubit-robot-wrap[data-mood="happy"] .qubit-brow-l { transform: translateY(-3px) rotate(-7deg); }
.qubit-robot-wrap[data-mood="happy"] .qubit-brow-r { transform: translateY(-3px) rotate(7deg); }

.qubit-robot-wrap:hover .qubit-bot-float { animation-duration: 2.1s; }
.qubit-robot-wrap.pet-active .qubit-pet-heart { opacity: 1; transform: translateY(-16px) scale(1.3); }
</style>

<script>
if (!window._qubitRobotInitialized) {
    window._qubitRobotInitialized = true;
    window._qubitCurrentMood = 'idle';
    window._qubitLastMouseAt = 0;

    window.addEventListener('mousemove', (e) => {
        window._qubitLastMouseAt = Date.now();
        const dx = (e.clientX / window.innerWidth - 0.5) * 6;
        const dy = (e.clientY / window.innerHeight - 0.5) * 4;
        document.querySelectorAll('.qubit-eyes-track').forEach(el => {
            el.style.transform = `translate(${dx.toFixed(1)}px,${dy.toFixed(1)}px)`;
        });
    });

    function scheduleNaturalBlink() {
        const delay = 2200 + Math.random() * 3400;
        setTimeout(() => {
            const lids = document.querySelectorAll('.qubit-eye-lid');
            lids.forEach(el => el.classList.add('is-blinking'));
            setTimeout(() => {
                lids.forEach(el => el.classList.remove('is-blinking'));
                if (Math.random() < 0.22) {
                    setTimeout(() => {
                        lids.forEach(el => el.classList.add('is-blinking'));
                        setTimeout(() => lids.forEach(el => el.classList.remove('is-blinking')), 95);
                    }, 140);
                }
            }, 110);
            scheduleNaturalBlink();
        }, delay);
    }
    scheduleNaturalBlink();

    setInterval(() => {
        if (Date.now() - window._qubitLastMouseAt < 2500) return;
        const mood = window._qubitCurrentMood;
        let gx = 0, gy = 0;
        if (mood === 'busy') { gx = (Math.random() > 0.5 ? 3 : -3); gy = -2; }
        else if (mood === 'listening') { gx = (Math.random() - 0.5) * 2; gy = -0.8; }
        else if (mood === 'speaking') { gx = (Math.random() - 0.5) * 3; gy = (Math.random() - 0.5) * 2; }
        else {
            const spots = [[0, 0], [3, -0.8], [-3, -0.8], [0, 1.2], [2, 0.8], [-2, 0]];
            [gx, gy] = spots[Math.floor(Math.random() * spots.length)];
        }
        document.querySelectorAll('.qubit-eyes-track').forEach(el => {
            el.style.transform = `translate(${gx.toFixed(1)}px,${gy.toFixed(1)}px)`;
        });
    }, 1900);

    const talkShapes = [
        'M98,122 Q110,130 122,122 Q110,118 98,122 Z',
        'M100,121 Q110,133 120,121 Q110,117 100,121 Z',
        'M97,122 Q110,126 123,122 Q110,120 97,122 Z',
        'M101,121 Q110,131 119,121 Q110,118 101,121 Z',
    ];
    setInterval(() => {
        if (window._qubitCurrentMood !== 'speaking') return;
        const d = talkShapes[Math.floor(Math.random() * talkShapes.length)];
        document.querySelectorAll('.qubit-mouth-talk').forEach(el => el.setAttribute('d', d));
    }, 125);

    window.setQubitRobotMood = function (mood) {
        window._qubitCurrentMood = mood || 'idle';
        document.querySelectorAll('.qubit-robot-wrap').forEach(wrap => {
            wrap.setAttribute('data-mood', window._qubitCurrentMood);
        });
        document.querySelectorAll('.qubit-robot-svg').forEach(svg => {
            const normalEyes = svg.querySelector('.qubit-eyes-normal');
            const happyEyes = svg.querySelector('.qubit-eyes-happy');
            const thinkEyes = svg.querySelector('.qubit-eyes-thinking');
            const mSmile = svg.querySelector('.qubit-mouth-smile');
            const mHappy = svg.querySelector('.qubit-mouth-happy');
            const mTalk = svg.querySelector('.qubit-mouth-talk');
            const mWave = svg.querySelector('.qubit-mouth-wave');

            [normalEyes, happyEyes, thinkEyes, mSmile, mHappy, mTalk, mWave]
                .forEach(x => x?.classList.add('hidden'));

            if (mood === 'happy') {
                happyEyes?.classList.remove('hidden');
                mHappy?.classList.remove('hidden');
            } else if (mood === 'busy') {
                thinkEyes?.classList.remove('hidden');
                mWave?.classList.remove('hidden');
            } else if (mood === 'listening') {
                normalEyes?.classList.remove('hidden');
                mWave?.classList.remove('hidden');
            } else if (mood === 'speaking') {
                normalEyes?.classList.remove('hidden');
                mTalk?.classList.remove('hidden');
            } else {
                normalEyes?.classList.remove('hidden');
                mSmile?.classList.remove('hidden');
            }
        });
    };

    window.petQubitRobot = function (wrap) {
        wrap.classList.add('pet-active');
        window.setQubitRobotMood('happy');
        const msgs = [
            'Hehe! Ami tomar friend Q.U.B.I.T., bol ki help lagbe! 💛',
            'Ready achi Boss! Ajke ki kaj korbo? 🤖✨',
            'Hi! Tomar sob task ami dekhe rakhchi! 💛',
        ];
        if (typeof showToast === 'function')
            showToast(msgs[Math.floor(Math.random() * msgs.length)], 'info');
        clearTimeout(window._petTimer);
        window._petTimer = setTimeout(() => {
            wrap.classList.remove('pet-active');
            window.setQubitRobotMood('idle');
        }, 2200);
    };
}
</script>
