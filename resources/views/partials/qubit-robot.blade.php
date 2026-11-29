<!-- Q.U.B.I.T. LUXURY 24K GOLD MINI COMPANION ROBOT (LIFELIKE EXPRESSIONS) -->
@php
    $robotSize = $size ?? 'md'; // 'sm' | 'md' | 'lg'
    $svgDim = match ($robotSize) {
        'sm' => 'w-20 h-20',
        'lg' => 'w-44 h-44',
        default => 'w-32 h-32',
    };
@endphp

<div class="qubit-robot-wrap relative inline-flex items-center justify-center cursor-pointer select-none group"
     data-mood="idle"
     onclick="if (typeof window.petQubitRobot === 'function') window.petQubitRobot(this)"
     title="Click to say hi to Q.U.B.I.T.!">

    <!-- Subtle Holographic Gold Aura Ring Behind Robot -->
    <div class="qubit-ring-1 absolute inset-0 rounded-full border border-dashed border-[#d4af37]/35 pointer-events-none"></div>
    <div class="qubit-ring-2 absolute inset-2 rounded-full border border-t-[#ffe594]/60 border-r-transparent border-b-[#9c741a]/40 border-l-transparent pointer-events-none"></div>

    <!-- Floating Sparkle Heart on Pet -->
    <div class="qubit-pet-heart pointer-events-none absolute -top-2 right-1 text-base opacity-0 transition-all duration-500">✨💛</div>

    <svg viewBox="0 0 180 180" class="qubit-robot-svg {{ $svgDim }} relative z-10 drop-shadow-[0_0_24px_rgba(245,208,97,0.45)]" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="botGoldShell" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fff0b5" />
                <stop offset="35%" stop-color="#e5be49" />
                <stop offset="75%" stop-color="#b4841b" />
                <stop offset="100%" stop-color="#6e4d0a" />
            </linearGradient>
            <linearGradient id="botVisor" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#17120a" />
                <stop offset="60%" stop-color="#090704" />
                <stop offset="100%" stop-color="#1d1508" />
            </linearGradient>
            <radialGradient id="botEyeGlow" cx="50%" cy="45%" r="55%">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="45%" stop-color="#ffe89e" />
                <stop offset="100%" stop-color="#d4af37" />
            </radialGradient>
            <filter id="botLedGlow" x="-40%" y="-40%" width="180%" height="180%">
                <feGaussianBlur stdDeviation="2.6" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>

        <!-- Floating Body Group -->
        <g class="qubit-bot-float">
            <!-- Expressive Head Tilt Group -->
            <g class="qubit-head-tilt">
                <!-- Twin Cute Gold Antennas -->
                <g class="qubit-bot-antennas">
                    <line x1="62" y1="42" x2="50" y2="20" stroke="url(#botGoldShell)" stroke-width="4" stroke-linecap="round" />
                    <circle cx="49" cy="18" r="6" fill="url(#botEyeGlow)" filter="url(#botLedGlow)" class="qubit-antenna-orb" />
                    <line x1="118" y1="42" x2="130" y2="20" stroke="url(#botGoldShell)" stroke-width="4" stroke-linecap="round" />
                    <circle cx="131" cy="18" r="6" fill="url(#botEyeGlow)" filter="url(#botLedGlow)" class="qubit-antenna-orb" />
                </g>

                <!-- Side Ear Pods (Pulse when listening / speaking) -->
                <rect x="16" y="70" width="14" height="36" rx="7" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1" class="qubit-ear-pod" />
                <rect x="150" y="70" width="14" height="36" rx="7" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1" class="qubit-ear-pod" />
                <line x1="23" y1="78" x2="23" y2="98" stroke="#090704" stroke-width="2" stroke-linecap="round" />
                <line x1="157" y1="78" x2="157" y2="98" stroke="#090704" stroke-width="2" stroke-linecap="round" />

                <!-- Mini Gold Helmet Head Shell -->
                <rect x="28" y="38" width="124" height="102" rx="34" fill="url(#botGoldShell)" stroke="#fff0b5" stroke-width="1.8" />
                <path d="M52 46 Q90 40 128 46" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" opacity="0.55" />

                <!-- Obsidian Glass Face Screen (Visor) -->
                <rect x="40" y="52" width="100" height="74" rx="22" fill="url(#botVisor)" stroke="#f5d061" stroke-width="1.5" />
                <path d="M50 60 Q90 54 128 60" fill="none" stroke="#ffe594" stroke-width="1.2" opacity="0.22" stroke-linecap="round" />

                <!-- Soft Glowing Cheeks (Warm Rosy Gold Blush) -->
                <ellipse cx="55" cy="100" rx="8" ry="3.8" fill="#f5d061" opacity="0.24" class="qubit-cheek" />
                <ellipse cx="125" cy="100" rx="8" ry="3.8" fill="#f5d061" opacity="0.24" class="qubit-cheek" />

                <!-- FACE EXPRESSION TRACKING GROUP -->
                <g class="qubit-eyes-track">
                    <!-- Expressive Eyebrows -->
                    <g class="qubit-eyebrows" filter="url(#botLedGlow)" fill="none" stroke="#ffe89e" stroke-width="2.6" stroke-linecap="round" opacity="0.88">
                        <path class="qubit-brow-l" d="M56 64 Q67 60 78 64" />
                        <path class="qubit-brow-r" d="M102 64 Q113 60 124 64" />
                    </g>

                    <!-- Default / Natural Blinking LED Eyes -->
                    <g class="qubit-eyes-normal" filter="url(#botLedGlow)">
                        <g class="qubit-eye-lid">
                            <rect x="56" y="70" width="22" height="24" rx="11" fill="url(#botEyeGlow)" />
                            <circle cx="63" cy="77" r="3.6" fill="#ffffff" opacity="0.96" />
                            <circle cx="71" cy="86" r="1.7" fill="#ffffff" opacity="0.72" />
                        </g>
                        <g class="qubit-eye-lid">
                            <rect x="102" y="70" width="22" height="24" rx="11" fill="url(#botEyeGlow)" />
                            <circle cx="109" cy="77" r="3.6" fill="#ffffff" opacity="0.96" />
                            <circle cx="117" cy="86" r="1.7" fill="#ffffff" opacity="0.72" />
                        </g>
                    </g>

                    <!-- Happy Curved ^ ^ Eyes -->
                    <g class="qubit-eyes-happy hidden" filter="url(#botLedGlow)" fill="none" stroke="#ffe89e" stroke-width="4.5" stroke-linecap="round">
                        <path d="M56 86 Q67 70 78 86" />
                        <path d="M102 86 Q113 70 124 86" />
                    </g>

                    <!-- Thinking Focused Eyes -->
                    <g class="qubit-eyes-thinking hidden" filter="url(#botLedGlow)">
                        <rect x="55" y="76" width="24" height="12" rx="6" fill="url(#botEyeGlow)" />
                        <circle cx="63" cy="80" r="2.2" fill="#ffffff" opacity="0.9" />
                        <rect x="101" y="76" width="24" height="12" rx="6" fill="url(#botEyeGlow)" />
                        <circle cx="109" cy="80" r="2.2" fill="#ffffff" opacity="0.9" />
                    </g>
                </g>

                <!-- MOUTH GROUP (Smoothly animates between Smile / Happy / Lip-Sync / Listening) -->
                <g filter="url(#botLedGlow)">
                    <path class="qubit-mouth-smile" d="M77 104 Q90 115 103 104" fill="none" stroke="#ffe594" stroke-width="3.6" stroke-linecap="round" />
                    <path class="qubit-mouth-happy hidden" d="M74 102 Q90 121 106 102 Z" fill="#ffe594" />
                    <path class="qubit-mouth-talk hidden" d="M78 106 Q90 116 102 106 Q90 101 78 106 Z" fill="#ffe89e" />
                    <path class="qubit-mouth-wave hidden" d="M76 107 Q83 102 90 107 T104 107" fill="none" stroke="#ffe594" stroke-width="3.2" stroke-linecap="round" />
                </g>
            </g>

            <!-- Cute Mini Neck & Shoulder Collar -->
            <rect x="78" y="140" width="24" height="9" rx="4" fill="#9c741a" />
            <path d="M56 154 Q90 144 124 154 L128 166 Q90 172 52 166 Z" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1.2" />
            <circle cx="90" cy="158" r="5" fill="#fff5cc" filter="url(#botLedGlow)" class="qubit-chest-core" />
        </g>
    </svg>
</div>

<style>
    @keyframes botFloat {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-6px); }
    }
    @keyframes botSpeakNod {
        0%, 100% { transform: rotate(0deg) translateY(0px); }
        25% { transform: rotate(-2.2deg) translateY(-1.5px); }
        60% { transform: rotate(2.4deg) translateY(0.5px); }
    }
    @keyframes botListenTilt {
        0%, 100% { transform: rotate(-4deg) scale(1.02); }
        50% { transform: rotate(-2deg) scale(1.03); }
    }
    @keyframes botThinkTilt {
        0%, 100% { transform: rotate(3.5deg); }
        50% { transform: rotate(5.5deg); }
    }
    @keyframes botAntennaPulse {
        0%, 100% { opacity: 0.78; transform: scale(1); }
        50% { opacity: 1; transform: scale(1.12); }
    }
    @keyframes botWavePulse {
        0%, 100% { transform: scaleY(0.7); }
        50% { transform: scaleY(1.35); }
    }
    .qubit-bot-float {
        animation: botFloat 3.4s ease-in-out infinite;
    }
    .qubit-head-tilt {
        transform-box: fill-box;
        transform-origin: center 75%;
        transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .qubit-eyes-track {
        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .qubit-eye-lid {
        transform-box: fill-box;
        transform-origin: center;
        transition: transform 0.085s ease-in-out;
    }
    .qubit-eye-lid.is-blinking {
        transform: scaleY(0.08);
    }
    .qubit-brow-l, .qubit-brow-r {
        transform-box: fill-box;
        transform-origin: center;
        transition: transform 0.28s ease;
    }
    .qubit-mouth-talk {
        transform-box: fill-box;
        transform-origin: center;
        transition: d 0.09s ease, transform 0.09s ease;
    }
    .qubit-mouth-wave {
        transform-box: fill-box;
        transform-origin: center;
        animation: botWavePulse 0.75s ease-in-out infinite;
    }
    .qubit-antenna-orb {
        transform-box: fill-box;
        transform-origin: center;
        animation: botAntennaPulse 1.8s ease-in-out infinite;
    }
    .qubit-cheek {
        transition: opacity 0.3s ease;
    }
    /* Mood-driven lifelike posture & eyebrows */
    .qubit-robot-wrap[data-mood="speaking"] .qubit-head-tilt {
        animation: botSpeakNod 1.35s ease-in-out infinite;
    }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-cheek { opacity: 0.48; }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-brow-l { transform: translateY(-2.5px) rotate(-4deg); }
    .qubit-robot-wrap[data-mood="speaking"] .qubit-brow-r { transform: translateY(-2.5px) rotate(4deg); }

    .qubit-robot-wrap[data-mood="listening"] .qubit-head-tilt {
        animation: botListenTilt 2.2s ease-in-out infinite;
    }
    .qubit-robot-wrap[data-mood="listening"] .qubit-brow-l { transform: translateY(-3px) rotate(-6deg); }
    .qubit-robot-wrap[data-mood="listening"] .qubit-brow-r { transform: translateY(-3px) rotate(6deg); }

    .qubit-robot-wrap[data-mood="busy"] .qubit-head-tilt {
        animation: botThinkTilt 2.4s ease-in-out infinite;
    }
    .qubit-robot-wrap[data-mood="busy"] .qubit-brow-l { transform: translateY(1.5px) rotate(8deg); }
    .qubit-robot-wrap[data-mood="busy"] .qubit-brow-r { transform: translateY(-2.5px) rotate(-5deg); }

    .qubit-robot-wrap[data-mood="happy"] .qubit-cheek,
    .qubit-robot-wrap.pet-active .qubit-cheek { opacity: 0.72; }
    .qubit-robot-wrap[data-mood="happy"] .qubit-brow-l { transform: translateY(-3px) rotate(-8deg); }
    .qubit-robot-wrap[data-mood="happy"] .qubit-brow-r { transform: translateY(-3px) rotate(8deg); }

    .qubit-robot-wrap:hover .qubit-bot-float {
        animation-duration: 2s;
    }
    .qubit-robot-wrap.pet-active .qubit-pet-heart {
        opacity: 1;
        transform: translateY(-14px) scale(1.2);
    }
</style>

<script>
    if (!window._qubitRobotInitialized) {
        window._qubitRobotInitialized = true;
        window._qubitCurrentMood = 'idle';
        window._qubitLastMouseAt = 0;

        // Smooth Eye Tracking Following Mouse Cursor
        window.addEventListener('mousemove', (e) => {
            window._qubitLastMouseAt = Date.now();
            const dx = (e.clientX / window.innerWidth - 0.5) * 10;
            const dy = (e.clientY / window.innerHeight - 0.5) * 6.5;
            document.querySelectorAll('.qubit-eyes-track').forEach(el => {
                el.style.transform = `translate(${dx.toFixed(1)}px, ${dy.toFixed(1)}px)`;
            });
        });

        // Natural randomized blinking (including occasional double-blink)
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
                        }, 130);
                    }
                }, 110);
                scheduleNaturalBlink();
            }, delay);
        }
        scheduleNaturalBlink();

        // Subtle autonomous eye glances when mouse is idle
        setInterval(() => {
            if (Date.now() - window._qubitLastMouseAt < 2500) return;
            const mood = window._qubitCurrentMood;
            let gx = 0, gy = 0;
            if (mood === 'busy') {
                gx = (Math.random() > 0.5 ? 4.5 : -4.5);
                gy = -3.2;
            } else if (mood === 'listening') {
                gx = (Math.random() - 0.5) * 3;
                gy = -1;
            } else if (mood === 'speaking') {
                gx = (Math.random() - 0.5) * 4.5;
                gy = (Math.random() - 0.5) * 2.5;
            } else {
                const spots = [[0, 0], [4, -1], [-4, -1], [0, 1.5], [3, 1], [-3, 0]];
                [gx, gy] = spots[Math.floor(Math.random() * spots.length)];
            }
            document.querySelectorAll('.qubit-eyes-track').forEach(el => {
                el.style.transform = `translate(${gx.toFixed(1)}px, ${gy.toFixed(1)}px)`;
            });
        }, 1900);

        // Lifelike multi-syllable lip-sync mouth shapes while speaking
        const talkShapes = [
            'M78 106 Q90 116 102 106 Q90 101 78 106 Z',
            'M81 105 Q90 120 99 105 Q90 100 81 105 Z',
            'M77 106 Q90 111 103 106 Q90 104 77 106 Z',
            'M83 104 Q90 118 97 104 Q90 99 83 104 Z',
            'M79 106 Q90 114 101 106 Q90 102 79 106 Z',
        ];
        setInterval(() => {
            if (window._qubitCurrentMood !== 'speaking') return;
            const d = talkShapes[Math.floor(Math.random() * talkShapes.length)];
            document.querySelectorAll('.qubit-mouth-talk').forEach(el => el.setAttribute('d', d));
        }, 125);

        // Switch Robot Mood Across All Instances ('idle' | 'happy' | 'busy' | 'listening' | 'speaking')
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

                [normalEyes, happyEyes, thinkEyes, mSmile, mHappy, mTalk, mWave].forEach(x => x?.classList.add('hidden'));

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

        // Cute Interactive Pet Reaction When Clicked!
        window.petQubitRobot = function (wrap) {
            wrap.classList.add('pet-active');
            window.setQubitRobotMood('happy');
            const greetings = [
                'Hehe! Ami tomar friend Q.U.B.I.T., bol ki help lagbe! 💛',
                'Ready achi Boss! Ajke ki kaj korbo? 🤖✨',
                'Hi friend! Tomar sob task ar mail ami dekhe rakhchi! 💛',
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
