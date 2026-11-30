{{-- Q.U.B.I.T. GOLD HOLOGRAPHIC 3D FACE (MiMo-style) --}}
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

    {{-- Outer scan ring (MiMo HUD frame) --}}
    <div class="qubit-hud-ring qubit-ring-outer pointer-events-none absolute rounded-full border border-[#d4af37]/30" style="inset:-8px;"></div>
    <div class="qubit-hud-ring qubit-ring-inner pointer-events-none absolute rounded-full border border-[#f5d061]/20" style="inset:-2px;"></div>

    {{-- Corner scan brackets --}}
    <div class="qubit-scan-corner qubit-corner-tl pointer-events-none absolute top-0 left-0 w-5 h-5 border-t-2 border-l-2 border-[#f5d061]/80 rounded-tl"></div>
    <div class="qubit-scan-corner qubit-corner-tr pointer-events-none absolute top-0 right-0 w-5 h-5 border-t-2 border-r-2 border-[#f5d061]/80 rounded-tr"></div>
    <div class="qubit-scan-corner qubit-corner-bl pointer-events-none absolute bottom-0 left-0 w-5 h-5 border-b-2 border-l-2 border-[#f5d061]/80 rounded-bl"></div>
    <div class="qubit-scan-corner qubit-corner-br pointer-events-none absolute bottom-0 right-0 w-5 h-5 border-b-2 border-r-2 border-[#f5d061]/80 rounded-br"></div>

    {{-- Scan line sweep --}}
    <div class="qubit-scanline pointer-events-none absolute left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#f5d061]/70 to-transparent z-20" style="top:0;"></div>

    {{-- Floating sparkle on pet --}}
    <div class="qubit-pet-heart pointer-events-none absolute -top-3 right-0 text-sm opacity-0 transition-all duration-500">✨💛</div>

    {{-- Main SVG: Holographic 3D Face --}}
    <svg viewBox="0 0 200 220" class="qubit-robot-svg {{ $svgDim }} relative z-10" xmlns="http://www.w3.org/2000/svg">
        <defs>
            {{-- Gold gradient for wireframe lines --}}
            <linearGradient id="goldLine" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fff0a0" />
                <stop offset="40%" stop-color="#f5d061" />
                <stop offset="100%" stop-color="#b4841b" />
            </linearGradient>

            {{-- Face base glow --}}
            <radialGradient id="faceGlow" cx="50%" cy="45%" r="55%">
                <stop offset="0%" stop-color="#ffe89e" stop-opacity="0.18" />
                <stop offset="60%" stop-color="#d4af37" stop-opacity="0.08" />
                <stop offset="100%" stop-color="#000000" stop-opacity="0" />
            </radialGradient>

            {{-- Eye iris glow --}}
            <radialGradient id="eyeIris" cx="50%" cy="40%" r="60%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="30%" stop-color="#fff5b0" />
                <stop offset="70%" stop-color="#f5d061" />
                <stop offset="100%" stop-color="#8a5e00" />
            </radialGradient>

            {{-- Eye outer ring glow --}}
            <radialGradient id="eyeOuter" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#ffe89e" stop-opacity="0.5"/>
                <stop offset="100%" stop-color="#d4af37" stop-opacity="0"/>
            </radialGradient>

            {{-- Particle dot glow --}}
            <radialGradient id="dotGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="#fffde0"/>
                <stop offset="100%" stop-color="#d4af37" stop-opacity="0.3"/>
            </radialGradient>

            {{-- Glow filter --}}
            <filter id="glow" x="-40%" y="-40%" width="180%" height="180%">
                <feGaussianBlur stdDeviation="3.5" result="b"/>
                <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>

            {{-- Strong glow for eyes --}}
            <filter id="eyeGlow" x="-60%" y="-60%" width="220%" height="220%">
                <feGaussianBlur stdDeviation="5" result="b"/>
                <feMerge><feMergeNode in="b"/><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>

            {{-- Soft glow --}}
            <filter id="softGlow" x="-30%" y="-30%" width="160%" height="160%">
                <feGaussianBlur stdDeviation="2" result="b"/>
                <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>

            {{-- Clip path for face --}}
            <clipPath id="faceClip">
                <ellipse cx="100" cy="102" rx="62" ry="75" />
            </clipPath>
        </defs>

        {{-- ===== FLOATING WHOLE FACE GROUP ===== --}}
        <g class="qubit-bot-float">

            {{-- Ambient face glow behind everything --}}
            <ellipse cx="100" cy="105" rx="68" ry="82" fill="url(#faceGlow)" />
            <ellipse cx="100" cy="105" rx="68" ry="82" fill="none" stroke="#d4af37" stroke-width="0.4" stroke-opacity="0.15" />

            {{-- ===== HEAD TILT GROUP ===== --}}
            <g class="qubit-head-tilt">

                {{-- ======== WIREFRAME SKULL / 3D MESH ======== --}}
                {{-- Outer face ellipse outline --}}
                <ellipse cx="100" cy="102" rx="62" ry="75" fill="none" stroke="url(#goldLine)" stroke-width="0.8" stroke-opacity="0.55" filter="url(#softGlow)" />

                {{-- Horizontal meridian lines (3D contour) --}}
                <path d="M38,82 Q100,76 162,82" fill="none" stroke="#f5d061" stroke-width="0.55" stroke-opacity="0.45"/>
                <path d="M38,100 Q100,95 162,100" fill="none" stroke="#f5d061" stroke-width="0.55" stroke-opacity="0.45"/>
                <path d="M43,118 Q100,112 157,118" fill="none" stroke="#f5d061" stroke-width="0.55" stroke-opacity="0.45"/>
                <path d="M55,135 Q100,130 145,135" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.35"/>
                <path d="M68,150 Q100,146 132,150" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.3"/>
                <path d="M50,65 Q100,58 150,65" fill="none" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.4"/>

                {{-- Vertical meridian lines (longitude / 3D depth) --}}
                <path d="M100,27 Q100,105 100,177" fill="none" stroke="#f5d061" stroke-width="0.55" stroke-opacity="0.4"/>
                <path d="M100,27 Q84,105 76,177" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.3"/>
                <path d="M100,27 Q116,105 124,177" fill="none" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.3"/>
                <path d="M100,27 Q68,105 55,170" fill="none" stroke="#f5d061" stroke-width="0.35" stroke-opacity="0.22"/>
                <path d="M100,27 Q132,105 145,170" fill="none" stroke="#f5d061" stroke-width="0.35" stroke-opacity="0.22"/>

                {{-- Skull top dome curve --}}
                <path d="M50,68 Q100,30 150,68" fill="none" stroke="url(#goldLine)" stroke-width="1.2" stroke-opacity="0.65" filter="url(#softGlow)" />

                {{-- Jawline / chin --}}
                <path d="M68,155 Q100,172 132,155" fill="none" stroke="url(#goldLine)" stroke-width="1.0" stroke-opacity="0.6" filter="url(#softGlow)" />

                {{-- Cheekbone highlights (3D shimmer) --}}
                <path d="M44,112 Q58,108 65,118" fill="none" stroke="#ffe89e" stroke-width="1.5" stroke-opacity="0.5" stroke-linecap="round" filter="url(#softGlow)"/>
                <path d="M156,112 Q142,108 135,118" fill="none" stroke="#ffe89e" stroke-width="1.5" stroke-opacity="0.5" stroke-linecap="round" filter="url(#softGlow)"/>

                {{-- Nasal bridge subtle line --}}
                <path d="M100,100 Q98,112 97,118 Q100,122 103,118 Q102,112 100,100" fill="none" stroke="#f5d061" stroke-width="0.9" stroke-opacity="0.5" stroke-linecap="round"/>

                {{-- Particle dots scattered (holographic floating particles) --}}
                <circle cx="38" cy="85" r="1.1" fill="#f5d061" opacity="0.6" class="qubit-particle"/>
                <circle cx="162" cy="90" r="1.1" fill="#f5d061" opacity="0.6" class="qubit-particle"/>
                <circle cx="100" cy="27" r="1.5" fill="#ffe89e" opacity="0.9" filter="url(#softGlow)" class="qubit-particle"/>
                <circle cx="45" cy="68" r="0.9" fill="#f5d061" opacity="0.7" class="qubit-particle"/>
                <circle cx="155" cy="68" r="0.9" fill="#f5d061" opacity="0.7" class="qubit-particle"/>
                <circle cx="68" cy="155" r="0.9" fill="#f5d061" opacity="0.55" class="qubit-particle"/>
                <circle cx="132" cy="155" r="0.9" fill="#f5d061" opacity="0.55" class="qubit-particle"/>
                <circle cx="80" cy="42" r="0.8" fill="#ffe89e" opacity="0.6" class="qubit-particle"/>
                <circle cx="120" cy="42" r="0.8" fill="#ffe89e" opacity="0.6" class="qubit-particle"/>

                {{-- Floating data nodes (like MiMo HUD) --}}
                <circle cx="30" cy="102" r="2" fill="none" stroke="#f5d061" stroke-width="0.8" stroke-opacity="0.5"/>
                <circle cx="170" cy="102" r="2" fill="none" stroke="#f5d061" stroke-width="0.8" stroke-opacity="0.5"/>
                <line x1="32" y1="102" x2="38" y2="100" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.4"/>
                <line x1="168" y1="102" x2="162" y2="100" stroke="#f5d061" stroke-width="0.5" stroke-opacity="0.4"/>

                {{-- ======== EYES ======== --}}
                <g class="qubit-eyes-track">

                    {{-- ---- EYEBROWS ---- --}}
                    <g class="qubit-eyebrows" filter="url(#softGlow)">
                        <path class="qubit-brow-l" d="M64,74 Q75,68 86,72" fill="none" stroke="#ffe89e" stroke-width="2.2" stroke-linecap="round" stroke-opacity="0.85"/>
                        <path class="qubit-brow-r" d="M114,72 Q125,68 136,74" fill="none" stroke="#ffe89e" stroke-width="2.2" stroke-linecap="round" stroke-opacity="0.85"/>
                    </g>

                    {{-- ---- NORMAL EYES (blinkable) ---- --}}
                    <g class="qubit-eyes-normal" filter="url(#eyeGlow)">
                        {{-- Left eye --}}
                        <g class="qubit-eye-lid">
                            {{-- Outer glow ring --}}
                            <circle cx="78" cy="96" r="14" fill="url(#eyeOuter)" />
                            {{-- Eye socket dark --}}
                            <circle cx="78" cy="96" r="11" fill="#0d0a04" />
                            {{-- Iris --}}
                            <circle cx="78" cy="96" r="7.5" fill="url(#eyeIris)" />
                            {{-- Pupil --}}
                            <circle cx="78" cy="96" r="3.2" fill="#1a1200" />
                            {{-- Iris ring --}}
                            <circle cx="78" cy="96" r="7.5" fill="none" stroke="#f5d061" stroke-width="0.8" stroke-opacity="0.7"/>
                            {{-- Outer socket ring --}}
                            <circle cx="78" cy="96" r="11" fill="none" stroke="#d4af37" stroke-width="1.0" stroke-opacity="0.5"/>
                            {{-- Specular highlight --}}
                            <circle cx="74" cy="92" r="2.2" fill="#ffffff" opacity="0.9"/>
                            <circle cx="81" cy="99" r="1" fill="#ffffff" opacity="0.5"/>
                        </g>
                        {{-- Right eye --}}
                        <g class="qubit-eye-lid">
                            <circle cx="122" cy="96" r="14" fill="url(#eyeOuter)" />
                            <circle cx="122" cy="96" r="11" fill="#0d0a04" />
                            <circle cx="122" cy="96" r="7.5" fill="url(#eyeIris)" />
                            <circle cx="122" cy="96" r="3.2" fill="#1a1200" />
                            <circle cx="122" cy="96" r="7.5" fill="none" stroke="#f5d061" stroke-width="0.8" stroke-opacity="0.7"/>
                            <circle cx="122" cy="96" r="11" fill="none" stroke="#d4af37" stroke-width="1.0" stroke-opacity="0.5"/>
                            <circle cx="118" cy="92" r="2.2" fill="#ffffff" opacity="0.9"/>
                            <circle cx="125" cy="99" r="1" fill="#ffffff" opacity="0.5"/>
                        </g>
                    </g>

                    {{-- ---- HAPPY ^ ^ EYES ---- --}}
                    <g class="qubit-eyes-happy hidden" filter="url(#eyeGlow)">
                        <path d="M64,100 Q78,82 92,100" fill="#ffe89e" stroke="#f5d061" stroke-width="1.5"/>
                        <path d="M108,100 Q122,82 136,100" fill="#ffe89e" stroke="#f5d061" stroke-width="1.5"/>
                        {{-- shimmer on happy eyes --}}
                        <circle cx="78" cy="90" r="2.5" fill="#ffffff" opacity="0.7"/>
                        <circle cx="122" cy="90" r="2.5" fill="#ffffff" opacity="0.7"/>
                    </g>

                    {{-- ---- THINKING / BUSY NARROW EYES ---- --}}
                    <g class="qubit-eyes-thinking hidden" filter="url(#eyeGlow)">
                        <rect x="62" y="90" width="30" height="12" rx="6" fill="url(#eyeIris)"/>
                        <rect x="108" y="90" width="30" height="12" rx="6" fill="url(#eyeIris)"/>
                        <circle cx="72" cy="96" r="2.5" fill="#ffffff" opacity="0.85"/>
                        <circle cx="118" cy="96" r="2.5" fill="#ffffff" opacity="0.85"/>
                    </g>
                </g>

                {{-- ======== MOUTH GROUP ======== --}}
                <g filter="url(#softGlow)">
                    {{-- Idle gentle smile --}}
                    <path class="qubit-mouth-smile" d="M82,133 Q100,146 118,133" fill="none" stroke="#f5d061" stroke-width="2.8" stroke-linecap="round"/>
                    {{-- Happy open smile with glow fill --}}
                    <path class="qubit-mouth-happy hidden" d="M80,131 Q100,153 120,131 Q100,124 80,131 Z" fill="#f5d061" stroke="#ffe89e" stroke-width="1"/>
                    {{-- Speaking lip-sync shape --}}
                    <path class="qubit-mouth-talk hidden" d="M86,132 Q100,144 114,132 Q100,126 86,132 Z" fill="#ffe89e"/>
                    {{-- Listening wave --}}
                    <path class="qubit-mouth-wave hidden" d="M84,135 Q92,129 100,135 T116,135" fill="none" stroke="#f5d061" stroke-width="2.5" stroke-linecap="round"/>
                </g>

                {{-- ======== CHIN / LOWER FACE DETAIL ======== --}}
                {{-- Chin node --}}
                <circle cx="100" cy="168" r="1.8" fill="#f5d061" opacity="0.6" filter="url(#softGlow)"/>
                {{-- Philtrum (upper lip groove) --}}
                <path d="M96,122 Q100,128 104,122" fill="none" stroke="#d4af37" stroke-width="0.7" stroke-opacity="0.5" stroke-linecap="round"/>

                {{-- ======== TEMPLE / SIDE DATA LINES ======== --}}
                <line x1="38" y1="90" x2="50" y2="92" stroke="#f5d061" stroke-width="0.6" stroke-opacity="0.35"/>
                <line x1="38" y1="94" x2="48" y2="95" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.25"/>
                <line x1="162" y1="90" x2="150" y2="92" stroke="#f5d061" stroke-width="0.6" stroke-opacity="0.35"/>
                <line x1="162" y1="94" x2="152" y2="95" stroke="#f5d061" stroke-width="0.4" stroke-opacity="0.25"/>

                {{-- ======== TOP HEAD CROWN GLOW ======== --}}
                <ellipse cx="100" cy="40" rx="25" ry="8" fill="#f5d061" fill-opacity="0.08" filter="url(#softGlow)"/>
                <path d="M80,38 Q100,32 120,38" fill="none" stroke="url(#goldLine)" stroke-width="1.4" stroke-opacity="0.6" filter="url(#softGlow)"/>

                {{-- Crown node dots --}}
                <circle cx="100" cy="31" r="2" fill="#ffe89e" opacity="0.9" filter="url(#glow)"/>
                <circle cx="82" cy="37" r="1.3" fill="#f5d061" opacity="0.7"/>
                <circle cx="118" cy="37" r="1.3" fill="#f5d061" opacity="0.7"/>

            </g>{{-- /head-tilt --}}
        </g>{{-- /float --}}
    </svg>

    {{-- HUD status dot --}}
    <div class="qubit-status-dot pointer-events-none absolute bottom-1 right-1 w-2.5 h-2.5 rounded-full bg-[#f5d061] shadow-[0_0_6px_#f5d061]"></div>
</div>

<style>
/* ---- Float ---- */
@keyframes botFloat {
    0%,100% { transform: translateY(0px) rotate(0deg); }
    30%      { transform: translateY(-7px) rotate(.4deg); }
    70%      { transform: translateY(-4px) rotate(-.3deg); }
}
/* ---- Head tilts ---- */
@keyframes botSpeakNod {
    0%,100% { transform: rotate(0deg) translateY(0); }
    25%      { transform: rotate(-2deg) translateY(-1.5px); }
    65%      { transform: rotate(2.2deg) translateY(.5px); }
}
@keyframes botListenTilt {
    0%,100% { transform: rotate(-4.5deg) scale(1.02); }
    50%      { transform: rotate(-2deg) scale(1.03); }
}
@keyframes botThinkTilt {
    0%,100% { transform: rotate(3.5deg); }
    50%      { transform: rotate(5.5deg); }
}
/* ---- Scanline sweep ---- */
@keyframes scanSweep {
    0%   { top: 0%;   opacity: 0.9; }
    48%  { opacity: 0.5; }
    100% { top: 100%; opacity: 0; }
}
/* ---- HUD corner pulse ---- */
@keyframes cornerPulse {
    0%,100% { opacity: 0.8; }
    50%      { opacity: 0.3; }
}
/* ---- Particle float ---- */
@keyframes particleDrift {
    0%,100% { transform: translateY(0px) translateX(0px); opacity: .6; }
    33%      { transform: translateY(-3px) translateX(1px); opacity: 1; }
    66%      { transform: translateY(2px) translateX(-1px); opacity: .4; }
}
/* ---- Status dot pulse ---- */
@keyframes statusPulse {
    0%,100% { box-shadow: 0 0 6px #f5d061; opacity:1; }
    50%      { box-shadow: 0 0 14px #ffe89e; opacity:0.6; }
}
/* ---- Wave mouth ---- */
@keyframes botWave {
    0%,100% { transform: scaleY(.7); }
    50%      { transform: scaleY(1.4); }
}

/* Apply */
.qubit-bot-float            { animation: botFloat 3.6s ease-in-out infinite; }
.qubit-scanline             { animation: scanSweep 3s linear infinite; }
.qubit-scan-corner          { animation: cornerPulse 2.2s ease-in-out infinite; }
.qubit-particle             { animation: particleDrift 4s ease-in-out infinite; }
.qubit-particle:nth-child(2){ animation-delay: .6s; }
.qubit-particle:nth-child(3){ animation-delay: 1.2s; }
.qubit-particle:nth-child(4){ animation-delay: 1.8s; }
.qubit-particle:nth-child(5){ animation-delay: 2.4s; }
.qubit-status-dot           { animation: statusPulse 1.6s ease-in-out infinite; }
.qubit-mouth-wave           { animation: botWave .75s ease-in-out infinite; transform-box:fill-box; transform-origin:center; }

/* Head transforms */
.qubit-head-tilt {
    transform-box: fill-box;
    transform-origin: center 55%;
    transition: transform .35s cubic-bezier(.22,1,.36,1);
}
.qubit-eyes-track {
    transition: transform .22s cubic-bezier(.22,1,.36,1);
}
/* Eye blink */
.qubit-eye-lid {
    transform-box: fill-box;
    transform-origin: center;
    transition: transform .08s ease-in-out;
}
.qubit-eye-lid.is-blinking { transform: scaleY(0.06); }
/* Brows */
.qubit-brow-l, .qubit-brow-r {
    transform-box: fill-box;
    transform-origin: center;
    transition: transform .28s ease;
}
/* Lip sync */
.qubit-mouth-talk {
    transform-box: fill-box;
    transform-origin: center;
    transition: d .09s ease, transform .09s ease;
}

/* ---- Mood states ---- */
.qubit-robot-wrap[data-mood="speaking"] .qubit-head-tilt { animation: botSpeakNod 1.3s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="speaking"] .qubit-brow-l   { transform: translateY(-3px) rotate(-5deg); }
.qubit-robot-wrap[data-mood="speaking"] .qubit-brow-r   { transform: translateY(-3px) rotate(5deg); }

.qubit-robot-wrap[data-mood="listening"] .qubit-head-tilt { animation: botListenTilt 2.2s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="listening"] .qubit-brow-l    { transform: translateY(-4px) rotate(-7deg); }
.qubit-robot-wrap[data-mood="listening"] .qubit-brow-r    { transform: translateY(-4px) rotate(7deg); }

.qubit-robot-wrap[data-mood="busy"] .qubit-head-tilt { animation: botThinkTilt 2.4s ease-in-out infinite; }
.qubit-robot-wrap[data-mood="busy"] .qubit-brow-l    { transform: translateY(2px) rotate(9deg); }
.qubit-robot-wrap[data-mood="busy"] .qubit-brow-r    { transform: translateY(-2px) rotate(-6deg); }

.qubit-robot-wrap[data-mood="happy"] .qubit-brow-l  { transform: translateY(-4px) rotate(-8deg); }
.qubit-robot-wrap[data-mood="happy"] .qubit-brow-r  { transform: translateY(-4px) rotate(8deg); }

/* Hover speedup float */
.qubit-robot-wrap:hover .qubit-bot-float { animation-duration: 2s; }

/* Pet heart */
.qubit-robot-wrap.pet-active .qubit-pet-heart {
    opacity: 1;
    transform: translateY(-16px) scale(1.3);
}

/* HUD ring subtle rotation */
.qubit-ring-outer { animation: spin 18s linear infinite; }
.qubit-ring-inner { animation: spin 10s linear infinite reverse; }
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>

<script>
if (!window._qubitRobotInitialized) {
    window._qubitRobotInitialized = true;
    window._qubitCurrentMood = 'idle';
    window._qubitLastMouseAt = 0;

    /* ---- Mouse eye tracking ---- */
    window.addEventListener('mousemove', (e) => {
        window._qubitLastMouseAt = Date.now();
        const dx = (e.clientX / window.innerWidth  - 0.5) * 11;
        const dy = (e.clientY / window.innerHeight - 0.5) * 7;
        document.querySelectorAll('.qubit-eyes-track').forEach(el => {
            el.style.transform = `translate(${dx.toFixed(1)}px,${dy.toFixed(1)}px)`;
        });
    });

    /* ---- Natural blink (with occasional double-blink) ---- */
    function scheduleNaturalBlink() {
        const delay = 2000 + Math.random() * 3500;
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

    /* ---- Idle eye glances ---- */
    setInterval(() => {
        if (Date.now() - window._qubitLastMouseAt < 2500) return;
        const mood = window._qubitCurrentMood;
        let gx = 0, gy = 0;
        if (mood === 'busy')      { gx = (Math.random() > .5 ? 5 : -5); gy = -3; }
        else if (mood === 'listening') { gx = (Math.random()-.5)*3; gy = -1; }
        else if (mood === 'speaking')  { gx = (Math.random()-.5)*5; gy = (Math.random()-.5)*3; }
        else {
            const spots = [[0,0],[5,-1],[-5,-1],[0,2],[3,1],[-3,0]];
            [gx, gy] = spots[Math.floor(Math.random()*spots.length)];
        }
        document.querySelectorAll('.qubit-eyes-track').forEach(el => {
            el.style.transform = `translate(${gx.toFixed(1)}px,${gy.toFixed(1)}px)`;
        });
    }, 1900);

    /* ---- Lip-sync shapes while speaking ---- */
    const talkShapes = [
        'M86,132 Q100,144 114,132 Q100,126 86,132 Z',
        'M88,131 Q100,148 112,131 Q100,124 88,131 Z',
        'M85,133 Q100,140 115,133 Q100,128 85,133 Z',
        'M90,131 Q100,146 110,131 Q100,125 90,131 Z',
        'M87,132 Q100,143 113,132 Q100,127 87,132 Z',
    ];
    setInterval(() => {
        if (window._qubitCurrentMood !== 'speaking') return;
        const d = talkShapes[Math.floor(Math.random()*talkShapes.length)];
        document.querySelectorAll('.qubit-mouth-talk').forEach(el => el.setAttribute('d', d));
    }, 125);

    /* ---- Mood switcher ---- */
    window.setQubitRobotMood = function(mood) {
        window._qubitCurrentMood = mood || 'idle';
        document.querySelectorAll('.qubit-robot-wrap').forEach(wrap => {
            wrap.setAttribute('data-mood', window._qubitCurrentMood);
        });
        document.querySelectorAll('.qubit-robot-svg').forEach(svg => {
            const normalEyes  = svg.querySelector('.qubit-eyes-normal');
            const happyEyes   = svg.querySelector('.qubit-eyes-happy');
            const thinkEyes   = svg.querySelector('.qubit-eyes-thinking');
            const mSmile = svg.querySelector('.qubit-mouth-smile');
            const mHappy = svg.querySelector('.qubit-mouth-happy');
            const mTalk  = svg.querySelector('.qubit-mouth-talk');
            const mWave  = svg.querySelector('.qubit-mouth-wave');

            [normalEyes,happyEyes,thinkEyes,mSmile,mHappy,mTalk,mWave]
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

    /* ---- Pet click reaction ---- */
    window.petQubitRobot = function(wrap) {
        wrap.classList.add('pet-active');
        window.setQubitRobotMood('happy');
        const msgs = [
            'Hehe! Ami tomar friend Q.U.B.I.T., bol ki help lagbe! 💛',
            'Ready achi Boss! Ajke ki kaj korbo? 🤖✨',
            'Hi! Tomar sob task ami dekhe rakhchi! 💛',
        ];
        if (typeof showToast === 'function')
            showToast(msgs[Math.floor(Math.random()*msgs.length)], 'info');
        clearTimeout(window._petTimer);
        window._petTimer = setTimeout(() => {
            wrap.classList.remove('pet-active');
            window.setQubitRobotMood('idle');
        }, 2200);
    };
}
</script>
