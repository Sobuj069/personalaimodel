{{-- Q.U.B.I.T. 24K GOLD 3D HOLOGRAPHIC COMPANION — FULL LIVE EXPRESSIONS & WEBGL 3D ENGINE --}}
@php
    $robotSize = $size ?? 'md'; // 'sm' | 'md' | 'lg'
    $frameDim = match ($robotSize) {
        'sm' => 'w-20 h-20',
        'lg' => 'w-56 h-56',
        default => 'w-40 h-40',
    };
@endphp

<div class="qubit-robot-shell inline-flex flex-col items-center">
    <div class="qubit-robot-wrap relative inline-flex items-center justify-center cursor-pointer select-none group {{ $frameDim }}"
         data-mood="idle"
         data-size="{{ $robotSize }}"
         data-tex-idle="{{ asset('images/qubit-hologram.jpg') }}"
         data-tex-blink="{{ asset('images/qubit-hologram-blink.jpg') }}"
         data-tex-speak="{{ asset('images/qubit-hologram-speaking.jpg') }}"
         onclick="if (typeof window.petQubitRobot === 'function') window.petQubitRobot(this)"
         title="Click to say hi to Q.U.B.I.T.!">

        {{-- Ambient Volumetric Gold Back-Glow --}}
        <div class="qubit-holo-aura pointer-events-none absolute inset-3 rounded-full"></div>

        {{-- MiMo-Style Sleek Chamfered Octagonal HUD Frame --}}
        <svg viewBox="0 0 220 220" class="qubit-hud-frame pointer-events-none absolute inset-0 w-full h-full z-20" xmlns="http://www.w3.org/2000/svg">
            {{-- Outer Thin Octagonal Bracket Segments --}}
            <g fill="none" stroke="#f5d061" stroke-linecap="round">
                <path d="M20,74 L20,50 L50,20 L84,20" stroke-width="1.2" stroke-opacity="0.56" />
                <path d="M136,20 L170,20 L200,50 L200,74" stroke-width="1.2" stroke-opacity="0.56" />
                <path d="M200,146 L200,170 L170,200 L136,200" stroke-width="1.2" stroke-opacity="0.56" />
                <path d="M84,200 L50,200 L20,170 L20,146" stroke-width="1.2" stroke-opacity="0.56" />
                <line x1="100" y1="14" x2="120" y2="14" stroke-width="1.3" stroke-opacity="0.7" />
                <line x1="100" y1="206" x2="120" y2="206" stroke-width="1.3" stroke-opacity="0.7" />
            </g>

            {{-- Faint Inner Octagon Wireframe --}}
            <polygon points="54,26 166,26 194,54 194,166 166,194 54,194 26,166 26,54"
                     fill="none" stroke="#d4af37" stroke-width="0.6" stroke-opacity="0.2" />

            {{-- Active Mood Rotating Energy Ring --}}
            <circle cx="110" cy="110" r="89" fill="none" stroke="#ffe594" stroke-width="1"
                    stroke-dasharray="16 18 4 18" stroke-opacity="0" class="qubit-active-ring" />

            {{-- Acoustic Listening Pulse Ring --}}
            <circle cx="110" cy="110" r="76" fill="none" stroke="#f5d061" stroke-width="0.9"
                    stroke-opacity="0" class="qubit-listen-ring" />
        </svg>

        {{-- Floating Sparkle Heart on Pet / Happy --}}
        <div class="qubit-pet-heart pointer-events-none absolute -top-2 right-1 text-base opacity-0 transition-all duration-500 z-30">✨💛</div>

        {{-- 3D Perspective Projection Stage --}}
        <div class="qubit-holo-stage relative w-[90%] h-[90%] flex items-center justify-center z-10">
            <div class="qubit-holo-tilt relative w-full h-full flex items-center justify-center">
                {{-- WebGL 3D Depth-Parallax & Real-Time Facial Expression Canvas --}}
                <canvas class="qubit-holo-gl w-full h-full pointer-events-none select-none"></canvas>

                {{-- Automatic Graceful Fallback Stack (Shown only if WebGL unavailable) --}}
                <div class="qubit-holo-fallback hidden absolute inset-0 pointer-events-none select-none">
                    <img src="{{ asset('images/qubit-hologram.jpg') }}" alt="Q.U.B.I.T." class="qubit-fb-idle absolute inset-0 w-full h-full object-contain" />
                    <img src="{{ asset('images/qubit-hologram-blink.jpg') }}" alt="" class="qubit-fb-blink absolute inset-0 w-full h-full object-contain opacity-0 transition-opacity duration-75" />
                    <img src="{{ asset('images/qubit-hologram-speaking.jpg') }}" alt="" class="qubit-fb-speak absolute inset-0 w-full h-full object-contain opacity-0 transition-opacity duration-100" />
                </div>
            </div>
        </div>

        {{-- Real-Time Floating Gold Neural Stardust Canvas --}}
        <canvas class="qubit-holo-particles pointer-events-none absolute inset-0 w-full h-full z-20"></canvas>
    </div>

    @if($robotSize === 'lg')
        {{-- Interactive User-Friendly Expression Bar (Click any mood to preview or see live state) --}}
        <div class="qubit-mood-dock talk-hide flex items-center justify-center gap-1 mt-1.5" title="Q.U.B.I.T. Live Expressions">
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('happy')" data-mood-btn="happy"
                    class="qubit-mood-pill" title="Happy Smile">😊</button>
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('speaking')" data-mood-btn="speaking"
                    class="qubit-mood-pill" title="Speaking Lip-Sync">🗣️</button>
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('listening')" data-mood-btn="listening"
                    class="qubit-mood-pill" title="Attentive Listening">👂</button>
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('busy')" data-mood-btn="busy"
                    class="qubit-mood-pill" title="Deep Thinking">🤔</button>
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('wink')" data-mood-btn="wink"
                    class="qubit-mood-pill" title="Playful Wink">😉</button>
            <button type="button" onclick="window.previewQubitMood && window.previewQubitMood('surprised')" data-mood-btn="surprised"
                    class="qubit-mood-pill" title="Surprised / Alert">😮</button>
        </div>
    @endif
</div>

<style>
    .qubit-robot-wrap {
        perspective: 860px;
    }

    .qubit-holo-aura {
        background: radial-gradient(circle at 50% 46%,
            rgba(255, 224, 130, 0.24) 0%,
            rgba(212, 175, 55, 0.11) 42%,
            rgba(180, 132, 27, 0.03) 68%,
            transparent 78%);
        filter: blur(12px);
        animation: holoAuraBreathe 4.4s ease-in-out infinite;
        transition: opacity 0.35s ease, transform 0.35s ease;
    }

    .qubit-holo-stage {
        transform-style: preserve-3d;
        animation: holoFloat 4.2s ease-in-out infinite;
    }

    .qubit-holo-tilt {
        transform-style: preserve-3d;
        transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: transform;
    }

    .qubit-holo-gl {
        display: block;
        filter: drop-shadow(0 0 16px rgba(245, 208, 97, 0.36));
        transition: filter 0.3s ease, transform 0.35s ease;
        transform: translateZ(16px);
    }

    .qubit-holo-fallback img {
        mix-blend-mode: screen;
        -webkit-mask-image: radial-gradient(ellipse 68% 72% at 50% 48%, #000 58%, rgba(0, 0, 0, 0.7) 78%, transparent 100%);
        mask-image: radial-gradient(ellipse 68% 72% at 50% 48%, #000 58%, rgba(0, 0, 0, 0.7) 78%, transparent 100%);
    }

    .qubit-active-ring,
    .qubit-listen-ring {
        transform-origin: 110px 110px;
        transition: stroke-opacity 0.35s ease;
    }

    /* Interactive Expression Pills */
    .qubit-mood-pill {
        width: 26px;
        height: 22px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        line-height: 1;
        border-radius: 6px;
        border: 1px solid rgba(212, 175, 55, 0.24);
        background: rgba(14, 11, 5, 0.65);
        opacity: 0.68;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .qubit-mood-pill:hover,
    .qubit-mood-pill.is-active {
        opacity: 1;
        border-color: rgba(245, 208, 97, 0.85);
        background: rgba(212, 175, 55, 0.18);
        box-shadow: 0 0 10px rgba(245, 208, 97, 0.35);
        transform: translateY(-1px) scale(1.08);
    }

    @keyframes holoFloat {
        0%, 100% { transform: translateY(0px) scale(1); }
        50%      { transform: translateY(-4px) scale(1.016); }
    }
    @keyframes holoAuraBreathe {
        0%, 100% { opacity: 0.72; transform: scale(0.96); }
        50%      { opacity: 1;    transform: scale(1.06); }
    }
    @keyframes holoSpin {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }
    @keyframes holoSpeakNod {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        25%      { transform: translateY(-3px) rotate(-1.4deg); }
        70%      { transform: translateY(-1px) rotate(1.5deg); }
    }
    @keyframes holoErrorShake {
        0%, 100% { transform: translateX(0px) rotate(0deg); }
        20%      { transform: translateX(-3px) rotate(-2deg); }
        45%      { transform: translateX(3px) rotate(2deg); }
        70%      { transform: translateX(-2px) rotate(-1deg); }
    }
    @keyframes holoListenPulse {
        0%   { transform: scale(0.92); stroke-opacity: 0.7; }
        100% { transform: scale(1.16); stroke-opacity: 0; }
    }

    /* Mood-Driven Motion & Aura */
    .qubit-robot-wrap[data-mood="speaking"] .qubit-holo-stage { animation: holoSpeakNod 1.35s ease-in-out infinite; }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-holo-gl    { filter: drop-shadow(0 0 22px rgba(255, 224, 130, 0.56)); }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-active-ring { stroke-opacity: 0.65; animation: holoSpin 6.5s linear infinite; }

    .qubit-robot-wrap[data-mood="listening"] .qubit-holo-gl    { transform: translateZ(24px) scale(1.035); filter: drop-shadow(0 0 24px rgba(255, 229, 148, 0.62)); }
    .qubit-robot-wrap[data-mood="listening"] .qubit-active-ring { stroke-opacity: 0.72; animation: holoSpin 4.8s linear infinite reverse; }
    .qubit-robot-wrap[data-mood="listening"] .qubit-listen-ring { animation: holoListenPulse 1.6s ease-out infinite; }

    .qubit-robot-wrap[data-mood="busy"] .qubit-active-ring { stroke-opacity: 0.65; animation: holoSpin 2.8s linear infinite; }

    .qubit-robot-wrap[data-mood="happy"] .qubit-holo-gl,
    .qubit-robot-wrap[data-mood="wink"] .qubit-holo-gl,
    .qubit-robot-wrap.pet-active .qubit-holo-gl {
        transform: translateZ(24px) scale(1.035);
        filter: drop-shadow(0 0 26px rgba(255, 232, 158, 0.72));
    }

    .qubit-robot-wrap[data-mood="surprised"] .qubit-holo-gl {
        transform: translateZ(28px) scale(1.05);
        filter: drop-shadow(0 0 28px rgba(255, 240, 175, 0.78));
    }

    .qubit-robot-wrap[data-mood="error"] .qubit-holo-stage { animation: holoErrorShake 0.55s ease-in-out 2; }
    .qubit-robot-wrap[data-mood="error"] .qubit-holo-gl    { filter: drop-shadow(0 0 18px rgba(248, 113, 113, 0.45)); }

    .qubit-robot-wrap.pet-active .qubit-pet-heart,
    .qubit-robot-wrap[data-mood="happy"] .qubit-pet-heart,
    .qubit-robot-wrap[data-mood="wink"] .qubit-pet-heart {
        opacity: 1;
        transform: translateY(-14px) scale(1.2);
    }
</style>

<script>
    if (!window._qubitRobotInitialized) {
        window._qubitRobotInitialized = true;
        window._qubitCurrentMood = 'idle';
        window._qubitLastMouseAt = 0;
        window._qubitMouseNorm = { x: 0, y: 0 };

        // Shared facial expression state (smoothly interpolated at 60 FPS)
        const exprState = {
            blinkL: 0, blinkR: 0, targetBlinkL: 0, targetBlinkR: 0,
            talk: 0, targetTalk: 0,
            smile: 0.14, targetSmile: 0.14,
            brow: 0, targetBrow: 0,
            eyeWide: 0, targetEyeWide: 0,
            glow: 0, targetGlow: 0,
            gazeX: 0, gazeY: 0, targetGazeX: 0, targetGazeY: 0,
            parX: 0, parY: 0, targetParX: 0, targetParY: 0,
            autoGazeX: 0, autoGazeY: 0,
            autoParX: 0, autoParY: 0,
        };

        // Mouse tracking -> 3D Parallax + Real Eye Gaze Tracking
        window.addEventListener('mousemove', (e) => {
            window._qubitLastMouseAt = Date.now();
            const nx = Math.max(-1, Math.min(1, (e.clientX / window.innerWidth - 0.5) * 2));
            const ny = Math.max(-1, Math.min(1, (e.clientY / window.innerHeight - 0.5) * 2));
            window._qubitMouseNorm.x = nx;
            window._qubitMouseNorm.y = ny;

            const rotY = (nx * 14).toFixed(2);
            const rotX = (-ny * 10).toFixed(2);
            document.querySelectorAll('.qubit-holo-tilt').forEach(el => {
                el.style.transform = `rotateX(${rotX}deg) rotateY(${rotY}deg)`;
            });
        });

        // Autonomous Lifelike Eye Glances & Micro 3D Head Posture when Mouse is Idle
        setInterval(() => {
            const mood = window._qubitCurrentMood;
            if (mood === 'busy') {
                exprState.autoGazeX = Math.random() > 0.5 ? 0.72 : -0.72;
                exprState.autoGazeY = -0.58;
                exprState.autoParX = exprState.autoGazeX * 0.55;
                exprState.autoParY = -0.35;
            } else if (mood === 'listening') {
                exprState.autoGazeX = (Math.random() - 0.5) * 0.25;
                exprState.autoGazeY = -0.08;
                exprState.autoParX = -0.25;
                exprState.autoParY = 0.12;
            } else if (mood === 'speaking') {
                exprState.autoGazeX = (Math.random() - 0.5) * 0.45;
                exprState.autoGazeY = (Math.random() - 0.5) * 0.25;
                exprState.autoParX = (Math.random() - 0.5) * 0.45;
                exprState.autoParY = (Math.random() - 0.5) * 0.28;
            } else {
                const spots = [[0, 0], [0.45, -0.15], [-0.45, -0.15], [0, 0.22], [0.3, 0.15], [-0.3, 0.05]];
                const pick = spots[Math.floor(Math.random() * spots.length)];
                exprState.autoGazeX = pick[0];
                exprState.autoGazeY = pick[1];
                exprState.autoParX = pick[0] * 0.65;
                exprState.autoParY = pick[1] * 0.65;
            }

            if (Date.now() - window._qubitLastMouseAt >= 2600) {
                const rotY = (exprState.autoParX * 11).toFixed(1);
                const rotX = (-exprState.autoParY * 8).toFixed(1);
                document.querySelectorAll('.qubit-holo-tilt').forEach(el => {
                    el.style.transform = `rotateX(${rotX}deg) rotateY(${rotY}deg)`;
                });
            }
        }, 1900);

        // Natural Randomized Blinking & Occasional Double-Blink
        let isBlinkingNow = false;
        function scheduleNaturalBlink() {
            const delay = 2200 + Math.random() * 3400;
            setTimeout(() => {
                if (window._qubitCurrentMood !== 'wink') {
                    isBlinkingNow = true;
                    document.querySelectorAll('.qubit-fb-blink').forEach(el => el.style.opacity = '1');
                    setTimeout(() => {
                        isBlinkingNow = false;
                        document.querySelectorAll('.qubit-fb-blink').forEach(el => el.style.opacity = '0');
                        if (Math.random() < 0.24 && window._qubitCurrentMood !== 'wink') {
                            setTimeout(() => {
                                isBlinkingNow = true;
                                document.querySelectorAll('.qubit-fb-blink').forEach(el => el.style.opacity = '1');
                                setTimeout(() => {
                                    isBlinkingNow = false;
                                    document.querySelectorAll('.qubit-fb-blink').forEach(el => el.style.opacity = '0');
                                }, 95);
                            }, 145);
                        }
                    }, 115);
                }
                scheduleNaturalBlink();
            }, delay);
        }
        scheduleNaturalBlink();

        // Real-Time Human Speech Lip-Sync Engine:
        // 1) Live Web Audio API RMS energy when MP3/WAV voice plays
        // 2) Word-boundary syllable bursts when browser SpeechSynthesis speaks
        // 3) Natural human phrase cadence with realistic breath pauses when previewing
        let speechSyllable = 0;
        let speechBreathUntil = 0;
        window._qubitAudioEnergy = 0;
        window._qubitAudioEnergyAt = 0;
        window._qubitWordPulse = 0;
        window._qubitWordPulseAt = 0;
        window._qubitSpeechTone = 'warm'; // 'warm' | 'cheerful' | 'empathetic'

        window.setQubitAudioEnergy = function (level) {
            window._qubitAudioEnergy = Math.max(0, Math.min(1, Number(level) || 0));
            window._qubitAudioEnergyAt = Date.now();
        };

        window.pulseQubitSpeechWord = function (strength = 0.85) {
            window._qubitWordPulse = Math.max(0.35, Math.min(1, strength));
            window._qubitWordPulseAt = Date.now();
        };

        window.setQubitSpeechTone = function (tone) {
            window._qubitSpeechTone = tone || 'warm';
        };

        // Fallback human speech phrase rhythm (with natural pauses between clauses)
        setInterval(() => {
            if (window._qubitCurrentMood !== 'speaking') {
                speechSyllable = 0;
                document.querySelectorAll('.qubit-fb-speak').forEach(el => el.style.opacity = '0');
                return;
            }
            const now = Date.now();
            // If real audio analyser is feeding live energy, skip synthetic cadence
            if (now - window._qubitAudioEnergyAt < 250) {
                speechSyllable = window._qubitAudioEnergy;
            } else if (now - window._qubitWordPulseAt < 280) {
                // Decay smoothly after each spoken word boundary
                const age = (now - window._qubitWordPulseAt) / 280;
                speechSyllable = window._qubitWordPulse * (1 - age * 0.85);
            } else {
                // Organic human phrase rhythm with natural short breath pauses
                if (now < speechBreathUntil) {
                    speechSyllable = 0.02;
                } else if (Math.random() < 0.14) {
                    speechBreathUntil = now + 260 + Math.random() * 260;
                    speechSyllable = 0.04;
                } else {
                    const levels = [0.08, 0.34, 0.62, 0.88, 0.52, 0.22, 0.94, 0.14];
                    speechSyllable = levels[Math.floor(Math.random() * levels.length)];
                }
            }

            document.querySelectorAll('.qubit-fb-speak').forEach(el => {
                el.style.opacity = speechSyllable > 0.28 ? String(Math.min(1, speechSyllable)) : '0';
            });
        }, 90);

        // Compute Target Facial Parameters From Current Mood
        function updateExpressionTargets(nowSec) {
            const mood = window._qubitCurrentMood || 'idle';
            const mouseFresh = (Date.now() - window._qubitLastMouseAt) < 2600;

            exprState.targetParX = mouseFresh ? window._qubitMouseNorm.x : exprState.autoParX;
            exprState.targetParY = mouseFresh ? window._qubitMouseNorm.y : exprState.autoParY;
            exprState.targetGazeX = (mood === 'busy') ? exprState.autoGazeX : (mouseFresh ? window._qubitMouseNorm.x * 0.78 : exprState.autoGazeX);
            exprState.targetGazeY = (mood === 'busy') ? exprState.autoGazeY : (mouseFresh ? window._qubitMouseNorm.y * 0.65 : exprState.autoGazeY);

            let baseBlinkL = 0, baseBlinkR = 0;
            let talk = 0, smile = 0.16, brow = 0.05, eyeWide = 0.0, glow = 0.08;

            if (mood === 'happy') {
                smile = 0.98;
                brow = 0.42;
                baseBlinkL = 0.22;
                baseBlinkR = 0.22;
                talk = 0.22;
                eyeWide = -0.15;
                glow = 0.42;
            } else if (mood === 'wink') {
                smile = 0.95;
                brow = 0.38;
                baseBlinkL = 1.0;
                baseBlinkR = 0.16;
                talk = 0.14;
                eyeWide = 0.12;
                glow = 0.45;
            } else if (mood === 'speaking') {
                const nowMs = Date.now();
                const liveLevel = (nowMs - window._qubitAudioEnergyAt < 250)
                    ? window._qubitAudioEnergy
                    : speechSyllable;
                const tone = window._qubitSpeechTone || 'warm';

                talk = liveLevel;
                if (tone === 'cheerful') {
                    smile = 0.64 + liveLevel * 0.18 + Math.sin(nowSec * 2.2) * 0.08;
                    brow = 0.26 + liveLevel * 0.40;
                    eyeWide = 0.12;
                } else if (tone === 'empathetic') {
                    smile = 0.05;
                    brow = -0.24 + liveLevel * 0.22;
                    eyeWide = 0.08;
                } else {
                    // Warm natural face-to-face human conversation
                    smile = 0.32 + Math.sin(nowSec * 1.9) * 0.10 + liveLevel * 0.10;
                    brow = 0.16 + liveLevel * 0.42 + Math.sin(nowSec * 2.6) * 0.10;
                    eyeWide = 0.14 + liveLevel * 0.12;
                }
                // Subtle human head emphasis nod & expressive 3D posture while speaking
                if (!mouseFresh) {
                    exprState.targetParX = Math.sin(nowSec * 1.15) * 0.32 + exprState.autoParX * 0.35;
                    exprState.targetParY = Math.sin(nowSec * 2.1) * 0.18 - liveLevel * 0.24;
                    exprState.targetGazeX = Math.sin(nowSec * 0.85) * 0.22;
                    exprState.targetGazeY = -0.05 + Math.sin(nowSec * 1.4) * 0.08;
                }
                glow = 0.20 + liveLevel * 0.26;
            } else if (mood === 'listening') {
                smile = 0.36;
                brow = 0.72;
                eyeWide = 0.48;
                talk = 0.0;
                glow = 0.34 + Math.sin(nowSec * 3.8) * 0.1;
            } else if (mood === 'busy') {
                smile = -0.22;
                brow = -0.78;
                eyeWide = -0.24;
                talk = 0.0;
                glow = 0.22 + Math.sin(nowSec * 5.0) * 0.1;
            } else if (mood === 'surprised') {
                smile = 0.15;
                brow = 1.0;
                eyeWide = 0.72;
                talk = 0.56;
                glow = 0.48;
            } else if (mood === 'error') {
                smile = -0.35;
                brow = -0.62;
                eyeWide = -0.12;
                talk = 0.0;
                glow = 0.05;
            } else {
                // Idle: gentle living breathing micro-expressions
                smile = 0.18 + Math.sin(nowSec * 0.9) * 0.06;
                brow = 0.04 + Math.sin(nowSec * 0.7) * 0.05;
                glow = 0.08 + Math.sin(nowSec * 1.4) * 0.04;
            }

            exprState.targetBlinkL = isBlinkingNow ? 1.0 : baseBlinkL;
            exprState.targetBlinkR = isBlinkingNow ? 1.0 : baseBlinkR;
            exprState.targetTalk = talk;
            exprState.targetSmile = smile;
            exprState.targetBrow = brow;
            exprState.targetEyeWide = eyeWide;
            exprState.targetGlow = glow;

            // Smooth exponential damping
            const lerp = (a, b, t) => a + (b - a) * t;
            exprState.blinkL  = lerp(exprState.blinkL,  exprState.targetBlinkL,  0.42);
            exprState.blinkR  = lerp(exprState.blinkR,  exprState.targetBlinkR,  0.42);
            exprState.talk    = lerp(exprState.talk,    exprState.targetTalk,    0.36);
            exprState.smile   = lerp(exprState.smile,   exprState.targetSmile,   0.14);
            exprState.brow    = lerp(exprState.brow,    exprState.targetBrow,    0.16);
            exprState.eyeWide = lerp(exprState.eyeWide, exprState.targetEyeWide, 0.16);
            exprState.glow    = lerp(exprState.glow,    exprState.targetGlow,    0.14);
            exprState.gazeX   = lerp(exprState.gazeX,   exprState.targetGazeX,   0.12);
            exprState.gazeY   = lerp(exprState.gazeY,   exprState.targetGazeY,   0.12);
            exprState.parX    = lerp(exprState.parX,    exprState.targetParX,    0.10);
            exprState.parY    = lerp(exprState.parY,    exprState.targetParY,    0.10);
        }

        // WebGL 3D Hologram Facial Rigging & 2.5D Volumetric Depth Shader
        const VERT_SRC = `
            attribute vec2 aPos;
            varying vec2 vUv;
            void main() {
                vUv = vec2(aPos.x * 0.5 + 0.5, 0.5 - aPos.y * 0.5);
                gl_Position = vec4(aPos, 0.0, 1.0);
            }
        `;

        const FRAG_SRC = `
            precision mediump float;
            varying vec2 vUv;
            uniform sampler2D uTexIdle;
            uniform sampler2D uTexBlink;
            uniform sampler2D uTexSpeak;
            uniform float uTime;
            uniform vec2 uParallax;
            uniform vec2 uGaze;
            uniform float uBlinkL;
            uniform float uBlinkR;
            uniform float uTalk;
            uniform float uSmile;
            uniform float uBrow;
            uniform float uEyeWide;
            uniform float uGlow;

            float gauss(vec2 p, vec2 c, vec2 r) {
                vec2 d = (p - c) / r;
                return exp(-dot(d, d));
            }

            void main() {
                vec2 uv = vUv;

                // 1. True 2.5D Volumetric Depth Parallax (Sculpted 3D Relief)
                vec3 dSample = texture2D(uTexIdle, uv).rgb;
                float rawLuma = dot(dSample, vec3(0.299, 0.587, 0.114));
                float faceDome = gauss(uv, vec2(0.50, 0.44), vec2(0.26, 0.30));
                float depth = clamp(rawLuma * 0.68 + faceDome * 0.52, 0.0, 1.0);
                uv -= uParallax * (depth - 0.32) * 0.024;

                // 2. Real Eye Gaze Tracking (Pupils follow cursor / glance thoughtfully)
                float irisL = gauss(uv, vec2(0.4036, 0.3828), vec2(0.028, 0.019));
                float irisR = gauss(uv, vec2(0.5965, 0.3833), vec2(0.028, 0.019));
                float irisMask = clamp(irisL + irisR, 0.0, 1.0);
                uv -= uGaze * irisMask * 0.012;

                // 3. Eye Widening / Smiling Squint
                float eyeSocL = gauss(uv, vec2(0.4036, 0.3828), vec2(0.055, 0.036));
                float eyeSocR = gauss(uv, vec2(0.5965, 0.3833), vec2(0.055, 0.036));
                float eyeSoc = clamp(eyeSocL + eyeSocR, 0.0, 1.0);
                uv.y -= (uv.y - 0.383) * eyeSoc * uEyeWide * 0.22;

                // 4. Expressive Eyebrow Lift & Thoughtful Furrow
                float browL = gauss(uv, vec2(0.404, 0.326), vec2(0.072, 0.030));
                float browR = gauss(uv, vec2(0.596, 0.326), vec2(0.072, 0.030));
                float innerBrowL = gauss(uv, vec2(0.452, 0.335), vec2(0.042, 0.028));
                float innerBrowR = gauss(uv, vec2(0.548, 0.335), vec2(0.042, 0.028));
                if (uBrow >= 0.0) {
                    uv.y += uBrow * (browL + browR) * 0.020;
                } else {
                    uv.y += uBrow * (innerBrowL + innerBrowR) * 0.022;
                    uv.x += (0.5 - uv.x) * (innerBrowL + innerBrowR) * (-uBrow) * 0.14;
                }

                // 5. Warm Genuine Smile / Pensive Mouth Corner & Cheek Morph
                float mCornerL = gauss(uv, vec2(0.432, 0.556), vec2(0.048, 0.038));
                float mCornerR = gauss(uv, vec2(0.568, 0.556), vec2(0.048, 0.038));
                float mCorners = clamp(mCornerL + mCornerR, 0.0, 1.0);
                float cheekL = gauss(uv, vec2(0.382, 0.466), vec2(0.072, 0.060));
                float cheekR = gauss(uv, vec2(0.618, 0.466), vec2(0.072, 0.060));
                uv.y += uSmile * mCorners * 0.024;
                uv.x -= (uv.x - 0.5) * mCorners * max(uSmile, 0.0) * 0.11;
                uv.y += max(uSmile, 0.0) * (cheekL + cheekR) * 0.014;

                // Subtle speaking jaw resonance
                float jawMask = gauss(uv, vec2(0.500, 0.595), vec2(0.085, 0.055));
                uv.y -= uTalk * jawMask * 0.008;

                // 6. Sample & Blend Photorealistic Keyframes (Idle + Independent L/R Blink + Live Lip-Sync)
                vec3 colIdle  = texture2D(uTexIdle,  uv).rgb;
                vec3 colBlink = texture2D(uTexBlink, uv).rgb;
                vec3 colSpeak = texture2D(uTexSpeak, uv).rgb;

                float eyeAreaL  = smoothstep(0.145, 0.045, length((uv - vec2(0.404, 0.383)) / vec2(1.15, 0.85)));
                float eyeAreaR  = smoothstep(0.145, 0.045, length((uv - vec2(0.596, 0.383)) / vec2(1.15, 0.85)));
                float mouthArea = smoothstep(0.165, 0.055, length((uv - vec2(0.500, 0.576)) / vec2(1.25, 1.0)));

                float eyeBlend = clamp(eyeAreaL * uBlinkL + eyeAreaR * uBlinkR, 0.0, 1.0);
                vec3 col = mix(colIdle, colBlink, eyeBlend);
                col = mix(col, colSpeak, clamp(mouthArea * uTalk, 0.0, 1.0));

                // 7. Rich 24K Gold Volumetric Grading & Subtle Holographic Scan Wave (No White Washout!)
                float luma = dot(col, vec3(0.299, 0.587, 0.114));
                float scanY = fract(uTime * 0.22);
                float scanBand = exp(-pow((uv.y - scanY) * 14.0, 2.0)) * luma;
                float microLines = 0.96 + 0.04 * sin(uv.y * 240.0 + uTime * 3.0);

                col *= microLines;
                col += vec3(1.0, 0.86, 0.48) * (scanBand * 0.18 + uGlow * luma * 0.22);
                // Soft highlight roll-off so forehead & cheeks stay rich 3D gold, never flat white
                col = col / (vec3(1.0) + col * 0.10);

                // 8. Clean Seamless Alpha Transparency (Pure black disappears 100% cleanly)
                float edgeMask = smoothstep(0.52, 0.34, length((vUv - vec2(0.5, 0.49)) * vec2(1.04, 1.0)));
                float alpha = smoothstep(0.025, 0.24, luma) * edgeMask;

                gl_FragColor = vec4(col * alpha, alpha);
            }
        `;

        function initHologramWebGL() {
            const instances = [];

            document.querySelectorAll('.qubit-robot-wrap').forEach(wrap => {
                if (wrap._holoEngineReady) return;
                wrap._holoEngineReady = true;

                const canvas = wrap.querySelector('.qubit-holo-gl');
                const fallback = wrap.querySelector('.qubit-holo-fallback');
                const isSmall = wrap.getAttribute('data-size') === 'sm';
                const res = isSmall ? 180 : 440;
                canvas.width = res;
                canvas.height = res;

                const gl = canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: true });
                if (!gl) {
                    canvas.classList.add('hidden');
                    fallback?.classList.remove('hidden');
                    return;
                }

                function compile(type, src) {
                    const s = gl.createShader(type);
                    gl.shaderSource(s, src);
                    gl.compileShader(s);
                    return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
                }

                const vs = compile(gl.VERTEX_SHADER, VERT_SRC);
                const fs = compile(gl.FRAGMENT_SHADER, FRAG_SRC);
                if (!vs || !fs) {
                    canvas.classList.add('hidden');
                    fallback?.classList.remove('hidden');
                    return;
                }

                const prog = gl.createProgram();
                gl.attachShader(prog, vs);
                gl.attachShader(prog, fs);
                gl.linkProgram(prog);
                gl.useProgram(prog);

                const buf = gl.createBuffer();
                gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
                const locPos = gl.getAttribLocation(prog, 'aPos');
                gl.enableVertexAttribArray(locPos);
                gl.vertexAttribPointer(locPos, 2, gl.FLOAT, false, 0, 0);

                function loadTex(unit, url) {
                    const tex = gl.createTexture();
                    gl.activeTexture(gl.TEXTURE0 + unit);
                    gl.bindTexture(gl.TEXTURE_2D, tex);
                    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array([0, 0, 0, 255]));
                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);

                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => {
                        gl.activeTexture(gl.TEXTURE0 + unit);
                        gl.bindTexture(gl.TEXTURE_2D, tex);
                        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
                        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img);
                    };
                    img.src = url;
                    return tex;
                }

                loadTex(0, wrap.getAttribute('data-tex-idle'));
                loadTex(1, wrap.getAttribute('data-tex-blink'));
                loadTex(2, wrap.getAttribute('data-tex-speak'));

                gl.uniform1i(gl.getUniformLocation(prog, 'uTexIdle'), 0);
                gl.uniform1i(gl.getUniformLocation(prog, 'uTexBlink'), 1);
                gl.uniform1i(gl.getUniformLocation(prog, 'uTexSpeak'), 2);

                instances.push({
                    gl,
                    uTime:     gl.getUniformLocation(prog, 'uTime'),
                    uParallax: gl.getUniformLocation(prog, 'uParallax'),
                    uGaze:     gl.getUniformLocation(prog, 'uGaze'),
                    uBlinkL:   gl.getUniformLocation(prog, 'uBlinkL'),
                    uBlinkR:   gl.getUniformLocation(prog, 'uBlinkR'),
                    uTalk:     gl.getUniformLocation(prog, 'uTalk'),
                    uSmile:    gl.getUniformLocation(prog, 'uSmile'),
                    uBrow:     gl.getUniformLocation(prog, 'uBrow'),
                    uEyeWide:  gl.getUniformLocation(prog, 'uEyeWide'),
                    uGlow:     gl.getUniformLocation(prog, 'uGlow'),
                });
            });

            if (instances.length) {
                function renderLoop(ts) {
                    const sec = ts * 0.001;
                    updateExpressionTargets(sec);

                    for (const inst of instances) {
                        const gl = inst.gl;
                        gl.clearColor(0, 0, 0, 0);
                        gl.clear(gl.COLOR_BUFFER_BIT);
                        gl.uniform1f(inst.uTime, sec);
                        gl.uniform2f(inst.uParallax, exprState.parX, exprState.parY);
                        gl.uniform2f(inst.uGaze, exprState.gazeX, exprState.gazeY);
                        gl.uniform1f(inst.uBlinkL, exprState.blinkL);
                        gl.uniform1f(inst.uBlinkR, exprState.blinkR);
                        gl.uniform1f(inst.uTalk, exprState.talk);
                        gl.uniform1f(inst.uSmile, exprState.smile);
                        gl.uniform1f(inst.uBrow, exprState.brow);
                        gl.uniform1f(inst.uEyeWide, exprState.eyeWide);
                        gl.uniform1f(inst.uGlow, exprState.glow);
                        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
                    }
                    requestAnimationFrame(renderLoop);
                }
                requestAnimationFrame(renderLoop);
            }
        }

        // Real-Time Floating Gold Hologram Stardust Particles
        function initHoloParticles() {
            document.querySelectorAll('.qubit-holo-particles').forEach(canvas => {
                if (canvas._holoStarted) return;
                canvas._holoStarted = true;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const wrap = canvas.closest('.qubit-robot-wrap');
                const isSmall = wrap?.getAttribute('data-size') === 'sm';
                const count = isSmall ? 10 : 28;
                const size = isSmall ? 120 : 260;
                canvas.width = size;
                canvas.height = size;

                const particles = Array.from({ length: count }, () => ({
                    x: size * (0.16 + Math.random() * 0.68),
                    y: size * (0.14 + Math.random() * 0.78),
                    r: 0.7 + Math.random() * (isSmall ? 1.0 : 1.6),
                    vy: 0.14 + Math.random() * 0.34,
                    vx: (Math.random() - 0.5) * 0.18,
                    phase: Math.random() * Math.PI * 2,
                    bright: Math.random() > 0.55,
                }));

                function tick() {
                    ctx.clearRect(0, 0, size, size);
                    const mood = window._qubitCurrentMood || 'idle';
                    const speedMul = (mood === 'speaking' || mood === 'busy') ? 2.1 : (mood === 'listening' ? 1.5 : 1);
                    const alphaMul = (mood === 'speaking' || mood === 'happy' || mood === 'wink') ? 1.25 : 1;

                    for (const p of particles) {
                        p.y -= p.vy * speedMul;
                        p.x += p.vx + Math.sin(p.phase) * 0.12;
                        p.phase += 0.036;

                        if (p.y < size * 0.1) {
                            p.y = size * (0.82 + Math.random() * 0.12);
                            p.x = size * (0.18 + Math.random() * 0.64);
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

        function bootQubitHologram() {
            initHologramWebGL();
            initHoloParticles();
            // Warm welcome smile on load!
            window.setQubitRobotMood('happy');
            setTimeout(() => {
                if (window._qubitCurrentMood === 'happy') {
                    window.setQubitRobotMood('idle');
                }
            }, 2200);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bootQubitHologram);
        } else {
            bootQubitHologram();
        }

        // Switch Hologram Mood Across All Instances
        // Supported: 'idle' | 'happy' | 'speaking' | 'listening' | 'busy' | 'wink' | 'surprised' | 'error'
        window.setQubitRobotMood = function (mood) {
            window._qubitCurrentMood = mood || 'idle';
            document.querySelectorAll('.qubit-robot-wrap').forEach(wrap => {
                wrap.setAttribute('data-mood', window._qubitCurrentMood);
            });
            document.querySelectorAll('.qubit-mood-pill').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-mood-btn') === window._qubitCurrentMood);
            });
        };

        // Preview any expression cleanly for 3.2 seconds from the interactive expression dock
        window.previewQubitMood = function (mood) {
            clearTimeout(window._previewMoodTimer);
            window.setQubitRobotMood(mood);
            window._previewMoodTimer = setTimeout(() => {
                if (window._qubitCurrentMood === mood) {
                    window.setQubitRobotMood('idle');
                }
            }, 3200);
        };

        // Interactive Friendly Greet Reaction When Clicked (Alternates Warm Smile & Playful Wink!)
        window.petQubitRobot = function (wrap) {
            wrap.classList.add('pet-active');
            const playful = Math.random() > 0.45 ? 'happy' : 'wink';
            window.setQubitRobotMood(playful);
            const greetings = [
                'Hehe! Ami tomar friend Q.U.B.I.T., bolo Sobuj ki help lagbe! 💛',
                'Ready achi Sobuj! Ajke ki kaj korbo? ✨',
                'Hi Sobuj! Tomar sob task ar mail ami dekhe rakhchi! 😉💛',
            ];
            if (typeof showToast === 'function') {
                showToast(greetings[Math.floor(Math.random() * greetings.length)], 'info');
            }
            clearTimeout(window._petTimer);
            window._petTimer = setTimeout(() => {
                wrap.classList.remove('pet-active');
                window.setQubitRobotMood('idle');
            }, 2400);
        };
    }
</script>
