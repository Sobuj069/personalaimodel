<!-- Q.U.B.I.T. LUXURY 24K GOLD MINI COMPANION ROBOT -->
@php
    $robotSize = $size ?? 'md'; // 'sm' | 'md' | 'lg'
    $svgDim = match ($robotSize) {
        'sm' => 'w-20 h-20',
        'lg' => 'w-40 h-40',
        default => 'w-32 h-32',
    };
@endphp

<div class="qubit-robot-wrap relative inline-flex items-center justify-center cursor-pointer select-none group"
     onclick="if (typeof window.petQubitRobot === 'function') window.petQubitRobot(this)"
     title="Click to say hi to Q.U.B.I.T.!">

    <!-- Subtle Holographic Gold Aura Ring Behind Robot -->
    <div class="qubit-ring-1 absolute inset-0 rounded-full border border-dashed border-[#d4af37]/45 pointer-events-none"></div>
    <div class="qubit-ring-2 absolute inset-1.5 rounded-full border border-t-[#ffe594]/70 border-r-transparent border-b-[#9c741a]/50 border-l-transparent pointer-events-none"></div>

    <!-- Floating Sparkle Heart on Pet -->
    <div class="qubit-pet-heart pointer-events-none absolute -top-2 right-1 text-base opacity-0 transition-all duration-500">✨💛</div>

    <svg viewBox="0 0 180 180" class="qubit-robot-svg {{ $svgDim }} relative z-10 drop-shadow-[0_0_18px_rgba(245,208,97,0.42)]" xmlns="http://www.w3.org/2000/svg">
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
                <feGaussianBlur stdDeviation="2.8" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>

        <!-- Floating Body Group -->
        <g class="qubit-bot-float">
            <!-- Twin Cute Gold Antennas -->
            <g class="qubit-bot-antennas">
                <line x1="62" y1="42" x2="50" y2="20" stroke="url(#botGoldShell)" stroke-width="4" stroke-linecap="round" />
                <circle cx="49" cy="18" r="6" fill="url(#botEyeGlow)" filter="url(#botLedGlow)" class="qubit-antenna-orb" />
                <line x1="118" y1="42" x2="130" y2="20" stroke="url(#botGoldShell)" stroke-width="4" stroke-linecap="round" />
                <circle cx="131" cy="18" r="6" fill="url(#botEyeGlow)" filter="url(#botLedGlow)" class="qubit-antenna-orb" />
            </g>

            <!-- Cute Side Ear Pods (Headphones) -->
            <rect x="16" y="70" width="14" height="36" rx="7" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1" />
            <rect x="150" y="70" width="14" height="36" rx="7" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1" />
            <line x1="23" y1="78" x2="23" y2="98" stroke="#090704" stroke-width="2" stroke-linecap="round" />
            <line x1="157" y1="78" x2="157" y2="98" stroke="#090704" stroke-width="2" stroke-linecap="round" />

            <!-- Mini Gold Helmet Head Shell -->
            <rect x="28" y="38" width="124" height="102" rx="34" fill="url(#botGoldShell)" stroke="#fff0b5" stroke-width="1.8" />
            <!-- Forehead Highlight Shine -->
            <path d="M52 46 Q90 40 128 46" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" opacity="0.55" />

            <!-- Obsidian Glass Face Screen (Visor) -->
            <rect x="40" y="52" width="100" height="74" rx="22" fill="url(#botVisor)" stroke="#f5d061" stroke-width="1.5" />
            <!-- Subtle Glass Reflection -->
            <path d="M50 60 Q90 54 128 60" fill="none" stroke="#ffe594" stroke-width="1.2" opacity="0.22" stroke-linecap="round" />

            <!-- Soft Glowing Cheeks (Rosy Gold Blush) -->
            <ellipse cx="56" cy="100" rx="7" ry="3.5" fill="#f5d061" opacity="0.22" class="qubit-cheek" />
            <ellipse cx="124" cy="100" rx="7" ry="3.5" fill="#f5d061" opacity="0.22" class="qubit-cheek" />

            <!-- EYES GROUP (Tracks mouse + blinks + expressions!) -->
            <g class="qubit-eyes-track">
                <!-- Default / Blinking Glowing LED Eyes -->
                <g class="qubit-eyes-normal" filter="url(#botLedGlow)">
                    <!-- Left Eye -->
                    <rect class="qubit-eye-lid" x="56" y="70" width="22" height="24" rx="11" fill="url(#botEyeGlow)" />
                    <circle cx="63" cy="77" r="3.4" fill="#ffffff" opacity="0.95" />
                    <circle cx="71" cy="86" r="1.7" fill="#ffffff" opacity="0.7" />
                    <!-- Right Eye -->
                    <rect class="qubit-eye-lid" x="102" y="70" width="22" height="24" rx="11" fill="url(#botEyeGlow)" />
                    <circle cx="109" cy="77" r="3.4" fill="#ffffff" opacity="0.95" />
                    <circle cx="117" cy="86" r="1.7" fill="#ffffff" opacity="0.7" />
                </g>

                <!-- Happy Curved ^ ^ Eyes (Shown when petted / happy / speaking!) -->
                <g class="qubit-eyes-happy hidden" filter="url(#botLedGlow)" fill="none" stroke="#ffe89e" stroke-width="4.5" stroke-linecap="round">
                    <path d="M56 86 Q67 70 78 86" />
                    <path d="M102 86 Q113 70 124 86" />
                </g>

                <!-- Thinking Focused Eyes -->
                <g class="qubit-eyes-thinking hidden" filter="url(#botLedGlow)">
                    <rect x="55" y="76" width="24" height="12" rx="6" fill="url(#botEyeGlow)" />
                    <rect x="101" y="76" width="24" height="12" rx="6" fill="url(#botEyeGlow)" />
                </g>
            </g>

            <!-- MOUTH GROUP (Changes between Smile / Talking / Listening / Thinking) -->
            <g filter="url(#botLedGlow)">
                <!-- Friendly Cute Smile (Idle) -->
                <path class="qubit-mouth-smile" d="M77 104 Q90 115 103 104" fill="none" stroke="#ffe594" stroke-width="3.6" stroke-linecap="round" />

                <!-- Big Happy Laugh Smile (On Pet) -->
                <path class="qubit-mouth-happy hidden" d="M74 102 Q90 120 106 102 Z" fill="#ffe594" />

                <!-- Animated Talking Mouth (Lip-Sync when Q.U.B.I.T. speaks!) -->
                <ellipse class="qubit-mouth-talk hidden" cx="90" cy="107" rx="11" ry="6" fill="#ffe89e" />

                <!-- Thinking / Listening Wave Mouth -->
                <path class="qubit-mouth-wave hidden" d="M76 107 Q83 102 90 107 T104 107" fill="none" stroke="#ffe594" stroke-width="3.2" stroke-linecap="round" />
            </g>

            <!-- Cute Mini Neck & Shoulder Collar -->
            <rect x="78" y="140" width="24" height="9" rx="4" fill="#9c741a" />
            <path d="M56 154 Q90 144 124 154 L128 166 Q90 172 52 166 Z" fill="url(#botGoldShell)" stroke="#ffe594" stroke-width="1.2" />
            <!-- Tiny Mini Arc Core on Chest -->
            <circle cx="90" cy="158" r="5" fill="#fff5cc" filter="url(#botLedGlow)" />
        </g>
    </svg>
</div>

<style>
    @keyframes botFloat {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-5px); }
    }
    @keyframes botBlink {
        0%, 92%, 100% { transform: scaleY(1); }
        96% { transform: scaleY(0.1); }
    }
    @keyframes botTalk {
        0%, 100% { transform: scaleY(0.35) scaleX(0.95); }
        25% { transform: scaleY(1.25) scaleX(1.08); }
        50% { transform: scaleY(0.55) scaleX(0.92); }
        75% { transform: scaleY(1.1) scaleX(1.05); }
    }
    @keyframes botAntennaPulse {
        0%, 100% { opacity: 0.8; }
        50% { opacity: 1; }
    }
    .qubit-bot-float {
        animation: botFloat 3.4s ease-in-out infinite;
    }
    .qubit-eye-lid {
        transform-box: fill-box;
        transform-origin: center;
        animation: botBlink 4.2s ease-in-out infinite;
    }
    .qubit-mouth-talk {
        transform-box: fill-box;
        transform-origin: center;
        animation: botTalk 0.28s ease-in-out infinite;
    }
    .qubit-antenna-orb {
        animation: botAntennaPulse 1.8s ease-in-out infinite;
    }
    .qubit-robot-wrap:hover .qubit-bot-float {
        animation-duration: 1.8s;
    }
    .qubit-robot-wrap.pet-active .qubit-pet-heart {
        opacity: 1;
        transform: translateY(-14px) scale(1.2);
    }
    .qubit-robot-wrap.pet-active .qubit-cheek {
        opacity: 0.65;
    }
</style>

<script>
    if (!window._qubitRobotInitialized) {
        window._qubitRobotInitialized = true;

        // Smooth Eye Tracking Following Mouse Cursor
        window.addEventListener('mousemove', (e) => {
            const dx = (e.clientX / window.innerWidth - 0.5) * 9;
            const dy = (e.clientY / window.innerHeight - 0.5) * 6;
            document.querySelectorAll('.qubit-eyes-track').forEach(el => {
                el.style.transform = `translate(${dx.toFixed(1)}px, ${dy.toFixed(1)}px)`;
            });
        });

        // Switch Robot Mood Across All Instances ('idle' | 'happy' | 'busy' | 'listening' | 'speaking')
        window.setQubitRobotMood = function (mood) {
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
                    happyEyes?.classList.remove('hidden');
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
