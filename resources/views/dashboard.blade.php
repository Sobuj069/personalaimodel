<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#060503">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Q.U.B.I.T.">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <title>Q.U.B.I.T. // PERSONAL AI QUANTUM HUD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --gold-bright: #ffe594;
            --gold-main: #d4af37;
            --gold-deep: #9c741a;
            --obsidian: #060503;
            --obsidian-panel: #0e0b06;
        }
        body {
            font-family: 'Rajdhani', system-ui, sans-serif;
            background-color: var(--obsidian);
            background-image:
                radial-gradient(circle at 50% 0%, rgba(212, 175, 55, 0.13), transparent 52%),
                radial-gradient(circle at 92% 90%, rgba(168, 126, 27, 0.09), transparent 45%),
                linear-gradient(rgba(212, 175, 55, 0.036) 1px, transparent 1px),
                linear-gradient(90deg, rgba(212, 175, 55, 0.036) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
            color: #f7ecd0;
        }
        .font-hud { font-family: 'Orbitron', sans-serif; }
        .font-mono-hud { font-family: 'JetBrains Mono', monospace; }

        .tab-panel { display: none; }
        .tab-panel.active { display: flex; }

        .scanlines {
            position: fixed; inset: 0; pointer-events: none; z-index: 50;
            background: repeating-linear-gradient(0deg, rgba(212, 175, 55, 0.014) 0px, rgba(212, 175, 55, 0.014) 1px, transparent 1px, transparent 3px);
        }

        /* Luxury Holographic Glass + 24K Gold HUD Panels (Lets Iron Man HUD Shine Through!) */
        .hud-card {
            background: linear-gradient(155deg, rgba(18, 13, 6, 0.62), rgba(8, 6, 3, 0.72));
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(212, 175, 55, 0.32);
            box-shadow: 0 4px 26px rgba(0, 0, 0, 0.45), 0 0 22px rgba(212, 175, 55, 0.08), inset 0 0 18px rgba(212, 175, 55, 0.045);
            position: relative;
        }
        .hud-card::before, .hud-card::after {
            content: ''; position: absolute; width: 10px; height: 10px; pointer-events: none;
        }
        .hud-card::before { top: -1px; left: -1px; border-top: 2px solid #f5d061; border-left: 2px solid #f5d061; }
        .hud-card::after { bottom: -1px; right: -1px; border-bottom: 2px solid #f5d061; border-right: 2px solid #f5d061; }

        .hud-input {
            background: rgba(9, 7, 4, 0.95);
            border: 1px solid rgba(212, 175, 55, 0.30);
            color: #fff6dc;
            transition: all 0.2s ease;
        }
        .hud-input:focus {
            outline: none;
            border-color: #f5d061;
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.28);
        }

        .hud-btn {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.16), rgba(156, 116, 26, 0.20));
            border: 1px solid rgba(212, 175, 55, 0.50);
            color: #fce397;
            transition: all 0.2s ease;
        }
        .hud-btn:hover {
            background: linear-gradient(135deg, rgba(245, 208, 97, 0.28), rgba(212, 175, 55, 0.34));
            box-shadow: 0 0 18px rgba(212, 175, 55, 0.35);
            color: #ffffff;
        }

        .hud-btn-primary {
            background: linear-gradient(135deg, #fbe49b 0%, #d4af37 52%, #a87e1b 100%);
            color: #0b0803;
            font-weight: 700;
            box-shadow: 0 0 22px rgba(212, 175, 55, 0.36);
            transition: all 0.2s ease;
        }
        .hud-btn-primary:hover {
            filter: brightness(1.1);
            box-shadow: 0 0 30px rgba(245, 208, 97, 0.55);
        }

        .gold-text-grad {
            background: linear-gradient(90deg, #fff1bd 0%, #f5d061 48%, #c99724 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Nav Button Active */
        .nav-btn.active {
            background: linear-gradient(90deg, rgba(212, 175, 55, 0.24), rgba(212, 175, 55, 0.03));
            border-left: 3px solid #f5d061;
            color: #ffe28a;
            text-shadow: 0 0 12px rgba(212, 175, 55, 0.55);
        }

        /* Animated QUBIT Quantum Core */
        @keyframes spinCW { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes spinCCW { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes coreGlow {
            0%, 100% { box-shadow: 0 0 20px rgba(245, 208, 97, 0.75), 0 0 45px rgba(212, 175, 55, 0.38); transform: scale(1); }
            50% { box-shadow: 0 0 32px rgba(255, 232, 156, 1), 0 0 70px rgba(212, 175, 55, 0.68); transform: scale(1.06); }
        }
        @keyframes waveBar {
            0%, 100% { height: 6px; }
            50% { height: 24px; }
        }
        .qubit-ring-1 { animation: spinCW 18s linear infinite; }
        .qubit-ring-2 { animation: spinCCW 11s linear infinite; }
        .qubit-ring-3 { animation: spinCW 6s linear infinite; }
        .qubit-core-orb { animation: coreGlow 2.8s ease-in-out infinite; }

        /* Processing / Turbo Quantum State */
        .qubit-busy .qubit-ring-1 { animation-duration: 2.2s; border-color: rgba(255, 234, 163, 0.95); }
        .qubit-busy .qubit-ring-2 { animation-duration: 1.4s; border-top-color: #ffffff; border-bottom-color: #f5d061; }
        .qubit-busy .qubit-ring-3 { animation-duration: 0.9s; }
        .qubit-busy .qubit-core-orb {
            background: radial-gradient(circle, #ffffff 0%, #ffe594 42%, #d4af37 100%);
            box-shadow: 0 0 36px rgba(255, 230, 140, 0.95), 0 0 75px rgba(212, 175, 55, 0.8);
        }

        .eq-bar { width: 3px; height: 6px; background: linear-gradient(to top, #b8860b, #ffe594); border-radius: 2px; transition: height 0.15s; }
        .eq-active .eq-bar:nth-child(1) { animation: waveBar 0.55s ease-in-out infinite 0.05s; }
        .eq-active .eq-bar:nth-child(2) { animation: waveBar 0.45s ease-in-out infinite 0.15s; }
        .eq-active .eq-bar:nth-child(3) { animation: waveBar 0.6s ease-in-out infinite 0.25s; }
        .eq-active .eq-bar:nth-child(4) { animation: waveBar 0.4s ease-in-out infinite 0.1s; }
        .eq-active .eq-bar:nth-child(5) { animation: waveBar 0.5s ease-in-out infinite 0.2s; }

        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(9, 7, 4, 0.95); }
        ::-webkit-scrollbar-thumb { background: rgba(212, 175, 55, 0.42); border-radius: 2px; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .safe-bottom { padding-bottom: max(0.75rem, env(safe-area-inset-bottom)); }
        .h-dvh-app { height: 100vh; height: 100dvh; }
        /* TALK MODE: seamless same background, only Q.U.B.I.T. robot + conversation visible */
        body.talk-mode .talk-hide { display: none !important; }
        body.talk-mode #qubit-side-panel {
            display: flex !important;
            width: 100%;
            max-width: 400px;
            justify-content: center;
            align-items: center;
            background: transparent !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border: none !important;
            box-shadow: none !important;
        }
        body.talk-mode #qubit-core-box {
            background: transparent !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border: none !important;
            box-shadow: none !important;
            clip-path: none !important;
            padding: 0 !important;
            transform: scale(1.45);
        }
        body.talk-mode #talk-exit-btn { display: inline-flex !important; }
        @media (max-width: 1023px) {
            body.talk-mode #qubit-side-panel { max-width: none; height: 34vh; flex: none; }
            body.talk-mode #qubit-core-box { transform: scale(1.1); }
            body.talk-mode .tab-panel.active { flex: 1; }
        }
        #talk-exit-btn { display: none; }
    </style>
</head>
<body class="h-dvh-app overflow-hidden flex flex-col select-none md:select-auto relative">
    @include('partials.qubit-hud-bg')
    <div class="scanlines"></div>

    <!-- TOP LUXURY GOLD TELEMETRY HUD BAR -->
    <header class="h-14 px-4 bg-[#0b0804]/75 backdrop-blur-md border-b border-[#d4af37]/40 flex items-center justify-between gap-3 shrink-0 z-20 shadow-[0_0_28px_rgba(212,175,55,0.14)]">
        <div class="flex items-center gap-3 min-w-0">
            <div class="relative w-8 h-8 flex items-center justify-center shrink-0">
                <div class="qubit-ring-1 absolute inset-0 rounded-full border border-dashed border-[#f5d061]"></div>
                <div class="w-3.5 h-3.5 rounded-full bg-gradient-to-br from-[#fff5cc] to-[#d4af37] shadow-[0_0_12px_#f5d061]"></div>
            </div>
            <div class="truncate">
                <div class="font-hud text-sm md:text-base font-bold tracking-[0.26em] gold-text-grad">
                    Q.U.B.I.T. <span class="hidden sm:inline text-[10px] font-mono-hud text-amber-300/70 tracking-widest">// QUANTUM HUD</span>
                </div>
                <div class="text-[10px] font-mono-hud text-amber-200/65 tracking-wider uppercase truncate">
                    OPERATOR: {{ strtoupper($ownerName) }} • CORE: <span id="sidebar-model" class="text-[#f5d061]">{{ $currentModelLabel }}</span>
                </div>
            </div>
        </div>

        <!-- Center Telemetry Status Pills -->
        <div class="talk-hide hidden xl:flex items-center gap-3 text-[11px] font-mono-hud">
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-[#d4af37]/30 bg-[#d4af37]/5">
                <span class="w-2 h-2 rounded-full {{ $geminiConfigured ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-rose-500' }}"></span>
                <span class="text-amber-200/75">NEURAL</span>
                <span class="{{ $geminiConfigured ? 'text-emerald-300' : 'text-rose-400' }}">{{ $geminiConfigured ? 'ONLINE' : 'OFFLINE' }}</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-[#d4af37]/30 bg-[#d4af37]/5">
                <span class="w-2 h-2 rounded-full {{ $googleConnected ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-[#f5d061] animate-pulse' }}"></span>
                <span class="text-amber-200/75">GMAIL/YT</span>
                <span class="{{ $googleConnected ? 'text-emerald-300' : 'text-[#ffe28a]' }}">{{ $googleConnected ? 'LINKED' : 'STANDBY' }}</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-[#d4af37]/30 bg-[#d4af37]/5">
                <span class="w-2 h-2 rounded-full {{ $telegramConfigured ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-stone-500' }}"></span>
                <span class="text-amber-200/75">TELEGRAM</span>
                <span class="{{ $telegramConfigured ? 'text-emerald-300' : 'text-stone-400' }}">{{ $telegramConfigured ? 'ACTIVE' : 'IDLE' }}</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-[#d4af37]/30 bg-[#d4af37]/5">
                <span class="w-2 h-2 rounded-full {{ $devtaskConfigured ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-stone-500' }}"></span>
                <span class="text-amber-200/75">DEVTASK</span>
                <span class="{{ $devtaskConfigured ? 'text-emerald-300' : 'text-stone-400' }}">{{ $devtaskConfigured ? 'LINKED' : 'IDLE' }}</span>
            </div>
        </div>

        <!-- Right Controls: Install App, Voice Toggle, Live Clock, Logout -->
        <div class="flex items-center gap-2 shrink-0">
            <button id="talk-exit-btn" type="button" onclick="setTalkMode(false)" title="Exit Talk Mode"
                class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-[#f5d061]/60 bg-[#f5d061]/15 text-[#ffe594] hover:bg-[#f5d061]/30 transition items-center gap-1.5">
                ✕ <span class="hidden sm:inline">EXIT TALK</span>
            </button>
            <button id="agy-runner-btn" type="button" onclick="toggleAgyRunner()" title="Enable/Disable 5-min Antigravity Plan Runner (saves AI credits when OFF)"
                class="talk-hide text-[11px] font-mono-hud px-2.5 py-1.5 border transition flex items-center gap-1.5 {{ $antigravityRunnerEnabled ? 'border-emerald-400/60 bg-emerald-950/50 text-emerald-300 hover:bg-emerald-900/50' : 'border-[#d4af37]/30 bg-[#0c0904]/80 text-amber-200/60 hover:border-[#f5d061]/60 hover:text-[#ffe28a]' }}">
                <span>🚀</span>
                <span id="agy-runner-label">{{ $antigravityRunnerEnabled ? 'AGY: ON' : 'AGY: OFF' }}</span>
            </button>
            <button id="talk-mode-btn" type="button" onclick="setTalkMode(true)" title="Talk Mode — only robot & chat"
                class="talk-hide text-[11px] font-mono-hud px-2.5 py-1.5 border border-[#d4af37]/40 bg-[#d4af37]/10 text-[#ffe28a] hover:bg-[#d4af37]/25 transition flex items-center gap-1.5">
                🤖 <span class="hidden sm:inline">TALK MODE</span>
            </button>
            <button id="pwa-install-btn" type="button" onclick="installQubitApp()" title="Download & Install Q.U.B.I.T. on Phone"
                class="talk-hide text-[11px] font-mono-hud px-2.5 py-1.5 border border-[#f5d061]/60 bg-[#f5d061]/15 text-[#ffe594] hover:bg-[#f5d061]/30 transition flex items-center gap-1.5">
                <span>📱</span>
                <span class="hidden sm:inline">INSTALL APP</span>
            </button>
            <button id="voice-toggle-btn" onclick="toggleVoiceReply()" title="Toggle QUBIT Voice Reply"
                class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-[#d4af37]/40 bg-[#d4af37]/10 text-[#ffe28a] hover:bg-[#d4af37]/25 transition flex items-center gap-1.5">
                <span id="voice-toggle-icon">🔇</span>
                <span class="hidden sm:inline" id="voice-toggle-label">VOICE OFF</span>
            </button>
            <div class="talk-hide hidden md:block text-right font-mono-hud px-2.5 border-l border-[#d4af37]/25">
                <div id="hud-time" class="text-xs text-[#f5d061] font-semibold leading-tight">00:00:00</div>
                <div id="hud-date" class="text-[10px] text-amber-200/60 leading-tight">---</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button title="Terminate Session" class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-rose-500/40 bg-rose-950/40 hover:bg-rose-500/25 text-rose-300 transition">
                    EXIT
                </button>
            </form>
        </div>
    </header>

    <!-- BODY: LEFT TACTICAL RAIL + CENTER WORKSPACE + RIGHT QUBIT CORE HUD -->
    <div class="flex-1 flex flex-col md:flex-row min-h-0 overflow-hidden relative z-10">

        <!-- Left Navigation Rail -->
        <aside class="talk-hide w-full md:w-56 bg-[#0a0804]/65 backdrop-blur-md border-b md:border-b-0 md:border-r border-[#d4af37]/30 flex md:flex-col shrink-0 z-10">
            <div class="hidden md:block px-4 pt-4 pb-2 text-[10px] font-mono-hud tracking-[0.22em] text-[#d4af37]/75 uppercase">
                // QUANTUM MODULES
            </div>

            <nav class="p-2 flex md:flex-col gap-1 overflow-x-auto md:overflow-visible flex-1">
                <button data-tab="chat" class="nav-btn active flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>◈ NEURAL COMMAND</span>
                </button>
                <button data-tab="devtasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>⌘ DEV TASKS</span>
                    <span id="badge-devtasks" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#f5d061]/25 border border-[#f5d061]/60 text-[#ffe594]">0</span>
                </button>
                <button data-tab="tasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>⚡ TASK PROTOCOLS</span>
                    <span id="badge-tasks" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#f5d061]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="emails" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>✉ COMMS / GMAIL</span>
                    <span id="badge-emails" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#d4af37]/60 text-amber-200">0</span>
                </button>
                <button data-tab="calendar" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>📅 CALENDAR &amp; BRIEF</span>
                </button>
                <button data-tab="memory" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>🧠 MEMORY VAULT</span>
                    <span id="badge-memories" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#d4af37]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="vision" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>👁️ QUBIT VISION</span>
                    <span id="badge-vision" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#f5d061]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="youtube" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>▶ YOUTUBE UPLINK</span>
                    <span id="badge-youtube" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-rose-500/20 border border-rose-400/50 text-rose-300">0</span>
                </button>
                <button data-tab="analytics" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>📊 SOCIAL ANALYTICS</span>
                </button>
                <button data-tab="notifications" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>◎ ALERT FEED</span>
                    <span id="badge-notifs" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#f5d061] text-[#0b0803] font-bold">0</span>
                </button>
                <button data-tab="settings" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span>⚙ SYSTEM CONFIG</span>
                </button>
            </nav>

            <!-- Compact Diagnostics Footer (Desktop) -->
            <div class="hidden md:block p-3 border-t border-[#d4af37]/20 font-mono-hud text-[10px] text-amber-200/70 space-y-1.5 bg-[#060503]/80">
                <div class="flex justify-between"><span>24/7 DAEMON</span><span class="text-emerald-400">ARMED</span></div>
                <div class="flex justify-between"><span>APPROVALS</span><span id="stat-approvals" class="text-[#ffe28a]">0</span></div>
                <div class="flex justify-between"><span>COMPLETED</span><span id="stat-completed" class="text-[#d4af37]">0</span></div>
            </div>
        </aside>

        <!-- CENTER COMMAND WORKSPACE -->
        <main class="flex-1 flex flex-col min-w-0 min-h-0 overflow-hidden relative">
            @if (session('success'))
                <div class="mx-4 mt-3 px-4 py-2.5 border border-emerald-400/50 bg-emerald-950/60 text-emerald-200 text-xs font-mono-hud">
                    [SYSTEM OK] {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mx-4 mt-3 px-4 py-2.5 border border-rose-500/50 bg-rose-950/60 text-rose-200 text-xs font-mono-hud">
                    [SYSTEM ALERT] {{ session('error') }}
                </div>
            @endif

            <!-- Toast Notification -->
            <div id="toast" class="hidden fixed bottom-20 md:bottom-5 right-4 z-50 px-4 py-3 border text-xs font-mono-hud shadow-[0_0_25px_rgba(212,175,55,0.28)] max-w-xs md:max-w-sm"></div>

            <!-- TAB 1: NEURAL COMMAND (CHAT) -->
            <section id="tab-chat" class="tab-panel active flex-1 flex-col min-h-0 overflow-hidden">
                <div class="talk-hide px-3.5 md:px-5 py-2.5 md:py-3 border-b border-[#d4af37]/20 flex items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="lg:hidden shrink-0 scale-75 -m-3">
                            @include('partials.qubit-robot', ['size' => 'sm'])
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-hud text-xs md:text-sm tracking-[0.16em] text-[#f5d061] uppercase truncate">Neural Command</h2>
                            <p class="hidden sm:block text-xs text-amber-100/60">Speak or type in Banglish, Bangla, or English — Q.U.B.I.T. executes autonomous tools in real time.</p>
                        </div>
                    </div>
                    <button onclick="clearChat()" class="text-[10px] md:text-[11px] font-mono-hud px-2.5 md:px-3 py-1.5 border border-[#d4af37]/35 bg-[#d4af37]/10 hover:bg-[#d4af37]/25 text-[#ffe28a] shrink-0">
                        PURGE
                    </button>
                </div>

                <div id="chat-messages" class="flex-1 min-h-0 overflow-y-auto p-3.5 md:p-5 space-y-3.5"></div>

                <!-- Selectable Tactical Mode Bar (Click any option to select mode, then type/speak or press SEND!) -->
                <div id="chat-mode-bar" class="talk-hide px-3 md:px-5 py-2 flex flex-nowrap md:flex-wrap items-center gap-1.5 md:gap-2 overflow-x-auto no-scrollbar border-t border-[#d4af37]/20 bg-[#0b0804]/85 shrink-0">
                    <button type="button" data-chat-mode="auto" onclick="selectChatMode('auto')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ✦ AUTO
                    </button>
                    <button type="button" data-chat-mode="devtasks" onclick="selectChatMode('devtasks')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ⌘ DEVTASKS
                    </button>
                    <button type="button" data-chat-mode="search" onclick="selectChatMode('search')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        🌐 GOOGLE SEARCH
                    </button>
                    <button type="button" data-chat-mode="gmail" onclick="selectChatMode('gmail')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ✉ GMAIL
                    </button>
                    <button type="button" data-chat-mode="calendar" onclick="selectChatMode('calendar')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        📅 CALENDAR
                    </button>
                    <button type="button" data-chat-mode="briefing" onclick="selectChatMode('briefing')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ☀ BRIEFING
                    </button>
                    <button type="button" data-chat-mode="antigravity" onclick="selectChatMode('antigravity')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        🚀 ANTIGRAVITY
                    </button>
                    <button type="button" data-chat-mode="youtube" onclick="selectChatMode('youtube')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ▶ YOUTUBE
                    </button>
                    <button type="button" data-chat-mode="reminder" onclick="selectChatMode('reminder')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ⏱ REMINDER
                    </button>
                    <button type="button" data-chat-mode="status" onclick="selectChatMode('status')" class="chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border transition whitespace-nowrap shrink-0 cursor-pointer">
                        ◈ STATUS
                    </button>
                </div>

                <!-- Selected Multimodal Attachment Preview -->
                <div id="chat-attachment-preview" class="hidden px-3 md:px-5 py-2 bg-[#0d0a05] border-t border-[#d4af37]/25 flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img id="chat-att-thumb" src="" alt="" class="hidden w-10 h-10 object-cover border border-[#d4af37]/50">
                        <div class="min-w-0">
                            <div id="chat-att-name" class="text-xs font-mono-hud text-[#ffe28a] truncate"></div>
                            <div id="chat-att-meta" class="text-[10px] font-mono-hud text-amber-200/60"></div>
                        </div>
                    </div>
                    <button type="button" onclick="clearChatAttachment()" class="text-xs font-mono-hud px-2 py-1 border border-rose-500/40 text-rose-300 hover:bg-rose-500/20">✕ REMOVE</button>
                </div>

                <!-- Command Input Bar with Voice Mic & Multimodal Upload -->
                <form id="chat-form" class="px-3 md:px-4 pt-2.5 safe-bottom bg-[#080603]/95 border-t border-[#d4af37]/30 shrink-0 flex items-center gap-2">
                    <input id="chat-attachment" type="file" class="hidden" accept="image/*,.pdf,.txt,.md,.csv,.json,.log,.php,.js,.py,.sql,.html,.css">
                    <button type="button" id="attach-btn" onclick="document.getElementById('chat-attachment').click()" title="Attach Image, Screenshot, PDF or Text File"
                        class="px-3 py-2.5 md:py-3 hud-btn font-mono-hud text-base shrink-0">
                        📎
                    </button>
                    <button type="button" id="mic-btn" onclick="startVoiceInput()" title="Speak Command to Q.U.B.I.T."
                        class="px-3.5 py-2.5 md:py-3 hud-btn font-mono-hud text-base shrink-0">
                        🎤
                    </button>
                    <input id="chat-input" type="text" placeholder="Ask or command Q.U.B.I.T. (or attach/paste image/PDF)..."
                        class="flex-1 min-w-0 px-3 md:px-4 py-2.5 md:py-3 hud-input text-sm font-medium tracking-wide" autocomplete="off">
                    <button id="chat-send-btn" type="submit"
                        class="px-4 md:px-6 py-2.5 md:py-3 hud-btn-primary font-hud text-[11px] md:text-xs tracking-[0.15em] uppercase shrink-0">
                        SEND
                    </button>
                </form>
            </section>

            <!-- TAB 1B: DEV TASKS (devtask.fastit.com.bd) -->
            <section id="tab-devtasks" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex flex-wrap items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Fast IT DevTask Live Bridge</h2>
                        <p class="text-xs text-amber-100/60">Live sync with <span class="text-[#ffe28a]">{{ $devtaskUrl }}</span> — read task problems, generate AI fix plans, and update live status in 1 click.</p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="syncDevTasks(true)" class="text-xs font-mono-hud px-3 py-2 hud-btn">
                            ↻ SYNC + COMPLETED
                        </button>
                        <button onclick="syncDevTasks(false)" class="text-xs font-hud tracking-wider px-4 py-2 hud-btn-primary uppercase">
                            ↻ SYNC ACTIVE TASKS
                        </button>
                    </div>
                </div>

                <!-- Status Filter Bar -->
                <div id="devtask-filters" class="px-5 py-2.5 border-b border-[#d4af37]/15 bg-[#0b0804]/60 flex flex-wrap gap-2 shrink-0 text-[11px] font-mono-hud">
                    <button onclick="setDevTaskFilter('active')" data-dt-filter="active" class="dt-filter-btn px-3 py-1 border border-[#f5d061] bg-[#d4af37]/25 text-[#ffe594]">ACTIVE</button>
                    <button onclick="setDevTaskFilter('pending')" data-dt-filter="pending" class="dt-filter-btn px-3 py-1 border border-[#d4af37]/30 bg-[#090704] text-amber-200/80">PENDING <span id="dt-cnt-pending"></span></button>
                    <button onclick="setDevTaskFilter('in_progress')" data-dt-filter="in_progress" class="dt-filter-btn px-3 py-1 border border-[#d4af37]/30 bg-[#090704] text-amber-200/80">IN PROGRESS <span id="dt-cnt-in_progress"></span></button>
                    <button onclick="setDevTaskFilter('on_hold')" data-dt-filter="on_hold" class="dt-filter-btn px-3 py-1 border border-[#d4af37]/30 bg-[#090704] text-amber-200/80">ON HOLD <span id="dt-cnt-on_hold"></span></button>
                    <button onclick="setDevTaskFilter('under_review')" data-dt-filter="under_review" class="dt-filter-btn px-3 py-1 border border-[#d4af37]/30 bg-[#090704] text-amber-200/80">UNDER REVIEW <span id="dt-cnt-under_review"></span></button>
                    <button onclick="setDevTaskFilter('completed')" data-dt-filter="completed" class="dt-filter-btn px-3 py-1 border border-[#d4af37]/30 bg-[#090704] text-amber-200/80">COMPLETED <span id="dt-cnt-completed"></span></button>
                </div>

                <div id="devtasks-list" class="flex-1 overflow-y-auto p-5 space-y-4"></div>
            </section>

            <!-- TAB 2: TASK PROTOCOLS & APPROVALS -->
            <section id="tab-tasks" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex flex-wrap items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Autonomous Task Protocols</h2>
                        <p class="text-xs text-amber-100/60">24/7 Cloud Scheduler runs due protocols even while your PC is offline. Critical ops await operator authorization.</p>
                    </div>
                    <button onclick="runDueTasks()" class="text-xs font-hud tracking-wider px-4 py-2 hud-btn-primary uppercase">
                        ▶ RUN DUE PROTOCOLS
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    <form id="task-form" class="hud-card p-4 grid grid-cols-1 md:grid-cols-12 gap-3">
                        <input name="title" required placeholder="Protocol Directive Title..." class="md:col-span-4 px-3 py-2 hud-input text-sm">
                        <select name="type" class="md:col-span-2 px-3 py-2 hud-input text-sm">
                            <option value="antigravity_plan">🤖 Antigravity Plan</option>
                            <option value="general">General</option>
                            <option value="reminder">Reminder</option>
                            <option value="email_check">Email Sync</option>
                            <option value="youtube_upload">YouTube</option>
                        </select>
                        <input name="scheduled_at" type="datetime-local" class="md:col-span-3 px-3 py-2 hud-input text-xs font-mono-hud">
                        <input name="description" placeholder="Execution parameters..." class="md:col-span-2 px-3 py-2 hud-input text-sm">
                        <button type="submit" class="md:col-span-1 px-3 py-2 hud-btn-primary font-hud text-xs uppercase">ADD</button>
                    </form>

                    <div id="tasks-list" class="space-y-3"></div>
                </div>
            </section>

            <!-- TAB 3: COMMS / GMAIL ASSISTANT -->
            <section id="tab-emails" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex flex-wrap items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Gmail Neural Comms</h2>
                        <p class="text-xs text-amber-100/60">Intercept unread messages, synthesize executive summaries & draft replies for 1-click authorization.</p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="simulateEmail()" class="text-xs font-mono-hud px-3 py-2 hud-btn">
                            + SIMULATE EMAIL
                        </button>
                        <button onclick="syncGmail()" class="text-xs font-hud tracking-wider px-4 py-2 hud-btn-primary uppercase">
                            ↻ SYNC GMAIL
                        </button>
                    </div>
                </div>
                <div id="emails-list" class="flex-1 overflow-y-auto p-5 space-y-4"></div>
            </section>

            <!-- TAB 4: YOUTUBE UPLINK -->
            <section id="tab-youtube" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 bg-[#0e0b06]/75 shrink-0">
                    <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">YouTube Broadcast Uplink</h2>
                    <p class="text-xs text-amber-100/60">Generate high-CTR SEO metadata via Q.U.B.I.T. and schedule automated uploads from Google Drive or local storage.</p>
                </div>

                <div class="flex-1 overflow-y-auto p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-5 space-y-4">
                        <div class="hud-card p-4 space-y-2.5 border-[#f5d061]/45">
                            <div class="text-xs font-hud tracking-widest text-[#ffe28a] uppercase">✨ AI SEO Synthesizer</div>
                            <div class="flex gap-2">
                                <input id="yt-topic" type="text" placeholder="Video topic (e.g. Build QUBIT Personal AI)" class="flex-1 px-3 py-2 hud-input text-xs">
                                <button type="button" onclick="generateYoutubeSeo()" id="yt-seo-btn" class="px-3.5 py-2 hud-btn-primary font-hud text-[11px] uppercase shrink-0">SYNTH</button>
                            </div>
                        </div>

                        <form id="youtube-form" class="hud-card p-4 space-y-3">
                            <div class="text-xs font-hud tracking-widest text-[#f5d061] uppercase">// Queue Broadcast Payload (YouTube + Facebook)</div>
                            <input id="yt-title" name="title" required maxlength="100" placeholder="Video Title" class="w-full px-3 py-2 hud-input text-sm">
                            <textarea id="yt-desc" name="description" rows="3" placeholder="YouTube Description & Hashtags..." class="w-full px-3 py-2 hud-input text-sm"></textarea>
                            <textarea id="yt-fb-caption" name="facebook_caption" rows="2" placeholder="Facebook Caption (optional — defaults to description)" class="w-full px-3 py-2 hud-input text-sm"></textarea>
                            <input id="yt-tags" name="tags" placeholder="SEO Tags (comma separated)" class="w-full px-3 py-2 hud-input text-sm">

                            <div class="flex items-center gap-5 px-3 py-2 bg-[#090704]/70 border border-[#d4af37]/25">
                                <span class="text-[10px] font-mono-hud text-amber-300/80 uppercase">Platforms:</span>
                                <label class="inline-flex items-center gap-1.5 text-xs font-mono-hud text-amber-100 cursor-pointer">
                                    <input type="checkbox" name="platforms[]" value="youtube" checked class="accent-rose-500"> YouTube
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-mono-hud text-amber-100 cursor-pointer">
                                    <input type="checkbox" name="platforms[]" value="facebook" checked class="accent-blue-500"> Facebook Page
                                </label>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">YT Visibility</label>
                                    <select name="privacy_status" class="w-full px-3 py-2 hud-input text-sm">
                                        <option value="private">Private (Safe)</option>
                                        <option value="unlisted">Unlisted</option>
                                        <option value="public">Public</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">Media Source</label>
                                    <select id="yt-source" name="video_source" onchange="toggleYtSource()" class="w-full px-3 py-2 hud-input text-sm">
                                        <option value="google_drive">Google Drive File ID (24/7)</option>
                                        <option value="local">Local Video File</option>
                                    </select>
                                </div>
                            </div>

                            <div id="yt-drive-wrap">
                                <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">Google Drive File ID</label>
                                <input name="drive_file_id" placeholder="e.g. 1AbCdEfGhIjKlMnOpQrStUvWxYz" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                            </div>

                            <div id="yt-file-wrap" class="hidden">
                                <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">Video File (.mp4 / .mov)</label>
                                <input type="file" name="video_file" accept="video/*" class="w-full text-xs text-amber-100 file:mr-3 file:py-1.5 file:px-3 file:border file:border-[#d4af37]/50 file:bg-[#1a1408] file:text-[#ffe28a]">
                            </div>

                            <div>
                                <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">Custom Thumbnail (.jpg / .png — optional)</label>
                                <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-amber-100 file:mr-3 file:py-1.5 file:px-3 file:border file:border-[#d4af37]/50 file:bg-[#1a1408] file:text-[#ffe28a]">
                            </div>

                            <div>
                                <label class="text-[10px] font-mono-hud text-amber-300/75 uppercase block mb-1">Scheduled Launch Time (Optional)</label>
                                <input type="datetime-local" name="scheduled_at" class="w-full px-3 py-2 hud-input text-xs font-mono-hud">
                            </div>

                            <button type="submit" class="w-full py-2.5 hud-btn-primary font-hud text-xs tracking-[0.2em] uppercase">
                                LOCK INTO UPLOAD QUEUE
                            </button>
                        </form>
                    </div>

                    <div class="lg:col-span-7 space-y-3">
                        <div class="text-xs font-hud tracking-widest text-[#f5d061] uppercase">// Active Upload Manifest</div>
                        <div id="youtube-list" class="space-y-3"></div>
                    </div>
                </div>
            </section>

            <!-- TAB 4C: SOCIAL ANALYTICS & DEEP RESEARCH (YOUTUBE + FACEBOOK) -->
            <section id="tab-analytics" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 bg-[#0e0b06]/75 shrink-0 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Social Analytics &amp; Deep Research Lab</h2>
                        <p class="text-xs text-amber-100/60">Date-wise reach, avg watch seconds, retention drop-off curves &amp; permanent A-to-Z archive.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="analytics-updated" class="text-[10px] font-mono-hud text-amber-200/60"></span>
                        <select id="analytics-range" onchange="loadSocialHistory()" class="px-2.5 py-1.5 hud-input text-[11px] font-mono-hud">
                            <option value="7">7 DAYS</option>
                            <option value="30" selected>30 DAYS</option>
                            <option value="90">90 DAYS</option>
                            <option value="0">ALL TIME</option>
                        </select>
                        <button type="button" onclick="saveSocialSnapshotNow()" class="px-3 py-1.5 hud-btn font-mono-hud text-[10px] uppercase">💾 SNAPSHOT</button>
                        <a href="/api/social/analytics/export" class="px-3 py-1.5 hud-btn font-mono-hud text-[10px] uppercase">⬇ CSV</a>
                        <button type="button" id="analytics-refresh-btn" onclick="loadSocialAnalytics(true)" class="px-3.5 py-1.5 hud-btn-primary font-hud text-[11px] tracking-wider uppercase">
                            ↻ REFRESH LIVE
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    <!-- Top 4 KPI Cards -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="hud-card p-4 border-rose-400/35">
                            <div class="text-[10px] font-mono-hud text-rose-300/80 uppercase">YT Subscribers</div>
                            <div id="kpi-yt-subs" class="font-hud text-2xl text-[#ffe28a] mt-1">—</div>
                            <div id="kpi-yt-channel" class="text-[10px] font-mono-hud text-amber-200/60 truncate mt-0.5">YouTube Channel</div>
                        </div>
                        <div class="hud-card p-4 border-rose-400/35">
                            <div class="text-[10px] font-mono-hud text-rose-300/80 uppercase">YT Total Views</div>
                            <div id="kpi-yt-views" class="font-hud text-2xl text-[#ffe28a] mt-1">—</div>
                            <div id="kpi-yt-videos" class="text-[10px] font-mono-hud text-amber-200/60 mt-0.5">0 videos</div>
                        </div>
                        <div class="hud-card p-4 border-sky-400/35">
                            <div class="text-[10px] font-mono-hud text-sky-300/80 uppercase">FB Followers</div>
                            <div id="kpi-fb-followers" class="font-hud text-2xl text-[#ffe28a] mt-1">—</div>
                            <div id="kpi-fb-page" class="text-[10px] font-mono-hud text-amber-200/60 truncate mt-0.5">Facebook Page</div>
                        </div>
                        <div class="hud-card p-4 border-emerald-400/35">
                            <div class="text-[10px] font-mono-hud text-emerald-300/80 uppercase">Archive Records</div>
                            <div id="kpi-fb-count" class="font-hud text-2xl text-[#ffe28a] mt-1">—</div>
                            <div id="kpi-fb-engagement" class="text-[10px] font-mono-hud text-amber-200/60 mt-0.5">0 saved snapshots</div>
                        </div>
                    </div>

                    <!-- YouTube Studio & Facebook Creator Dashboard (28-Day Overview) -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <div class="hud-card p-4 border-rose-400/35 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-hud tracking-widest text-rose-300 uppercase">🎬 YouTube Studio Dashboard</div>
                                <span id="yt-studio-days" class="text-[10px] font-mono-hud text-amber-200/60">LAST 28 DAYS</span>
                            </div>
                            <div id="yt-studio-body" class="text-xs font-mono-hud text-amber-300/60">Loading YouTube Studio data...</div>
                        </div>
                        <div class="hud-card p-4 border-sky-400/35 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-hud tracking-widest text-sky-300 uppercase">📱 Facebook Creator Dashboard</div>
                                <span id="fb-creator-days" class="text-[10px] font-mono-hud text-amber-200/60">LAST 28 DAYS</span>
                            </div>
                            <div id="fb-creator-body" class="text-xs font-mono-hud text-amber-300/60">Loading Facebook Creator data...</div>
                        </div>
                    </div>

                    <!-- Auto Research Insights Strip -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="hud-card p-3.5 border-[#f5d061]/30">
                            <div class="text-[10px] font-mono-hud text-amber-300/70 uppercase">🏆 Top Performing Content</div>
                            <div id="ins-top-video" class="text-xs font-semibold text-amber-50 truncate mt-1">—</div>
                            <div id="ins-top-meta" class="text-[10px] font-mono-hud text-[#ffe28a] mt-0.5">—</div>
                        </div>
                        <div class="hud-card p-3.5 border-emerald-400/30">
                            <div class="text-[10px] font-mono-hud text-emerald-300/80 uppercase">⏰ Best Posting Hour (BD)</div>
                            <div id="ins-best-hour" class="font-hud text-lg text-emerald-300 mt-0.5">—</div>
                            <div id="ins-best-hour-meta" class="text-[10px] font-mono-hud text-amber-200/60">—</div>
                        </div>
                        <div class="hud-card p-3.5 border-sky-400/30">
                            <div class="text-[10px] font-mono-hud text-sky-300/80 uppercase">📅 Best Posting Day</div>
                            <div id="ins-best-day" class="font-hud text-lg text-sky-300 mt-0.5">—</div>
                            <div id="ins-best-day-meta" class="text-[10px] font-mono-hud text-amber-200/60">—</div>
                        </div>
                    </div>

                    <!-- Date-Wise Views & Reach Trend Chart -->
                    <div class="hud-card p-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-hud tracking-widest text-[#f5d061] uppercase">📈 Date-Wise Views &amp; Growth History</div>
                            <div class="flex items-center gap-3 text-[10px] font-mono-hud">
                                <span class="text-sky-300">● FB VIEWS</span>
                                <span class="text-rose-300">● YT VIEWS</span>
                                <span id="history-meta" class="text-amber-200/60"></span>
                            </div>
                        </div>
                        <div id="analytics-trend-chart" class="w-full min-h-[170px] flex items-center justify-center text-xs font-mono-hud text-amber-300/60">
                            Loading daily history...
                        </div>
                    </div>

                    <div id="analytics-body" class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                        <!-- YouTube Column -->
                        <div class="space-y-3">
                            <div class="text-xs font-hud tracking-widest text-rose-300 uppercase">▶ YouTube Videos (Click 🔬 for Retention)</div>
                            <div id="analytics-yt-list" class="space-y-2.5">
                                <div class="p-6 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// Click REFRESH LIVE or open tab to sync YouTube stats</div>
                            </div>
                        </div>

                        <!-- Facebook Column -->
                        <div class="space-y-3">
                            <div class="text-xs font-hud tracking-widest text-sky-300 uppercase">📘 Facebook Videos &amp; Reels (Click 🔬 for Drop-off)</div>
                            <div id="analytics-fb-list" class="space-y-2.5">
                                <div class="p-6 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// Click REFRESH LIVE or open tab to sync Facebook stats</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deep Video Research Modal (Watch Seconds + Retention Curve + Drop-off + History) -->
                <div id="deep-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm items-center justify-center p-4">
                    <div class="hud-card w-full max-w-3xl max-h-[90vh] overflow-y-auto p-5 space-y-4 border-[#f5d061]/60 bg-[#0b0804]">
                        <div class="flex items-start justify-between gap-3 border-b border-[#d4af37]/25 pb-3">
                            <div class="min-w-0">
                                <div id="deep-badge" class="text-[10px] font-mono-hud text-[#f5d061] uppercase">🔬 DEEP RESEARCH</div>
                                <h3 id="deep-title" class="text-sm font-semibold text-amber-50 mt-0.5">Loading...</h3>
                            </div>
                            <button type="button" onclick="closeDeepModal()" class="px-2.5 py-1 border border-[#d4af37]/40 text-amber-200 hover:bg-[#d4af37]/20 text-xs font-mono-hud">✕ CLOSE</button>
                        </div>
                        <div id="deep-content" class="space-y-4 text-xs">
                            <div class="p-8 text-center font-mono-hud text-amber-300/75">⏳ Fetching watch-time &amp; retention curve...</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 4B: GOOGLE CALENDAR & DAILY BRIEFING -->
            <section id="tab-calendar" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex flex-wrap items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Google Calendar &amp; Daily Briefing</h2>
                        <p class="text-xs text-amber-100/60">Manage upcoming meetings, receive 20-minute Telegram reminders, and preview/dispatch your Daily Morning Briefing.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="loadCalendarEvents()" class="text-xs font-mono-hud px-3 py-2 hud-btn">↻ SYNC CALENDAR</button>
                        <button onclick="previewBriefing()" class="text-xs font-mono-hud px-3 py-2 hud-btn">☀ PREVIEW BRIEFING</button>
                        <button onclick="sendBriefingNow()" class="text-xs font-hud tracking-wider px-4 py-2 hud-btn-primary uppercase">📨 SEND BRIEFING TO TELEGRAM</button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    <div id="briefing-preview-box" class="hidden hud-card p-4 border-[#f5d061]/55 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-hud text-xs tracking-[0.18em] text-[#ffe594] uppercase">☀ Today's Daily Briefing</span>
                            <button type="button" onclick="document.getElementById('briefing-preview-box').classList.add('hidden')" class="text-xs font-mono-hud text-amber-300/70">✕</button>
                        </div>
                        <pre id="briefing-preview-text" class="text-xs text-amber-50/90 whitespace-pre-wrap font-sans leading-relaxed"></pre>
                    </div>

                    <form id="calendar-event-form" class="hud-card p-4 grid grid-cols-1 md:grid-cols-6 gap-3">
                        <input name="summary" required placeholder="Meeting / Event title..." class="md:col-span-2 px-3 py-2 hud-input text-sm">
                        <input name="start_time" type="datetime-local" required class="px-3 py-2 hud-input text-sm">
                        <input name="end_time" type="datetime-local" class="px-3 py-2 hud-input text-sm">
                        <input name="location" placeholder="Location or Meet link" class="px-3 py-2 hud-input text-sm">
                        <button type="submit" class="px-4 py-2 hud-btn-primary font-hud text-xs tracking-wider uppercase">+ ADD EVENT</button>
                        <input name="description" placeholder="Optional agenda / notes..." class="md:col-span-6 px-3 py-2 hud-input text-xs">
                    </form>

                    <div id="calendar-events-list" class="space-y-3">
                        <div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// CLICK "SYNC CALENDAR" TO LOAD UPCOMING GOOGLE CALENDAR EVENTS</div>
                    </div>
                </div>
            </section>

            <!-- TAB 4C: LONG-TERM MEMORY VAULT -->
            <section id="tab-memory" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex flex-wrap items-center justify-between gap-2 bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Long-Term Memory &amp; Knowledge Base</h2>
                        <p class="text-xs text-amber-100/60">Pinned &amp; saved notes stay active in Q.U.B.I.T.'s neural memory even after clearing chat history.</p>
                    </div>
                    <input id="memory-search" type="search" oninput="renderMemories()" placeholder="Search memories..." class="px-3 py-1.5 hud-input text-xs w-56">
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    <form id="memory-form" class="hud-card p-4 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                            <input name="title" required placeholder="Memory title (e.g. Fast IT Deploy Server)" class="md:col-span-2 px-3 py-2 hud-input text-sm">
                            <select name="category" class="px-3 py-2 hud-input text-sm">
                                <option value="general">General Note</option>
                                <option value="preference">Personal Preference</option>
                                <option value="project">Project Info</option>
                                <option value="client">Client Detail</option>
                                <option value="credential_note">Non-Secret Config Note</option>
                            </select>
                            <label class="flex items-center gap-2 text-xs font-mono-hud text-[#ffe28a] px-2">
                                <input type="checkbox" name="is_pinned" value="1" class="accent-[#f5d061]">
                                PIN ALWAYS ACTIVE
                            </label>
                        </div>
                        <div class="flex flex-col md:flex-row gap-3">
                            <textarea name="content" rows="2" required placeholder="Details Q.U.B.I.T. should permanently remember..." class="flex-1 px-3 py-2 hud-input text-sm"></textarea>
                            <button type="submit" class="px-5 py-2 hud-btn-primary font-hud text-xs tracking-wider uppercase shrink-0">+ SAVE MEMORY</button>
                        </div>
                    </form>

                    <div id="memories-list" class="space-y-3"></div>
                </div>
            </section>

            @include('partials.vision-tab')

            <!-- TAB 5: ALERT FEED -->
            <section id="tab-notifications" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 flex items-center justify-between bg-[#0e0b06]/75 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">Quantum Alert Feed</h2>
                        <p class="text-xs text-amber-100/60">All telemetry events & approval alerts mirrored live to your Telegram terminal.</p>
                    </div>
                    <button onclick="markAllRead()" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">ACKNOWLEDGE ALL</button>
                </div>
                <div id="notifications-list" class="flex-1 overflow-y-auto p-5 space-y-3"></div>
            </section>

            <!-- TAB 6: SYSTEM CONFIG & INTEGRATIONS -->
            <section id="tab-settings" class="tab-panel flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 border-b border-[#d4af37]/20 bg-[#0e0b06]/75 shrink-0">
                    <h2 class="font-hud text-sm tracking-[0.18em] text-[#f5d061] uppercase">System Configuration & Uplinks</h2>
                    <p class="text-xs text-amber-100/60">Calibrate Q.U.B.I.T. Neural Core, Google OAuth (Gmail/YouTube/Drive), Telegram Relay & 24/7 Cron.</p>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5 max-w-4xl">
                    <form id="settings-form" class="space-y-5">
                        <div class="hud-card p-5 space-y-3">
                            <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">◈ Q.U.B.I.T. Neural Core & Persona</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">OPERATOR NAME</label>
                                    <input name="owner_name" value="{{ $ownerName }}" class="w-full px-3 py-2 hud-input text-sm">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">Q.U.B.I.T. CORE ENGINE</label>
                                    <select name="gemini_model" class="w-full px-3 py-2 hud-input text-sm">
                                        @foreach ($availableModels as $modelId => $label)
                                            <option value="{{ $modelId }}" @selected($currentModel === $modelId)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">Q.U.B.I.T. FEMALE VOICE</label>
                                    <div class="flex gap-1.5">
                                        <select id="voice-select" name="gemini_tts_voice" class="flex-1 px-2.5 py-2 hud-input text-sm">
                                            @foreach ($availableVoices as $voiceId => $voiceLabel)
                                                <option value="{{ $voiceId }}" @selected($currentVoice === $voiceId)>{{ $voiceLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" onclick="previewSelectedVoice()" title="Test Voice" class="px-2.5 py-2 hud-btn text-xs font-mono-hud">▶</button>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">Q.U.B.I.T. TURBO KEY (PRIMARY)</label>
                                    <input name="groq_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">STUDIO HD VOICE KEY (ELEVENLABS — FREE)</label>
                                    <input name="elevenlabs_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Optional: elevenlabs.io free key for ultra-real voice" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">Q.U.B.I.T. BACKUP / NEURAL KEY</label>
                                    <input name="gemini_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">LOCAL OLLAMA URL (OFFLINE QUBIT-BANGLA-3B)</label>
                                    <input name="ollama_url" value="{{ $ollamaUrl }}" placeholder="http://127.0.0.1:11434" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div class="text-[11px] font-mono-hud text-amber-200/65 bg-[#090704]/70 border border-[#d4af37]/20 px-3 py-2">
                                    Offline command: <code class="text-[#ffe28a]">ollama create qubit-bangla -f "ml/Modelfile"</code>
                                </div>
                            </div>
                            <div>
                                <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">CUSTOM DIRECTIVES / PERSONALITY RULES</label>
                                <textarea name="custom_instructions" rows="3" placeholder="e.g., Address me as Sir/Boss in stylish Banglish as Qubit. Draft concise professional replies for sponsor emails." class="w-full px-3 py-2 hud-input text-sm">{{ $customInstructions }}</textarea>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">◈ Google OAuth (Gmail + Calendar + YouTube + Drive)</div>
                                <div class="flex gap-2">
                                    @if ($googleConnected)
                                        <button type="button" onclick="disconnectGoogle()" class="text-xs font-mono-hud px-3 py-1.5 border border-rose-500/40 bg-rose-950/40 text-rose-300">DISCONNECT</button>
                                    @endif
                                    <a href="{{ route('google.connect') }}" class="text-xs font-hud tracking-wider px-4 py-1.5 hud-btn-primary uppercase">
                                        {{ $googleConnected ? 'RECONNECT GOOGLE' : 'CONNECT GOOGLE' }}
                                    </a>
                                </div>
                            </div>
                            <div class="text-xs font-mono-hud text-amber-200/75">
                                Authorised Redirect URI:
                                <code class="block mt-1 p-2 bg-[#090704] border border-[#d4af37]/30 text-[#ffe28a] select-all">{{ $googleRedirectUri }}</code>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">GOOGLE CLIENT ID</label>
                                    <input name="google_client_id" value="{{ $googleClientId }}" placeholder="xxxx.apps.googleusercontent.com" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">GOOGLE CLIENT SECRET</label>
                                    <input name="google_client_secret" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Click only to update secret" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">◈ Facebook Page Auto-Upload (Graph API v21.0)</div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-mono-hud px-2 py-0.5 border {{ $facebookConfigured ? 'border-emerald-400/50 bg-emerald-950/40 text-emerald-300' : 'border-[#d4af37]/40 bg-[#d4af37]/10 text-[#ffe28a]' }}">
                                        {{ $facebookConfigured ? 'PAGE LINKED' : 'NOT CONFIGURED' }}
                                    </span>
                                    <button type="button" onclick="testFacebook()" class="text-xs font-hud tracking-wider px-3.5 py-1.5 hud-btn-primary uppercase">TEST PAGE</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">FACEBOOK PAGE ID</label>
                                    <input name="facebook_page_id" value="{{ $facebookPageId }}" placeholder="e.g. 123456789012345" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">PAGE ACCESS TOKEN (LONG-LIVED)</label>
                                    <input name="facebook_page_access_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ $facebookConfigured ? 'Configured — click only to replace' : 'Paste EAA... Page Access Token' }}" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                            <div class="text-[11px] font-mono-hud text-amber-200/65">
                                Required Meta permissions: <code class="text-[#ffe28a]">pages_manage_posts</code>, <code class="text-[#ffe28a]">pages_read_engagement</code>, <code class="text-[#ffe28a]">publish_video</code>.
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">🗺️ Google Maps API (Places, Live Traffic &amp; Directions)</div>
                                <span class="text-[10px] font-mono-hud px-2 py-0.5 border {{ $googleMapsConfigured ? 'border-emerald-400/50 bg-emerald-950/40 text-emerald-300' : 'border-[#d4af37]/40 bg-[#d4af37]/10 text-[#ffe28a]' }}">
                                    {{ $googleMapsConfigured ? 'GOOGLE MAPS LINKED' : 'FREE OSM MODE (ADD KEY FOR LIVE TRAFFIC)' }}
                                </span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">GOOGLE MAPS API KEY (AIza...)</label>
                                    <input name="google_maps_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ $googleMapsConfigured ? 'Configured — click only to replace' : 'Paste AIza... key from Google Cloud Console' }}" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div class="text-[11px] font-mono-hud text-amber-200/70 bg-[#090704]/70 border border-[#d4af37]/20 px-3 py-2">
                                    Enable <strong class="text-[#ffe28a]">Places API (New)</strong> + <strong class="text-[#ffe28a]">Directions API</strong> in Google Cloud Console. Without a key, free OpenStreetMap/OSRM fallback still works!
                                </div>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">◈ Telegram Remote Relay</div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="detectTelegramChat()" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">AUTO-DETECT ID</button>
                                    <button type="button" onclick="testTelegram()" class="text-xs font-hud tracking-wider px-3.5 py-1.5 hud-btn-primary uppercase">PING TEST</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">BOT TOKEN</label>
                                    <input name="telegram_bot_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">OPERATOR CHAT ID</label>
                                    <input name="telegram_chat_id" value="{{ $telegramChatId }}" placeholder="e.g. 8537645733" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                            <div class="text-xs font-mono-hud text-amber-200/75">
                                Webhook Uplink: <code class="px-1.5 py-0.5 bg-[#090704] text-[#ffe28a] select-all">{{ $telegramWebhookUrl }}</code>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">◈ DevTask Portal Bridge (devtask.fastit.com.bd)</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">PORTAL URL</label>
                                    <input name="devtask_url" value="{{ $devtaskUrl }}" placeholder="https://devtask.fastit.com.bd" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">LOGIN EMAIL</label>
                                    <input name="devtask_email" value="{{ $devtaskEmail }}" placeholder="your@email.com" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">LOGIN PASSWORD</label>
                                    <input name="devtask_password" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to change" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">☀ Automated Daily Morning Briefing</div>
                                <button type="button" onclick="sendBriefingNow()" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">SEND BRIEFING NOW</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                                <label class="flex items-center gap-2.5 text-sm text-amber-100 cursor-pointer">
                                    <input type="checkbox" name="briefing_enabled" value="1" @checked($briefingEnabled) class="w-4 h-4 accent-[#f5d061]">
                                    <span>Enable automatic daily briefing via Cron &amp; Telegram</span>
                                </label>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-amber-300/75 block mb-1">DAILY DISPATCH TIME (LOCAL)</label>
                                    <input name="briefing_time" type="time" value="{{ $briefingTime }}" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="px-6 py-2.5 hud-btn-primary font-hud text-xs tracking-[0.2em] uppercase">
                            COMMIT SYSTEM CONFIG
                        </button>
                    </form>

                    <!-- Mobile Phone App (PWA & Android APK Guide) -->
                    <div class="hud-card p-5 space-y-3 border-[#f5d061]/45">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-hud text-xs tracking-[0.18em] text-[#f5d061] uppercase">📱 Mobile Phone App (Android &amp; iPhone)</div>
                            <button type="button" onclick="installQubitApp()" class="text-xs font-hud tracking-wider px-4 py-1.5 hud-btn-primary uppercase">
                                📲 INSTALL ON THIS DEVICE
                            </button>
                        </div>
                        <p class="text-xs text-amber-100/75 leading-relaxed">
                            Q.U.B.I.T. এখন একটি সম্পূর্ণ <strong>Installable Mobile App (PWA)</strong> — ফোনে Chrome (Android) বা Safari (iPhone) দিয়ে আপনার লাইভ HTTPS লিংকে ঢুকে <strong>INSTALL APP</strong> বা <strong>Add to Home Screen</strong> চাপলেই ফোনের হোম স্ক্রিনে ফুল-স্ক্রিন অ্যাপ হিসেবে ইনস্টল হয়ে যাবে।
                        </p>
                        <div class="text-xs font-mono-hud text-amber-200/80 space-y-1">
                            <div>App URL: <code class="px-1.5 py-0.5 bg-[#090704] border border-[#d4af37]/30 text-[#ffe28a] select-all">{{ url('/') }}</code></div>
                            <div class="text-[11px] text-amber-200/60">APK ফাইল চাইলে লাইভ HTTPS ডোমেইনে হোস্ট করার পর <code>pwabuilder.com</code>-এ এই URL দিয়ে ১ মিনিটেই Android <code>.apk</code> ডাউনলোড করতে পারবেন।</div>
                        </div>
                    </div>

                    <!-- 24/7 Cron Heartbeat -->
                    <div class="hud-card p-5 space-y-2 border-emerald-400/35">
                        <div class="font-hud text-xs tracking-[0.18em] text-emerald-300 uppercase">☁ 24/7 Cloud Heartbeat URL</div>
                        <p class="text-xs text-amber-100/70">Ping this endpoint every minute (or via cPanel Cron) to keep Q.U.B.I.T. executing tasks while your PC is offline:</p>
                        <code class="block p-2.5 bg-[#090704] border border-emerald-500/30 text-emerald-300 text-xs font-mono-hud select-all break-all">{{ $cronUrl }}</code>
                    </div>

                    <!-- Security Credentials -->
                    <form id="account-form" class="hud-card p-5 space-y-3">
                        <div class="font-hud text-xs tracking-[0.18em] text-[#ffe28a] uppercase">🔐 Operator Security Override</div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input name="name" value="{{ auth()->user()->name }}" required placeholder="Operator Name" class="px-3 py-2 hud-input text-sm">
                            <input name="email" type="email" value="{{ auth()->user()->email }}" required placeholder="Operator Email" class="px-3 py-2 hud-input text-sm font-mono-hud">
                            <input name="password" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="New Passcode (optional)" class="px-3 py-2 hud-input text-sm font-mono-hud">
                        </div>
                        <button type="submit" class="px-4 py-2 hud-btn font-hud text-xs tracking-wider uppercase">
                            UPDATE CREDENTIALS
                        </button>
                    </form>
                </div>
            </section>
        </main>

        <!-- RIGHT QUANTUM QUBIT GOLD CORE TELEMETRY PANEL -->
        <aside id="qubit-side-panel" class="hidden lg:flex w-72 bg-[#0a0804]/62 backdrop-blur-md border-l border-[#d4af37]/30 flex-col p-4 gap-4 shrink-0 overflow-y-auto">
            <!-- Animated 24K Gold Q.U.B.I.T. Mini Companion Robot -->
            <div id="qubit-core-box" class="hud-card p-5 flex flex-col items-center text-center">
                <div class="talk-hide text-[10px] font-mono-hud tracking-[0.25em] text-[#f5d061]/85 uppercase mb-2">
                    Q.U.B.I.T. // COMPANION ONLINE
                </div>
                <div class="my-1">
                    @include('partials.qubit-robot', ['size' => 'lg'])
                </div>

                <!-- Gold Equalizer Bars -->
                <div id="qubit-eq" class="talk-hide flex items-end justify-center gap-1.5 h-6 mt-2">
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                </div>

                <div id="qubit-state-label" class="talk-hide font-hud text-xs tracking-[0.22em] text-[#ffe28a] mt-2">
                    STANDBY // READY
                </div>
                <div class="talk-hide text-[11px] font-mono-hud text-amber-200/60 mt-1">
                    Click me to say hi, Sobuj! 💛
                </div>
            </div>

            <!-- Live Metrics Grid -->
            <div class="talk-hide grid grid-cols-2 gap-2.5 font-mono-hud">
                <div class="hud-card p-3">
                    <div class="text-[10px] text-amber-300/70">PENDING</div>
                    <div id="hud-stat-pending" class="font-hud text-xl text-[#f5d061] mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-amber-200/80">APPROVALS</div>
                    <div id="hud-stat-approval" class="font-hud text-xl text-[#ffe594] mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-amber-300/70">UNREAD MAIL</div>
                    <div id="hud-stat-emails" class="font-hud text-xl text-amber-200 mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-rose-400/80">YT QUEUE</div>
                    <div id="hud-stat-yt" class="font-hud text-xl text-rose-300 mt-0.5">0</div>
                </div>
            </div>

            <!-- Live Telemetry Log -->
            <div class="talk-hide hud-card p-3.5 flex-1 flex flex-col min-h-[150px]">
                <div class="text-[10px] font-hud tracking-[0.2em] text-[#f5d061] uppercase mb-2 pb-1.5 border-b border-[#d4af37]/25">
                    // LIVE TELEMETRY LOG
                </div>
                <div id="telemetry-log" class="space-y-2 text-[11px] font-mono-hud text-amber-100/80 overflow-y-auto flex-1">
                    <div class="text-amber-300/60">&gt; Q.U.B.I.T. core initialized.</div>
                    <div class="text-amber-300/60">&gt; Standing by for directives...</div>
                </div>
            </div>
        </aside>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        let state = null;
        let voiceReplyEnabled = localStorage.getItem('qubit_voice_on') !== '0';
        let devTaskFilter = 'active';
        let currentAudio = new Audio();

        // Sync initial voice toggle button state
        (function initVoiceBtn() {
            const ic = document.getElementById('voice-toggle-icon');
            const lb = document.getElementById('voice-toggle-label');
            if (ic) ic.textContent = voiceReplyEnabled ? '🔊' : '🔇';
            if (lb) lb.textContent = voiceReplyEnabled ? 'HD VOICE ON' : 'VOICE OFF';
        })();

        // Unlock browser audio channel on user gesture so instant reply playback is NEVER blocked
        function unlockAudioChannel() {
            try {
                if (currentAudio && currentAudio.paused && !currentAudio.src) {
                    currentAudio.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
                    currentAudio.play().then(() => { currentAudio.pause(); currentAudio.currentTime = 0; }).catch(() => {});
                }
            } catch (e) {}
        }

        function updateHudClock() {
            const now = new Date();
            const t = document.getElementById('hud-time');
            const d = document.getElementById('hud-date');
            if (t) t.textContent = now.toLocaleTimeString('en-GB', { hour12: false });
            if (d) d.textContent = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).toUpperCase();
        }
        updateHudClock();
        setInterval(updateHudClock, 1000);

        function setQubitMode(mode, text) {
            const box = document.getElementById('qubit-core-box');
            const eq = document.getElementById('qubit-eq');
            const label = document.getElementById('qubit-state-label');
            if (!box || !label) return;
            box.classList.toggle('qubit-busy', mode === 'busy' || mode === 'listening');
            eq?.classList.toggle('eq-active', mode === 'busy' || mode === 'speaking' || mode === 'listening');
            label.textContent = text;
            if (typeof window.setQubitRobotMood === 'function') {
                window.setQubitRobotMood(mode);
            }
        }

        function pushTelemetry(line) {
            const log = document.getElementById('telemetry-log');
            if (!log) return;
            const time = new Date().toLocaleTimeString('en-GB', { hour12: false });
            const div = document.createElement('div');
            div.className = 'text-amber-100/90 border-l-2 border-[#f5d061]/70 pl-2';
            div.textContent = `[${time}] ${line}`;
            log.prepend(div);
            while (log.children.length > 14) log.removeChild(log.lastChild);
        }

        function stopAudioPlayback() {
            if (currentAudio) {
                currentAudio.pause();
                currentAudio.currentTime = 0;
            }
            if ('speechSynthesis' in window) window.speechSynthesis.cancel();
            setQubitMode('idle', 'STANDBY // READY');
        }

        function findNaturalBanglaVoice() {
            if (!('speechSynthesis' in window)) return null;
            const voices = window.speechSynthesis.getVoices() || [];
            // Prioritize Microsoft Edge's real human Bangladeshi female voice (Nabanita Natural) or Tanishaa Natural
            return voices.find(v => /nabanita/i.test(v.name))
                || voices.find(v => /tanishaa/i.test(v.name))
                || voices.find(v => /natural/i.test(v.name) && /bn|bengali|bangla/i.test(v.lang + v.name));
        }

        // Preload voices list on browser startup
        if ('speechSynthesis' in window) {
            window.speechSynthesis.getVoices();
            window.speechSynthesis.onvoiceschanged = () => window.speechSynthesis.getVoices();
        }

        let _happyResetTimer = null;
        let _audioCtx = null;
        let _audioAnalyser = null;
        let _audioDataArr = null;
        let _audioMeterRaf = null;

        function detectReplySpeechTone(text) {
            const s = String(text || '');
            if (/(দুঃখিত|সরি|sorry|পারিনি|সমস্যা|error|ব্যর্থ|পাইনি|পেলাম না)/i.test(s)) return 'empathetic';
            if (/(অভিনন্দন|দারুণ|আলহামদুলিল্লাহ|ভালো আছি|হাহা|স্বাগতম|চমৎকার|🎉|😊|💛|❤️|awesome|great|congrats)/i.test(s)) return 'cheerful';
            return 'warm';
        }

        function ensureAudioLipSyncAnalyser() {
            try {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (!AC || !currentAudio) return;
                if (!_audioCtx) {
                    _audioCtx = new AC();
                    const src = _audioCtx.createMediaElementSource(currentAudio);
                    _audioAnalyser = _audioCtx.createAnalyser();
                    _audioAnalyser.fftSize = 256;
                    _audioAnalyser.smoothingTimeConstant = 0.55;
                    src.connect(_audioAnalyser);
                    _audioAnalyser.connect(_audioCtx.destination);
                    _audioDataArr = new Uint8Array(_audioAnalyser.frequencyBinCount);
                }
                if (_audioCtx.state === 'suspended') {
                    _audioCtx.resume().catch(() => {});
                }
            } catch (_) {}
        }

        function startAudioLipSyncMeter() {
            cancelAnimationFrame(_audioMeterRaf);
            if (!_audioAnalyser || !_audioDataArr) return;
            function pump() {
                if (!currentAudio || currentAudio.paused || currentAudio.ended) {
                    if (typeof window.setQubitAudioEnergy === 'function') window.setQubitAudioEnergy(0);
                    return;
                }
                _audioAnalyser.getByteTimeDomainData(_audioDataArr);
                let sumSq = 0;
                for (let i = 0; i < _audioDataArr.length; i++) {
                    const v = (_audioDataArr[i] - 128) / 128;
                    sumSq += v * v;
                }
                const rms = Math.sqrt(sumSq / _audioDataArr.length);
                // Map real voice loudness into smooth 0..1 lip-opening energy
                const energy = Math.min(1, Math.max(0, (rms - 0.015) * 6.5));
                if (typeof window.setQubitAudioEnergy === 'function') {
                    window.setQubitAudioEnergy(energy);
                }
                _audioMeterRaf = requestAnimationFrame(pump);
            }
            _audioMeterRaf = requestAnimationFrame(pump);
        }

        function flashQubitHappy(ms = 2200) {
            clearTimeout(_happyResetTimer);
            setQubitMode('happy', 'STANDBY // READY');
            _happyResetTimer = setTimeout(() => {
                if (window._qubitCurrentMood === 'happy') {
                    setQubitMode('idle', 'STANDBY // READY');
                }
            }, ms);
        }

        function playNaturalBanglaSpeech(spokenText) {
            const voice = findNaturalBanglaVoice();
            if (!voice || !spokenText) return false;
            stopAudioPlayback();
            if (typeof window.setQubitSpeechTone === 'function') {
                window.setQubitSpeechTone(detectReplySpeechTone(spokenText));
            }
            const utter = new SpeechSynthesisUtterance(spokenText);
            utter.voice = voice;
            utter.lang = voice.lang || 'bn-BD';
            utter.rate = 0.99;
            utter.pitch = 1.02;
            utter.onstart = () => setQubitMode('speaking', 'SPEAKING // REAL BN');
            utter.onboundary = () => {
                if (typeof window.pulseQubitSpeechWord === 'function') {
                    window.pulseQubitSpeechWord(0.55 + Math.random() * 0.45);
                }
            };
            utter.onend = () => flashQubitHappy(2200);
            utter.onerror = () => setQubitMode('idle', 'STANDBY // READY');
            window.speechSynthesis.speak(utter);
            pushTelemetry(`Speaking (${voice.name.split(' ')[1] || 'Nabanita'} Natural)`);
            return true;
        }

        function playBase64Audio(base64Data, mimeType = 'audio/mpeg', voiceLabel = 'Qubit Bangla Female', isFallback = false, spokenText = '') {
            // If server returned the basic MP3 fallback AND browser has real human Nabanita Natural (Microsoft Edge!), use Nabanita!
            if (isFallback && spokenText && playNaturalBanglaSpeech(spokenText)) {
                return true;
            }
            if (!base64Data) return false;
            stopAudioPlayback();
            if (typeof window.setQubitSpeechTone === 'function') {
                window.setQubitSpeechTone(detectReplySpeechTone(spokenText));
            }
            ensureAudioLipSyncAnalyser();
            currentAudio.src = `data:${mimeType};base64,${base64Data}`;
            currentAudio.onplay = () => {
                setQubitMode('speaking', 'SPEAKING // LIVE');
                startAudioLipSyncMeter();
            };
            currentAudio.onended = () => {
                cancelAnimationFrame(_audioMeterRaf);
                if (typeof window.setQubitAudioEnergy === 'function') window.setQubitAudioEnergy(0);
                flashQubitHappy(2200);
            };
            currentAudio.onerror = () => {
                cancelAnimationFrame(_audioMeterRaf);
                setQubitMode('idle', 'STANDBY // READY');
            };
            currentAudio.play().catch(() => {
                showToast('Click 🔊 on the message to hear voice.', 'info');
                setQubitMode('idle', 'STANDBY // READY');
            });
            pushTelemetry(`Speaking (${voiceLabel})`);
            return true;
        }

        function toggleVoiceReply() {
            voiceReplyEnabled = !voiceReplyEnabled;
            localStorage.setItem('qubit_voice_on', voiceReplyEnabled ? '1' : '0');
            document.getElementById('voice-toggle-icon').textContent = voiceReplyEnabled ? '🔊' : '🔇';
            document.getElementById('voice-toggle-label').textContent = voiceReplyEnabled ? 'HD VOICE ON' : 'VOICE OFF';
            if (voiceReplyEnabled) unlockAudioChannel();
            showToast(voiceReplyEnabled ? 'Q.U.B.I.T. Real Bangla Voice ON' : 'Voice Muted', 'info');
            if (!voiceReplyEnabled) stopAudioPlayback();
        }

        async function speakText(text, forcePlay = false, overrideVoice = null) {
            if (!forcePlay && !voiceReplyEnabled) return;
            unlockAudioChannel();
            stopAudioPlayback();
            setQubitMode('busy', 'SYNTHESIZING // VOICE');

            const payload = { text: String(text) };
            if (overrideVoice) payload.voice = overrideVoice;

            const res = await api('/api/tts', { method: 'POST', body: payload });
            if (res.ok && res.audio_base64) {
                playBase64Audio(res.audio_base64, res.mime_type || 'audio/mpeg', res.voice || 'Qubit Studio', !!res.is_fallback, res.spoken_text || text);
            } else if (res.spoken_text && playNaturalBanglaSpeech(res.spoken_text)) {
                // Played via Nabanita Natural
            } else {
                setQubitMode('idle', 'STANDBY // READY');
                if (forcePlay) showToast(res.error || 'Voice synthesis unavailable', 'error');
            }
        }

        function previewSelectedVoice() {
            const v = document.getElementById('voice-select')?.value || 'Aoede';
            speakText('আসসালামু আলাইকুম সবুজ! আমি কিউবিট, তোমার পার্সোনাল এআই সঙ্গী। এখন থেকে আমি একদম মানুষের মতো স্বাভাবিক বাংলায় তোমার সাথে কথা বলব।', true, v);
        }

        function formatBubbleText(raw) {
            let safe = esc(raw);
            // Remove ugly markdown horizontal rules & ### heading hashes
            safe = safe.replace(/^#{1,6}\s*/gm, '');
            safe = safe.replace(/^[-*_]{3,}\s*$/gm, '');
            // Format [text](url) links
            safe = safe.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" class="text-[#ffe594] underline hover:text-white">$1</a>');
            // Format **bold** and `code`
            safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong class="text-[#ffe594] font-semibold">$1</strong>');
            safe = safe.replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 bg-[#090704] border border-[#d4af37]/30 text-[#ffe28a] font-mono-hud text-xs">$1</code>');
            return safe.trim();
        }

        let mediaRecorder = null;
        let audioChunks = [];
        let micStream = null;
        let micAutoStopTimer = null;
        let activeRecognition = null;
        let preferWhisperFallback = false;

        function resetMicButton() {
            const btn = document.getElementById('mic-btn');
            if (!btn) return;
            btn.textContent = '🎤';
            btn.classList.remove('border-rose-500', 'bg-rose-600/30', 'text-rose-200', 'animate-pulse');
        }

        function setMicRecordingUi(label) {
            const btn = document.getElementById('mic-btn');
            if (btn) {
                btn.textContent = '⏹';
                btn.classList.add('border-rose-500', 'bg-rose-600/30', 'text-rose-200', 'animate-pulse');
            }
            setQubitMode('listening', label);
        }

        async function startVoiceInput() {
            unlockAudioChannel();
            if (!document.body.classList.contains('talk-mode')) setTalkMode(true);

            // Stop active live SpeechRecognition if currently listening
            if (activeRecognition) {
                try { activeRecognition.stop(); } catch (_) {}
                activeRecognition = null;
                resetMicButton();
                setQubitMode('idle', 'STANDBY // READY');
                return;
            }

            // Stop active MediaRecorder if currently recording
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                clearTimeout(micAutoStopTimer);
                mediaRecorder.stop();
                return;
            }

            stopAudioPlayback();

            // ENGINE 1 (Best for Chrome / Edge / Android): Google Live Bangladeshi Bangla SpeechRecognition (bn-BD)
            // Streams words live as you speak, auto-stops cleanly on pause, ~98% accurate for Bangla + Banglish!
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const isIOS = /iP(hone|ad|od)/i.test(navigator.userAgent);
            if (SpeechRecognition && !preferWhisperFallback && !isIOS) {
                try {
                    const rec = new SpeechRecognition();
                    rec.lang = 'bn-BD';
                    rec.interimResults = true;
                    rec.maxAlternatives = 1;
                    rec.continuous = false;

                    let finalTranscript = '';
                    let latestInterim = '';
                    let submitted = false;
                    activeRecognition = rec;

                    setMicRecordingUi('LISTENING // BANGLA LIVE');
                    pushTelemetry('Live Bangla Mic listening (bn-BD)...');
                    showToast('Bolo Sobuj! Kotha shesh hole automatic send hobe.', 'info');

                    rec.onresult = (e) => {
                        let interim = '';
                        for (let i = e.resultIndex; i < e.results.length; i++) {
                            const chunk = e.results[i][0]?.transcript || '';
                            if (e.results[i].isFinal) {
                                finalTranscript += (finalTranscript ? ' ' : '') + chunk;
                            } else {
                                interim += chunk;
                            }
                        }
                        latestInterim = interim;
                        const preview = (finalTranscript + ' ' + interim).trim();
                        if (preview) {
                            document.getElementById('chat-input').value = preview;
                        }
                    };

                    rec.onerror = (e) => {
                        activeRecognition = null;
                        resetMicButton();
                        if (e.error === 'not-allowed' || e.error === 'service-not-allowed') {
                            setQubitMode('idle', 'STANDBY // READY');
                            showToast('Mic permission allow korun (browser lock icon).', 'error');
                            return;
                        }
                        if (e.error === 'no-speech') {
                            setQubitMode('idle', 'STANDBY // READY');
                            showToast('Kono voice shona jayni — mic-er kache abar bolun.', 'info');
                            return;
                        }
                        // Network or browser ASR error -> switch cleanly to HD Whisper v3 Bangla engine
                        preferWhisperFallback = true;
                        pushTelemetry('Switching to HD Whisper Bangla engine...');
                        startWhisperMicRecording();
                    };

                    rec.onend = () => {
                        activeRecognition = null;
                        resetMicButton();
                        const text = (finalTranscript || latestInterim).trim();
                        if (!submitted && text !== '') {
                            submitted = true;
                            document.getElementById('chat-input').value = text;
                            pushTelemetry('Heard: ' + text.slice(0, 45));
                            document.getElementById('chat-form').requestSubmit();
                        } else if (!submitted) {
                            setQubitMode('idle', 'STANDBY // READY');
                        }
                    };

                    rec.start();
                    return;
                } catch (_) {
                    activeRecognition = null;
                    preferWhisperFallback = true;
                }
            }

            // ENGINE 2 (iPhone Safari / Firefox / Fallback): HD MediaRecorder -> Server Whisper Large v3 (locked to bn)
            await startWhisperMicRecording();
        }

        async function startWhisperMicRecording() {
            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && typeof MediaRecorder !== 'undefined')) {
                return showToast('Mic not supported in this browser.', 'error');
            }

            try {
                micStream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                        channelCount: 1,
                    }
                });

                const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                    ? 'audio/webm;codecs=opus'
                    : (MediaRecorder.isTypeSupported('audio/webm')
                        ? 'audio/webm'
                        : (MediaRecorder.isTypeSupported('audio/mp4') ? 'audio/mp4' : ''));

                audioChunks = [];
                mediaRecorder = mimeType ? new MediaRecorder(micStream, { mimeType }) : new MediaRecorder(micStream);

                mediaRecorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) audioChunks.push(e.data);
                };

                mediaRecorder.onstop = async () => {
                    resetMicButton();
                    if (micStream) {
                        micStream.getTracks().forEach(t => t.stop());
                        micStream = null;
                    }

                    const actualMime = mediaRecorder.mimeType || mimeType || 'audio/webm';
                    const ext = actualMime.includes('mp4') ? 'm4a' : (actualMime.includes('ogg') ? 'ogg' : 'webm');
                    const blob = new Blob(audioChunks, { type: actualMime });
                    if (blob.size < 1200) {
                        setQubitMode('idle', 'STANDBY // READY');
                        return showToast('Voice khub choto chilo — abar bolun.', 'info');
                    }

                    setQubitMode('busy', 'TRANSCRIBING // BANGLA HD');
                    pushTelemetry('Transcribing Bangla voice (Whisper v3)...');

                    const fd = new FormData();
                    fd.append('audio', blob, `command.${ext}`);

                    const res = await api('/api/stt', { method: 'POST', body: fd });
                    if (res.ok && res.text && res.text.trim() !== '') {
                        document.getElementById('chat-input').value = res.text.trim();
                        pushTelemetry('Heard: ' + res.text.trim().slice(0, 45));
                        document.getElementById('chat-form').requestSubmit();
                    } else {
                        setQubitMode('idle', 'STANDBY // READY');
                        showToast(res.error || 'Voice clear shona jayni — abar try korun.', 'error');
                    }
                };

                mediaRecorder.start(250);
                setMicRecordingUi('RECORDING // CLICK ⏹');
                pushTelemetry('HD Bangla Mic recording...');
                showToast('Bolun... Shesh hole ⏹ click korun!', 'info');

                micAutoStopTimer = setTimeout(() => {
                    if (mediaRecorder && mediaRecorder.state === 'recording') mediaRecorder.stop();
                }, 15000);
            } catch (err) {
                resetMicButton();
                setQubitMode('idle', 'STANDBY // READY');
                showToast('Mic permission allow korun (browser lock icon).', 'error');
            }
        }

        function showToast(msg, type = 'info') {
            const el = document.getElementById('toast');
            el.textContent = (type === 'error' ? '[ALERT] ' : type === 'success' ? '[OK] ' : '[QUBIT] ') + msg;
            el.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 border text-xs font-mono-hud shadow-2xl max-w-sm ' + (
                type === 'error' ? 'bg-rose-950/95 border-rose-500/60 text-rose-200' :
                type === 'success' ? 'bg-emerald-950/95 border-emerald-400/60 text-emerald-200' :
                'bg-[#171106]/95 border-[#f5d061]/60 text-[#ffe594]'
            );
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => el.classList.add('hidden'), 4200);
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
        }

        async function api(url, options = {}) {
            const headers = { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', ...(options.headers || {}) };
            if (options.body && !(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.body);
            }
            try {
                const res = await fetch(url, { ...options, headers });
                if (res.status === 419) {
                    setTimeout(() => location.reload(), 1400);
                    return { ok: false, error: 'Session expired (419) — refreshing page...' };
                }
                const data = await res.json().catch(() => ({ ok: false, error: `Server timeout or invalid response (HTTP ${res.status})` }));
                if (!res.ok) {
                    data.ok = false;
                    if (!data.error) {
                        data.error = data.message || `Server Error (HTTP ${res.status})`;
                    }
                }
                return data;
            } catch (err) {
                return { ok: false, error: 'Network/timeout error — please try again.' };
            }
        }

        // Navigation Tabs
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tab = btn.dataset.tab;
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                document.getElementById('tab-' + tab).classList.add('active');
                if (tab === 'calendar' && !window._calendarLoaded) {
                    loadCalendarEvents();
                }
                if (tab === 'vision' && typeof loadKnownFaces === 'function') {
                    loadKnownFaces();
                }
                if (tab === 'analytics' && !window._analyticsLoaded) {
                    loadSocialAnalytics();
                }
            });
        });

        async function loadState() {
            const data = await api('/api/state');
            if (!data.ok) return;
            state = data;
            renderAll();
        }

        function setBadge(id, count) {
            const el = document.getElementById(id);
            if (!el) return;
            if (count > 0) {
                el.textContent = count;
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        }

        function renderAll() {
            if (!state) return;
            document.getElementById('sidebar-model').textContent = state.status.model_label || 'QUBIT-v3.5 TURBO';
            if (typeof updateAgyRunnerButton === 'function') updateAgyRunnerButton(!!state.status?.antigravity_runner_enabled);
            setBadge('badge-devtasks', state.stats.devtask_active || 0);
            setBadge('badge-tasks', state.stats.pending_tasks + state.stats.awaiting_approval);
            setBadge('badge-emails', state.stats.unread_emails);
            setBadge('badge-memories', state.stats.memories_count || 0);
            setBadge('badge-youtube', state.stats.youtube_queue);
            setBadge('badge-notifs', state.stats.unread_notifications);

            const setTxt = (id, val) => { const e = document.getElementById(id); if (e) e.textContent = val; };
            setTxt('stat-approvals', state.stats.awaiting_approval);
            setTxt('stat-completed', state.stats.completed_tasks);
            setTxt('hud-stat-pending', state.stats.pending_tasks);
            setTxt('hud-stat-approval', state.stats.awaiting_approval);
            setTxt('hud-stat-emails', state.stats.unread_emails);
            setTxt('hud-stat-yt', state.stats.youtube_queue);

            renderChat();
            renderDevTasks();
            renderTasks();
            renderEmails();
            renderMemories();
            renderYoutube();
            renderNotifications();
        }

        function renderChat() {
            const container = document.getElementById('chat-messages');
            if (!state.messages.length) {
                container.innerHTML = `
                    <div class="max-w-lg mx-auto mt-8 text-center space-y-3 hud-card p-7">
                        <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
                            <div class="qubit-ring-1 absolute inset-0 rounded-full border border-dashed border-[#d4af37]/75"></div>
                            <div class="qubit-ring-2 absolute inset-2 rounded-full border-2 border-t-[#ffe594] border-b-[#9c741a] border-l-transparent border-r-transparent"></div>
                            <div class="qubit-core-orb w-8 h-8 rounded-full bg-gradient-to-br from-[#fff5cc] to-[#d4af37]"></div>
                        </div>
                        <h3 class="font-hud text-base tracking-[0.22em] text-[#f5d061] uppercase">Q.U.B.I.T. Online, {{ $ownerName }}.</h3>
                        <p class="text-sm text-amber-100/70">All luxury autonomous systems are online. Issue a voice or text directive to manage Gmail, Calendar, Memory Vault, YouTube uploads, or attach screenshots/PDFs.</p>
                    </div>`;
                return;
            }
            container.innerHTML = state.messages.map((m, idx) => {
                const isUser = m.role === 'user';
                const attsHtml = (m.attachments && m.attachments.length)
                    ? `<div class="mb-2 flex flex-wrap gap-2">` + m.attachments.map(a => {
                        if (a.is_image && a.url) {
                            return `<a href="${esc(a.url)}" target="_blank" class="block"><img src="${esc(a.url)}" alt="${esc(a.name)}" class="max-h-40 rounded border border-[#d4af37]/50 object-contain bg-black/40"></a>`;
                        }
                        return `<a href="${esc(a.url || '#')}" target="_blank" class="text-[11px] font-mono-hud px-2.5 py-1 bg-[#090704] border border-[#d4af37]/45 text-[#ffe28a] inline-flex items-center gap-1.5">📄 ${esc(a.name)}</a>`;
                    }).join('') + `</div>`
                    : '';
                const toolsHtml = (m.tool_calls && m.tool_calls.length)
                    ? `<div class="mt-2.5 pt-2 border-t border-[#d4af37]/25 flex flex-wrap gap-1.5">` +
                      m.tool_calls.map(t => `<span class="font-mono-hud text-[10px] px-2 py-0.5 bg-[#d4af37]/15 text-[#ffe28a] border border-[#f5d061]/45">⚡ EXEC:${esc(t.name)}</span>`).join('') +
                      `</div>`
                    : '';
                return `
                    <div class="flex ${isUser ? 'justify-end' : 'justify-start'}">
                        <div class="max-w-2xl px-4 py-3 text-sm leading-relaxed ${
                            isUser
                                ? 'bg-gradient-to-r from-[#d4af37]/25 to-[#9c741a]/25 border border-[#f5d061]/55 text-amber-50 shadow-[0_0_16px_rgba(212,175,55,0.14)]'
                                : 'hud-card text-amber-50'
                        }">
                            <div class="flex items-center justify-between gap-3 mb-1">
                                <span class="text-[10px] font-mono-hud uppercase tracking-widest ${isUser ? 'text-[#ffe28a]/85' : 'text-[#f5d061]'}">${isUser ? 'OPERATOR' : 'Q.U.B.I.T. // NEURAL RESPONSE'}</span>
                                ${!isUser ? `<button type="button" onclick="speakText(state.messages[${idx}].content, true)" title="Listen in HD Female Voice" class="text-[11px] font-mono-hud px-1.5 py-0.5 border border-[#d4af37]/35 bg-[#d4af37]/10 hover:bg-[#d4af37]/30 text-[#ffe28a]">🔊</button>` : ''}
                            </div>
                            ${attsHtml}<div class="whitespace-pre-wrap break-words">${isUser ? esc(m.content) : formatBubbleText(m.content)}</div>${toolsHtml}
                        </div>
                    </div>`;
            }).join('');
            container.scrollTop = container.scrollHeight;
        }

        function setDevTaskFilter(filter) {
            devTaskFilter = filter;
            document.querySelectorAll('.dt-filter-btn').forEach(btn => {
                const active = btn.dataset.dtFilter === filter;
                btn.className = 'dt-filter-btn px-3 py-1 border ' + (active
                    ? 'border-[#f5d061] bg-[#d4af37]/25 text-[#ffe594]'
                    : 'border-[#d4af37]/30 bg-[#090704] text-amber-200/80');
            });
            renderDevTasks();
        }

        function renderDevTasks() {
            const el = document.getElementById('devtasks-list');
            if (!el || !state) return;

            const counts = state.devtask_counts || {};
            ['pending', 'in_progress', 'on_hold', 'under_review', 'completed'].forEach(k => {
                const sp = document.getElementById('dt-cnt-' + k);
                if (sp) sp.textContent = counts[k] !== undefined ? `(${counts[k]})` : '';
            });

            const all = state.dev_tasks || [];
            const filtered = all.filter(t => {
                if (devTaskFilter === 'active') return ['pending', 'in_progress', 'on_hold', 'under_review'].includes(t.status);
                return t.status === devTaskFilter;
            });

            if (!filtered.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO TASKS IN THIS VIEW — CLICK "SYNC ACTIVE TASKS" ABOVE</div>`;
                return;
            }

            const statusOpts = [
                ['pending', 'Pending'],
                ['in_progress', 'In Progress'],
                ['on_hold', 'On Hold'],
                ['under_review', 'Under Review'],
                ['completed', 'Completed'],
            ];

            el.innerHTML = filtered.map(t => `
                <div class="hud-card p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono-hud text-xs px-2 py-0.5 bg-[#d4af37]/20 border border-[#f5d061]/50 text-[#ffe594]">#${esc(t.external_id)}</span>
                                <a href="${esc(t.portal_url || '#')}" target="_blank" class="font-semibold text-base text-amber-50 hover:text-[#ffe594] underline-offset-2 hover:underline">${esc(t.title)}</a>
                                ${t.task_type ? `<span class="font-mono-hud text-[10px] px-2 py-0.5 bg-[#090704] border border-[#d4af37]/25 text-amber-200/80">${esc(t.task_type)}</span>` : ''}
                                ${t.priority ? `<span class="font-mono-hud text-[10px] px-2 py-0.5 border border-amber-400/40 text-amber-300">${esc(t.priority)}</span>` : ''}
                            </div>
                            <div class="text-xs font-mono-hud text-amber-200/75 flex flex-wrap gap-3">
                                ${t.client_name ? `<span>🏢 ${esc(t.client_name)}</span>` : ''}
                                ${t.client_url ? `<a href="${esc(t.client_url)}" target="_blank" class="text-[#ffe28a] underline">${esc(t.client_url)} ↗</a>` : ''}
                                ${t.deadline_text ? `<span class="text-rose-300">⏱ ${esc(t.deadline_text)} ${t.deadline_relative ? '(' + esc(t.deadline_relative) + ')' : ''}</span>` : ''}
                            </div>
                        </div>

                        <!-- Live Status Selector + Actions -->
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <select onchange="changeDevTaskStatus(${t.external_id}, this.value)" class="px-2.5 py-1.5 hud-input text-xs font-mono-hud text-[#ffe28a]">
                                ${statusOpts.map(([val, lbl]) => `<option value="${val}" ${t.status === val ? 'selected' : ''}>${lbl}</option>`).join('')}
                            </select>
                            <button onclick="inspectDevTask(${t.external_id})" class="text-xs font-mono-hud px-2.5 py-1.5 hud-btn">🔍 DETAILS</button>
                            <button onclick="analyzeDevTask(${t.external_id})" class="text-xs font-hud px-3 py-1.5 hud-btn-primary">✨ AI FIX PLAN</button>
                        </div>
                    </div>

                    ${t.description ? `
                        <div class="text-xs text-amber-50/90 bg-[#090704]/90 border border-[#d4af37]/25 p-3 whitespace-pre-wrap"><div class="text-[10px] font-mono-hud text-[#f5d061] mb-1">// PROBLEM & TASK SCOPE</div>${esc(t.description)}</div>
                    ` : ''}

                    ${t.ai_solution_plan ? `
                        <div class="text-xs text-amber-100 bg-[#d4af37]/10 border-l-2 border-[#f5d061] p-3 whitespace-pre-wrap"><div class="text-[10px] font-mono-hud text-[#ffe594] mb-1">// Q.U.B.I.T. EXECUTION PLAN</div>${esc(t.ai_solution_plan)}</div>
                    ` : ''}

                    <div class="flex gap-2 pt-1">
                        <input id="dt-comment-${t.external_id}" type="text" placeholder="Post progress comment to #${esc(t.external_id)} on devtask.fastit.com.bd..." class="flex-1 px-3 py-1.5 hud-input text-xs">
                        <button onclick="postDevTaskComment(${t.external_id})" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">💬 POST</button>
                    </div>
                </div>
            `).join('');
        }

        async function syncDevTasks(includeCompleted = false) {
            setQubitMode('busy', 'SYNCING // DEVTASK');
            showToast('Syncing tasks from devtask.fastit.com.bd...', 'info');
            const res = await api('/api/devtasks/sync', { method: 'POST', body: { include_completed: includeCompleted } });
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                showToast(`Synced ${res.synced_count} task(s) from Fast IT!`, 'success');
                pushTelemetry(`DevTask synced (${res.synced_count} items)`);
                loadState();
            } else {
                showToast(res.error || 'DevTask sync failed', 'error');
            }
        }

        async function inspectDevTask(id) {
            setQubitMode('busy', 'INSPECTING // #' + id);
            showToast(`Fetching full problem scope for #${id}...`, 'info');
            const res = await api(`/api/devtasks/${id}`);
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                showToast(`Loaded full details for Task #${id}`, 'success');
                loadState();
            } else {
                showToast(res.error || 'Failed to inspect task', 'error');
            }
        }

        async function changeDevTaskStatus(id, newStatus) {
            setQubitMode('busy', 'UPDATING // #' + id);
            showToast(`Updating Task #${id} to ${newStatus}...`, 'info');
            const res = await api(`/api/devtasks/${id}/status`, { method: 'POST', body: { status: newStatus } });
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                showToast(`Task #${id} live status changed to ${res.status_label}!`, 'success');
                pushTelemetry(`DevTask #${id} -> ${res.status_label}`);
                loadState();
            } else {
                showToast(res.error || 'Status update failed', 'error');
                loadState();
            }
        }

        async function analyzeDevTask(id) {
            setQubitMode('busy', 'ANALYZING // #' + id);
            showToast(`Q.U.B.I.T. generating fix plan for #${id}...`, 'info');
            const res = await api(`/api/devtasks/${id}/analyze`, { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                showToast(`AI Fix Plan ready for Task #${id}!`, 'success');
                pushTelemetry(`AI fix plan synthesized for #${id}`);
                loadState();
            } else {
                showToast(res.error || 'Analysis failed', 'error');
            }
        }

        async function postDevTaskComment(id) {
            const input = document.getElementById(`dt-comment-${id}`);
            const text = input?.value?.trim();
            if (!text) return showToast('Write a comment first', 'error');
            const res = await api(`/api/devtasks/${id}/comment`, { method: 'POST', body: { comment: text } });
            if (res.ok) {
                input.value = '';
                showToast(`Comment posted on Task #${id}!`, 'success');
                loadState();
            } else {
                showToast(res.error || 'Comment failed', 'error');
            }
        }

        function renderTasks() {
            const el = document.getElementById('tasks-list');
            if (!state.tasks.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO ACTIVE TASK PROTOCOLS QUEUED</div>`;
                return;
            }
            const colors = {
                awaiting_approval: 'bg-[#f5d061]/20 text-[#ffe594] border-[#f5d061]/60',
                scheduled: 'bg-[#d4af37]/15 text-[#f5d061] border-[#d4af37]/50',
                pending: 'bg-amber-500/15 text-amber-200 border-amber-400/45',
                completed: 'bg-emerald-500/15 text-emerald-300 border-emerald-400/50',
                failed: 'bg-rose-500/15 text-rose-300 border-rose-500/50',
                cancelled: 'bg-stone-900 text-stone-400 border-stone-700',
            };
            el.innerHTML = state.tasks.map(t => `
                <div class="hud-card p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-base text-amber-50">${esc(t.title)}</span>
                            <span class="font-mono-hud text-[10px] uppercase px-2 py-0.5 border ${colors[t.status] || 'border-[#d4af37]/30 text-[#f5d061]'}">${esc(t.status)}</span>
                            <span class="font-mono-hud text-[10px] uppercase px-2 py-0.5 bg-[#090704] border border-[#d4af37]/25 text-amber-300/80">${esc(t.type)}</span>
                        </div>
                        ${t.description ? `<p class="text-xs text-amber-100/75 whitespace-pre-wrap">${esc(t.description)}</p>` : ''}
                        <div class="text-[11px] font-mono-hud text-amber-300/70 flex flex-wrap gap-3">
                            ${t.scheduled_at ? `<span>⏱ T-MINUS: ${new Date(t.scheduled_at).toLocaleString()}</span>` : ''}
                            ${t.result_log ? `<span class="text-emerald-300">▸ LOG: ${esc(t.result_log)}</span>` : ''}
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        ${t.status === 'awaiting_approval' ? `
                            <button onclick="approveTask(${t.id})" class="text-xs font-hud px-3 py-1.5 bg-emerald-500/25 border border-emerald-400 text-emerald-200 hover:bg-emerald-500/40">✓ AUTHORIZE</button>
                            <button onclick="rejectTask(${t.id})" class="text-xs font-mono-hud px-3 py-1.5 bg-rose-500/15 border border-rose-500/40 text-rose-300">ABORT</button>
                        ` : ''}
                        ${['pending','scheduled','failed'].includes(t.status) ? `
                            <button onclick="runTaskNow(${t.id})" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">▶ EXECUTE</button>
                        ` : ''}
                        <button onclick="deleteTask(${t.id})" class="text-xs px-2.5 py-1.5 border border-[#d4af37]/25 bg-[#090704] text-amber-300/70 hover:text-rose-400">✕</button>
                    </div>
                </div>
            `).join('');
        }

        function renderEmails() {
            const el = document.getElementById('emails-list');
            if (!state.emails.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// COMMS BUFFER EMPTY — CLICK "SYNC GMAIL" OR "+ SIMULATE EMAIL"</div>`;
                return;
            }
            el.innerHTML = state.emails.map(e => `
                <div class="hud-card p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-base text-amber-50">${esc(e.subject)}</div>
                            <div class="text-xs font-mono-hud text-amber-300/75">FROM: ${esc(e.from_name || '')} &lt;${esc(e.from_email)}&gt; • <span class="text-[#ffe28a] uppercase">${esc(e.status)}</span></div>
                        </div>
                        <button onclick="analyzeEmail(${e.id})" class="text-xs font-hud tracking-wider px-3.5 py-1.5 hud-btn-primary uppercase">✨ AI ANALYZE & DRAFT</button>
                    </div>
                    <p class="text-xs text-amber-50/80 bg-[#090704]/90 border border-[#d4af37]/20 p-3 whitespace-pre-wrap">${esc(e.body || e.snippet)}</p>
                    ${e.ai_summary ? `<div class="text-xs p-2.5 bg-[#d4af37]/10 border-l-2 border-[#f5d061] text-amber-100"><strong class="font-mono-hud text-[#ffe28a]">Q.U.B.I.T. BRIEF:</strong> ${esc(e.ai_summary)}</div>` : ''}
                    ${e.status !== 'replied' ? `
                        <div class="space-y-2">
                            <textarea id="reply-box-${e.id}" rows="3" placeholder="Synthesized reply payload..." class="w-full px-3 py-2 hud-input text-xs">${esc(e.ai_draft_reply || '')}</textarea>
                            <button onclick="sendEmailReply(${e.id})" class="text-xs font-hud tracking-wider px-4 py-1.5 bg-emerald-500/25 border border-emerald-400 text-emerald-200 hover:bg-emerald-500/40 uppercase">📨 AUTHORIZE & TRANSMIT</button>
                        </div>
                    ` : `<div class="text-xs font-mono-hud text-emerald-400">✓ TRANSMISSION COMPLETE</div>`}
                </div>
            `).join('');
        }

        function renderYoutube() {
            const el = document.getElementById('youtube-list');
            if (!state.youtube_uploads.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO YOUTUBE PAYLOADS QUEUED</div>`;
                return;
            }
            el.innerHTML = state.youtube_uploads.map(u => {
                const plats = Array.isArray(u.platforms) && u.platforms.length ? u.platforms : ['youtube'];
                const needsLaunch = (plats.includes('youtube') && u.status !== 'uploaded') || (plats.includes('facebook') && u.facebook_status !== 'uploaded');
                return `
                <div class="hud-card p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-base text-amber-50">${esc(u.title)}</div>
                            <div class="text-xs font-mono-hud text-amber-300/75 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span>PLATFORMS: ${esc(plats.join(' + ').toUpperCase())}</span>
                                <span>• YT: <span class="uppercase font-semibold ${u.status === 'uploaded' ? 'text-emerald-400' : u.status === 'failed' ? 'text-rose-400' : 'text-[#ffe28a]'}">${esc(u.status || 'draft')}</span></span>
                                ${plats.includes('facebook') ? `<span>• FB: <span class="uppercase font-semibold ${u.facebook_status === 'uploaded' ? 'text-emerald-400' : u.facebook_status === 'failed' ? 'text-rose-400' : 'text-[#ffe28a]'}">${esc(u.facebook_status || 'draft')}</span></span>` : ''}
                                ${u.thumbnail_path ? `<span class="text-cyan-300">• 🖼 THUMB</span>` : ''}
                            </div>
                        </div>
                        <div class="flex gap-2">
                            ${needsLaunch ? `<button onclick="publishYoutube(${u.id})" class="text-xs font-hud px-3 py-1.5 bg-rose-600/30 border border-rose-400 text-rose-200 hover:bg-rose-600/50">⬆ LAUNCH</button>` : ''}
                            <button onclick="deleteYoutube(${u.id})" class="text-xs px-2 py-1.5 border border-[#d4af37]/25 bg-[#090704] text-amber-300/70">✕</button>
                        </div>
                    </div>
                    ${u.description ? `<p class="text-xs text-amber-100/70 line-clamp-2">${esc(u.description)}</p>` : ''}
                    ${u.tags && u.tags.length ? `<div class="flex flex-wrap gap-1">${u.tags.map(tag => `<span class="text-[10px] font-mono-hud px-2 py-0.5 bg-[#d4af37]/10 border border-[#d4af37]/30 text-[#ffe28a]">#${esc(tag)}</span>`).join('')}</div>` : ''}
                    ${u.scheduled_at ? `<div class="text-[11px] font-mono-hud text-[#f5d061]">⏱ LAUNCH AT: ${new Date(u.scheduled_at).toLocaleString()}</div>` : ''}
                    <div class="flex flex-wrap gap-3">
                        ${u.youtube_video_id ? `<a href="https://youtu.be/${esc(u.youtube_video_id)}" target="_blank" class="inline-block text-xs font-mono-hud text-emerald-400 underline">▶ YOUTUBE LIVE ↗</a>` : ''}
                        ${u.facebook_video_id ? `<a href="https://www.facebook.com/watch/?v=${esc(u.facebook_video_id)}" target="_blank" class="inline-block text-xs font-mono-hud text-sky-400 underline">📘 FACEBOOK LIVE ↗</a>` : ''}
                    </div>
                    ${u.error_message ? `<div class="text-xs font-mono-hud text-rose-400">[YT ERROR] ${esc(u.error_message)}</div>` : ''}
                    ${u.facebook_error_message ? `<div class="text-xs font-mono-hud text-rose-400">[FB ERROR] ${esc(u.facebook_error_message)}</div>` : ''}
                </div>
            `;
            }).join('');
        }

        function renderNotifications() {
            const el = document.getElementById('notifications-list');
            if (!state.notifications.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO SYSTEM ALERTS RECORDED</div>`;
                return;
            }
            el.innerHTML = state.notifications.map(n => `
                <div class="hud-card p-4 ${n.is_read ? 'opacity-75' : 'border-[#f5d061]/65'}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-sm text-[#ffe28a]">${esc(n.title)}</div>
                        <span class="text-[10px] font-mono-hud text-amber-300/65">${new Date(n.created_at).toLocaleString()}</span>
                    </div>
                    <p class="text-xs text-amber-50/80 mt-1 whitespace-pre-wrap">${esc(n.message)}</p>
                </div>
            `).join('');
        }

        // Selectable Tactical Chat Modes
        let selectedChatMode = localStorage.getItem('qubit_chat_mode') || 'auto';
        const CHAT_MODES = {
            auto: {
                label: 'AUTO',
                placeholder: 'Ask or command Q.U.B.I.T...',
                defaultPrompt: '',
            },
            devtasks: {
                label: 'DEVTASKS',
                placeholder: '[DEVTASKS] Type/speak task command (or tap SEND to check pending tasks)...',
                defaultPrompt: 'Amar devtask.fastit.com.bd-er sob pending o on hold task check kore deadline shoho bolo',
            },
            search: {
                label: 'GOOGLE SEARCH',
                placeholder: '[GOOGLE SEARCH] Type or speak anything to search Google LIVE...',
                defaultPrompt: 'Dhaka weather ajke kemon ar ajker Bangladesh top news ki?',
            },
            gmail: {
                label: 'GMAIL',
                placeholder: '[GMAIL] Ask about live inbox (or tap SEND to check unread emails)...',
                defaultPrompt: 'Amar unread email gula check kore summary dao ar dorkar hole reply draft kore approval-e pathao',
            },
            calendar: {
                label: 'CALENDAR',
                placeholder: '[CALENDAR] Check upcoming meetings or schedule one (e.g. Kal bikel 4 tay meeting add koro)...',
                defaultPrompt: 'Amar agami 7 diner Google Calendar meeting ar event gulo dekhao',
            },
            briefing: {
                label: 'BRIEFING',
                placeholder: '[BRIEFING] Tap SEND to get today\'s Daily Morning Briefing...',
                defaultPrompt: 'Ajker full daily morning briefing dao (DevTask, Calendar, Gmail, Tasks)',
            },
            antigravity: {
                label: 'ANTIGRAVITY',
                placeholder: '[ANTIGRAVITY] Queue a coding/automation plan (or tap SEND to check Antigravity plans)...',
                defaultPrompt: 'Amar Antigravity automation queue-te ki ki plan pending ba completed ache dekhao',
            },
            youtube: {
                label: 'YOUTUBE',
                placeholder: '[YOUTUBE] Type/speak video title, SEO tags, or upload schedule...',
                defaultPrompt: 'Amar YouTube upload queue check koro ba notun video SEO idea dao',
            },
            reminder: {
                label: 'REMINDER',
                placeholder: '[REMINDER] Type/speak reminder & time (e.g. Rat 9 tay video edit remind koro)...',
                defaultPrompt: 'Amar sob pending reminder ar task list dekhao',
            },
            status: {
                label: 'STATUS',
                placeholder: '[STATUS] Tap SEND to check live system diagnostics...',
                defaultPrompt: 'Amar full system status check koro — ki ki connected ache ar koto gula pending task ache?',
            },
        };

        function selectChatMode(mode, notify = true) {
            if (!CHAT_MODES[mode]) mode = 'auto';
            // Clicking an already-selected non-auto mode toggles back to AUTO
            if (notify && mode !== 'auto' && selectedChatMode === mode) {
                mode = 'auto';
            }
            selectedChatMode = mode;
            localStorage.setItem('qubit_chat_mode', mode);

            document.querySelectorAll('.chat-mode-btn').forEach(btn => {
                const isActive = btn.dataset.chatMode === mode;
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                if (isActive) {
                    btn.className = 'chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border border-[#fff1b8] bg-gradient-to-r from-[#f5d061] to-[#c99722] text-[#090703] font-bold shadow-[0_0_16px_rgba(245,208,97,0.45)] transition whitespace-nowrap shrink-0 cursor-pointer';
                } else {
                    btn.className = 'chat-mode-btn text-[11px] font-mono-hud px-2.5 py-1 border border-[#d4af37]/35 bg-[#d4af37]/10 hover:bg-[#d4af37]/25 text-amber-100/85 transition whitespace-nowrap shrink-0 cursor-pointer';
                }
            });

            const input = document.getElementById('chat-input');
            if (input) {
                input.placeholder = CHAT_MODES[mode].placeholder;
                if (notify) input.focus();
            }

            if (notify) {
                pushTelemetry('Mode selected: ' + CHAT_MODES[mode].label);
                showToast(
                    mode === 'auto'
                        ? 'AUTO mode selected (smart tool detection)'
                        : `${CHAT_MODES[mode].label} mode selected — type/speak or tap SEND!`,
                    'info'
                );
            }
        }
        selectChatMode(selectedChatMode, false);

        // Multimodal Attachment Handling
        let selectedChatFile = null;

        function setChatAttachment(file) {
            if (!file) return clearChatAttachment();
            selectedChatFile = file;
            const wrap = document.getElementById('chat-attachment-preview');
            const thumb = document.getElementById('chat-att-thumb');
            const nameEl = document.getElementById('chat-att-name');
            const metaEl = document.getElementById('chat-att-meta');
            wrap.classList.remove('hidden');
            nameEl.textContent = file.name;
            metaEl.textContent = `${(file.size / 1024).toFixed(1)} KB • ${file.type || 'document'}`;
            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    thumb.src = ev.target.result;
                    thumb.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            } else {
                thumb.classList.add('hidden');
                thumb.src = '';
            }
        }

        function clearChatAttachment() {
            selectedChatFile = null;
            const input = document.getElementById('chat-attachment');
            if (input) input.value = '';
            document.getElementById('chat-attachment-preview')?.classList.add('hidden');
            const thumb = document.getElementById('chat-att-thumb');
            if (thumb) { thumb.classList.add('hidden'); thumb.src = ''; }
        }

        document.getElementById('chat-attachment').addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (file) setChatAttachment(file);
        });

        document.getElementById('chat-input').addEventListener('paste', (e) => {
            const items = e.clipboardData?.items || [];
            for (const item of items) {
                if (item.type && item.type.startsWith('image/')) {
                    const file = item.getAsFile();
                    if (file) {
                        setChatAttachment(file);
                        showToast('Screenshot attached! Add prompt or click SEND.', 'info');
                    }
                    break;
                }
            }
        });

        // Chat Actions
        function quickPrompt(text) {
            document.getElementById('chat-input').value = text;
            document.getElementById('chat-form').requestSubmit();
        }

        document.getElementById('chat-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('chat-input');
            const btn = document.getElementById('chat-send-btn');
            let msg = input.value.trim();
            const fileToSend = selectedChatFile;
            if (!msg && !fileToSend && selectedChatMode !== 'auto' && CHAT_MODES[selectedChatMode]?.defaultPrompt) {
                msg = CHAT_MODES[selectedChatMode].defaultPrompt;
            }
            if (!msg && !fileToSend) return;

            if (voiceReplyEnabled) unlockAudioChannel();

            const displayMsg = msg || (fileToSend ? `Analyze: ${fileToSend.name}` : '');
            input.value = '';
            clearChatAttachment();
            btn.disabled = true;
            btn.textContent = 'SYNCING...';
            setQubitMode('busy', 'PROCESSING // QUANTUM');
            pushTelemetry(`Directive [${CHAT_MODES[selectedChatMode]?.label || 'AUTO'}] received`);

            if (!state) state = { messages: [] };
            state.messages.push({
                role: 'user',
                content: displayMsg,
                attachments: fileToSend ? [{ name: fileToSend.name, is_image: fileToSend.type?.startsWith('image/') }] : null,
            });
            state.messages.push({ role: 'assistant', content: '⚡ Q.U.B.I.T. executing directive...', _pending: true });
            renderChat();

            let res;
            if (fileToSend) {
                const fd = new FormData();
                if (msg) fd.append('message', msg);
                fd.append('include_audio', voiceReplyEnabled ? '1' : '0');
                fd.append('mode', selectedChatMode);
                fd.append('attachment', fileToSend, fileToSend.name);
                res = await api('/api/chat', { method: 'POST', body: fd });
            } else {
                res = await api('/api/chat', {
                    method: 'POST',
                    body: { message: msg, include_audio: voiceReplyEnabled, mode: selectedChatMode }
                });
            }
            btn.disabled = false;
            btn.textContent = 'SEND';

            if (state.messages.length && state.messages[state.messages.length - 1]._pending) {
                state.messages.pop();
            }

            if (!res.ok) {
                showToast(res.error || 'Neural Core Error', 'error');
                setQubitMode('error', 'STANDBY // ERROR');
                setTimeout(() => {
                    if (window._qubitCurrentMood === 'error') setQubitMode('idle', 'STANDBY // READY');
                }, 3000);
                pushTelemetry('Error: ' + (res.error || 'Failed').slice(0, 40));
                renderChat();
            } else {
                // Render text & play bundled Bangla female audio AT THE EXACT SAME MILLISECOND!
                state.messages.push(res.message || {
                    role: 'assistant',
                    content: res.reply,
                    tool_calls: res.tools_used || [],
                });
                renderChat();

                if (res.tools_used && res.tools_used.length) {
                    res.tools_used.forEach(t => pushTelemetry('Tool executed: ' + t.name));
                } else {
                    pushTelemetry('Synthesized via ' + (res.model_label || 'Q.U.B.I.T. Core'));
                }

                if (voiceReplyEnabled && res.audio_base64) {
                    playBase64Audio(res.audio_base64, res.audio_mime || 'audio/mpeg', res.audio_voice || 'Qubit Studio', !!res.audio_is_fallback, res.spoken_text || res.reply);
                } else if (voiceReplyEnabled) {
                    speakText(res.reply);
                } else {
                    flashQubitHappy(2400);
                }

                loadState();
            }
        });

        async function clearChat() {
            await api('/api/chat/clear', { method: 'POST' });
            showToast('Neural log purged', 'success');
            pushTelemetry('Chat memory cleared');
            loadState();
        }

        // Task Actions
        document.getElementById('task-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/api/tasks', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            if (res.ok) {
                e.target.reset();
                showToast('Protocol queued!', 'success');
                pushTelemetry('New protocol queued');
                loadState();
            } else {
                showToast(res.message || 'Failed to add protocol', 'error');
            }
        });

        async function approveTask(id) {
            const res = await api(`/api/tasks/${id}/approve`, { method: 'POST' });
            showToast(res.message || (res.ok ? 'Authorized!' : 'Failed'), res.ok ? 'success' : 'error');
            pushTelemetry(`Protocol #${id} authorized`);
            loadState();
        }
        async function rejectTask(id) {
            await api(`/api/tasks/${id}/reject`, { method: 'POST' });
            showToast('Protocol aborted', 'info');
            loadState();
        }
        async function runTaskNow(id) {
            setQubitMode('busy', 'EXECUTING // TASK');
            const res = await api(`/api/tasks/${id}/run`, { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            showToast(res.ok ? 'Protocol executed!' : 'Execution error (check log)', res.ok ? 'success' : 'error');
            loadState();
        }
        async function runDueTasks() {
            setQubitMode('busy', 'RUNNING // SCHEDULER');
            const res = await api('/api/tasks/run-due', { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            showToast(`Executed ${res.summary?.tasks_processed ?? 0} protocol(s), ${res.summary?.youtube_processed ?? 0} YT upload(s)`, 'success');
            pushTelemetry('Due protocols cycle complete');
            loadState();
        }
        async function deleteTask(id) {
            await api(`/api/tasks/${id}`, { method: 'DELETE' });
            loadState();
        }

        // Email Actions
        async function syncGmail() {
            setQubitMode('busy', 'SYNCING // GMAIL');
            showToast('Scanning Gmail uplink...', 'info');
            const res = await api('/api/emails/sync', { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            showToast(res.ok ? `Intercepted ${res.synced} new email(s)` : (res.error || 'Sync failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function simulateEmail() {
            const res = await api('/api/emails/simulate', { method: 'POST' });
            if (res.ok) {
                showToast('Simulated email injected. Run AI Analyze!', 'success');
                loadState();
            }
        }
        async function analyzeEmail(id) {
            setQubitMode('busy', 'ANALYZING // COMMS');
            showToast('Q.U.B.I.T. analyzing email...', 'info');
            const res = await api(`/api/emails/${id}/analyze`, { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            showToast(res.ok ? 'Executive brief & draft ready!' : (res.error || 'Analysis failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function sendEmailReply(id) {
            const body = document.getElementById(`reply-box-${id}`)?.value?.trim();
            if (!body) return showToast('Draft a reply payload first', 'error');
            const res = await api(`/api/emails/${id}/reply`, { method: 'POST', body: { reply_body: body } });
            showToast(res.ok ? (res.result?.message || 'Reply transmitted!') : (res.error || 'Transmit failed'), res.ok ? 'success' : 'error');
            loadState();
        }

        // YouTube Actions
        function toggleYtSource() {
            const src = document.getElementById('yt-source').value;
            document.getElementById('yt-drive-wrap').classList.toggle('hidden', src !== 'google_drive');
            document.getElementById('yt-file-wrap').classList.toggle('hidden', src !== 'local');
        }
        async function generateYoutubeSeo() {
            const topic = document.getElementById('yt-topic').value.trim();
            if (!topic) return showToast('Enter a video topic first', 'error');
            const btn = document.getElementById('yt-seo-btn');
            btn.disabled = true; btn.textContent = '...';
            setQubitMode('busy', 'SYNTHESIZING // SEO');
            const res = await api('/api/youtube/generate-seo', { method: 'POST', body: { topic } });
            btn.disabled = false; btn.textContent = 'SYNTH';
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok && res.seo) {
                document.getElementById('yt-title').value = res.seo.title || '';
                document.getElementById('yt-desc').value = res.seo.description || '';
                document.getElementById('yt-tags').value = Array.isArray(res.seo.tags) ? res.seo.tags.join(', ') : '';
                showToast('SEO payload synthesized!', 'success');
            } else {
                showToast(res.error || 'SEO synthesis failed', 'error');
            }
        }
        document.getElementById('youtube-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/api/youtube', { method: 'POST', body: fd });
            if (res.ok) {
                e.target.reset();
                toggleYtSource();
                showToast('Broadcast payload locked!', 'success');
                loadState();
            } else {
                showToast(res.message || res.error || 'Failed to queue video', 'error');
            }
        });
        async function publishYoutube(id) {
            setQubitMode('busy', 'UPLOADING // SOCIAL');
            showToast('Transmitting video to selected platforms...', 'info');
            const res = await api(`/api/youtube/${id}/publish`, { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            showToast(res.ok ? 'Published! Check links in queue.' : (res.result?.error || res.error || 'Upload failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function testFacebook() {
            showToast('Verifying Facebook Page token...', 'info');
            const res = await api('/api/integrations/facebook/test', { method: 'POST' });
            showToast(res.ok ? `Connected: ${res.page_name} (${res.followers_count ?? 0} followers)` : (res.error || 'Facebook check failed'), res.ok ? 'success' : 'error');
        }

        // Social Analytics (YouTube + Facebook live stats + Deep Research & Retention)
        function fmtNum(n) {
            const v = Number(n || 0);
            if (v >= 1000000) return (v / 1000000).toFixed(1) + 'M';
            if (v >= 1000) return (v / 1000).toFixed(1) + 'K';
            return String(v);
        }

        function fmtSec(sec) {
            if (sec === null || sec === undefined || Number.isNaN(Number(sec))) return '—';
            const s = Math.max(0, Math.round(Number(sec)));
            const m = Math.floor(s / 60);
            return m > 0 ? `${m}m ${s % 60}s` : `${s}s`;
        }

        function renderTrendSvg(daily) {
            const el = document.getElementById('analytics-trend-chart');
            if (!daily || !daily.length) {
                el.innerHTML = `<div class="py-8 text-center text-xs font-mono-hud text-amber-300/60">// Save snapshots daily to build your date-wise growth graph!</div>`;
                return;
            }
            const W = 760, H = 190, PL = 46, PR = 18, PT = 16, PB = 28;
            const iw = W - PL - PR, ih = H - PT - PB;
            const maxV = Math.max(10, ...daily.map(d => Math.max(d.fb_views || 0, d.yt_views || 0)));
            const xAt = (i) => daily.length === 1 ? PL + iw / 2 : PL + (i / (daily.length - 1)) * iw;
            const yAt = (v) => PT + ih - (v / maxV) * ih;

            const fbPts = daily.map((d, i) => `${xAt(i).toFixed(1)},${yAt(d.fb_views || 0).toFixed(1)}`).join(' ');
            const ytPts = daily.map((d, i) => `${xAt(i).toFixed(1)},${yAt(d.yt_views || 0).toFixed(1)}`).join(' ');

            let grid = '';
            for (let g = 0; g <= 3; g++) {
                const gv = Math.round((maxV * g) / 3);
                const gy = yAt(gv).toFixed(1);
                grid += `<line x1="${PL}" y1="${gy}" x2="${W - PR}" y2="${gy}" stroke="rgba(212,175,55,0.16)" stroke-dasharray="3 3"/>`;
                grid += `<text x="${PL - 6}" y="${Number(gy) + 3}" text-anchor="end" fill="rgba(253,230,138,0.65)" font-size="10" font-family="JetBrains Mono,monospace">${fmtNum(gv)}</text>`;
            }

            const step = Math.max(1, Math.ceil(daily.length / 7));
            let xLabels = '';
            for (let i = 0; i < daily.length; i += step) {
                xLabels += `<text x="${xAt(i).toFixed(1)}" y="${H - 8}" text-anchor="middle" fill="rgba(253,230,138,0.65)" font-size="10" font-family="JetBrains Mono,monospace">${daily[i].date.slice(5)}</text>`;
            }

            const fbDots = daily.map((d, i) => `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(d.fb_views || 0).toFixed(1)}" r="3.5" fill="#38bdf8"><title>${d.date}: FB ${fmtNum(d.fb_views)} views</title></circle>`).join('');
            const ytDots = daily.map((d, i) => `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(d.yt_views || 0).toFixed(1)}" r="3.5" fill="#fb7185"><title>${d.date}: YT ${fmtNum(d.yt_views)} views</title></circle>`).join('');

            el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" class="w-full h-auto max-h-[210px]">
                ${grid}
                ${daily.length > 1 ? `<polyline fill="none" stroke="#38bdf8" stroke-width="2.5" points="${fbPts}"/>` : ''}
                ${daily.length > 1 ? `<polyline fill="none" stroke="#fb7185" stroke-width="2.5" points="${ytPts}"/>` : ''}
                ${fbDots}${ytDots}${xLabels}
            </svg>`;
        }

        function renderRetentionSvg(curve, dropOff) {
            if (!curve || curve.length < 2) {
                return `<div class="p-4 text-center font-mono-hud text-[11px] text-amber-300/65 border border-dashed border-[#d4af37]/30">// Retention graph will appear here once platform gathers watch data (24–48h after posting / requires Analytics or read_insights permission).</div>`;
            }
            const W = 680, H = 200, PL = 42, PR = 18, PT = 16, PB = 30;
            const iw = W - PL - PR, ih = H - PT - PB;
            const xAt = (i) => PL + (i / (curve.length - 1)) * iw;
            const yAt = (r) => PT + ih - (Math.min(105, Math.max(0, r)) / 105) * ih;
            const pts = curve.map((c, i) => `${xAt(i).toFixed(1)},${yAt(c.retain).toFixed(1)}`).join(' ');
            const area = `${PL},${PT + ih} ${pts} ${xAt(curve.length - 1).toFixed(1)},${PT + ih}`;

            let dropHighlight = '';
            if (dropOff) {
                const iFrom = curve.findIndex(c => c.pct === dropOff.from_pct);
                const iTo = curve.findIndex(c => c.pct === dropOff.to_pct);
                if (iFrom >= 0 && iTo > iFrom) {
                    const x0 = xAt(iFrom), x1 = xAt(iTo);
                    dropHighlight = `<rect x="${x0}" y="${PT}" width="${Math.max(4, x1 - x0)}" height="${ih}" fill="rgba(239,68,68,0.22)" stroke="rgba(239,68,68,0.65)" stroke-dasharray="3 2"/>`;
                }
            }

            const step = Math.max(1, Math.ceil(curve.length / 7));
            let xl = '';
            for (let i = 0; i < curve.length; i += step) {
                const lbl = curve[i].seconds !== null ? fmtSec(curve[i].seconds) : `${Math.round(curve[i].pct)}%`;
                xl += `<text x="${xAt(i).toFixed(1)}" y="${H - 9}" text-anchor="middle" fill="rgba(253,230,138,0.7)" font-size="10" font-family="JetBrains Mono,monospace">${lbl}</text>`;
            }
            let yl = '';
            for (const p of [0, 25, 50, 75, 100]) {
                const y = yAt(p).toFixed(1);
                yl += `<line x1="${PL}" y1="${y}" x2="${W - PR}" y2="${y}" stroke="rgba(212,175,55,0.16)" stroke-dasharray="2 3"/>`;
                yl += `<text x="${PL - 6}" y="${Number(y) + 3}" text-anchor="end" fill="rgba(253,230,138,0.65)" font-size="10" font-family="JetBrains Mono,monospace">${p}%</text>`;
            }

            return `<svg viewBox="0 0 ${W} ${H}" class="w-full h-auto">
                ${yl}${dropHighlight}
                <polygon points="${area}" fill="rgba(245,208,97,0.16)"/>
                <polyline fill="none" stroke="#f5d061" stroke-width="2.8" points="${pts}"/>
                ${xl}
            </svg>`;
        }

        async function loadCreatorDashboard() {
            const rawDays = Number(document.getElementById('analytics-range')?.value ?? 28);
            const days = rawDays >= 7 && rawDays <= 90 ? rawDays : 28;
            const ytBox = document.getElementById('yt-studio-body');
            const fbBox = document.getElementById('fb-creator-body');
            document.getElementById('yt-studio-days').textContent = `LAST ${days} DAYS`;
            document.getElementById('fb-creator-days').textContent = `LAST ${days} DAYS`;

            const res = await api(`/api/social/creator-dashboard?days=${days}`);
            if (!res.ok) return;

            const yt = res.youtube_studio || {};
            if (yt.ok) {
                const p = yt.period || {};
                const warn = (yt.warnings && yt.warnings.length)
                    ? `<div class="p-2 text-[10px] text-amber-200/85 border border-amber-400/35 bg-amber-950/25">${esc(yt.warnings.join(' | '))}</div>`
                    : '';
                const trafficHtml = (yt.traffic_sources && yt.traffic_sources.length)
                    ? `<div class="pt-1 space-y-1"><div class="text-[9px] text-amber-300/70 uppercase">Traffic Sources</div><div class="flex flex-wrap gap-1.5">${yt.traffic_sources.slice(0, 5).map(t => `<span class="px-2 py-0.5 text-[10px] border border-rose-400/30 bg-rose-950/25 text-rose-100">${esc(t.source.replace(/_/g, ' '))}: ${fmtNum(t.views)}</span>`).join('')}</div></div>`
                    : '';
                ytBox.innerHTML = `
                    ${warn}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div class="p-2.5 bg-[#0e0b06] border border-rose-400/25"><div class="text-[9px] text-rose-300/80">VIEWS</div><div class="font-hud text-base text-[#ffe28a]">${p.views !== null ? fmtNum(p.views) : fmtNum(yt.lifetime?.total_views)}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-rose-400/25"><div class="text-[9px] text-rose-300/80">WATCH HOURS</div><div class="font-hud text-base text-[#ffe28a]">${p.watch_hours !== null ? p.watch_hours + 'h' : '—'}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-rose-400/25"><div class="text-[9px] text-rose-300/80">NET SUBS</div><div class="font-hud text-base ${p.net_subs >= 0 ? 'text-emerald-300' : 'text-rose-300'}">${p.net_subs !== null ? (p.net_subs >= 0 ? '+' : '') + p.net_subs : fmtNum(yt.lifetime?.subscribers)}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-rose-400/25"><div class="text-[9px] text-rose-300/80">AVG VIEW</div><div class="font-hud text-base text-amber-100">${p.avg_view_seconds !== null ? fmtSec(p.avg_view_seconds) : '—'} ${p.avg_view_pct ? `(${p.avg_view_pct}%)` : ''}</div></div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-[10px] text-amber-200/75">
                        <span>👍 ${p.likes ?? '—'} Likes</span>
                        <span>💬 ${p.comments ?? '—'} Comments</span>
                        <span>↗ ${p.shares ?? '—'} Shares</span>
                        <span>+${p.subs_gained ?? '—'} / -${p.subs_lost ?? '—'} Subs</span>
                    </div>
                    ${trafficHtml}
                `;
            } else {
                ytBox.innerHTML = `<div class="text-rose-300">${esc(yt.error || 'YouTube Studio unavailable')}</div>`;
            }

            const fb = res.facebook_creator || {};
            if (fb.ok) {
                const p = fb.period || {};
                const ct = fb.computed_totals || {};
                const warn = (fb.warnings && fb.warnings.length)
                    ? `<div class="p-2 text-[10px] text-amber-200/85 border border-amber-400/35 bg-amber-950/25">${esc(fb.warnings.join(' | '))}</div>`
                    : '';
                fbBox.innerHTML = `
                    ${warn}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div class="p-2.5 bg-[#0e0b06] border border-sky-400/25"><div class="text-[9px] text-sky-300/80">${p.reach !== null ? 'REACH' : 'ALL-TIME VIEWS'}</div><div class="font-hud text-base text-[#ffe28a]">${p.reach !== null ? fmtNum(p.reach) : fmtNum(ct.total_views)}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-sky-400/25"><div class="text-[9px] text-sky-300/80">VIDEO VIEWS</div><div class="font-hud text-base text-[#ffe28a]">${fmtNum(p.video_views)}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-sky-400/25"><div class="text-[9px] text-sky-300/80">${p.watch_hours !== null ? 'WATCH HOURS' : 'AVG / REEL'}</div><div class="font-hud text-base text-emerald-300">${p.watch_hours !== null ? p.watch_hours + 'h' : fmtNum(ct.avg_views_per_video)}</div></div>
                        <div class="p-2.5 bg-[#0e0b06] border border-sky-400/25"><div class="text-[9px] text-sky-300/80">${p.new_follows !== null ? 'NEW FOLLOWS' : 'ENGAGEMENT %'}</div><div class="font-hud text-base text-pink-300">${p.new_follows !== null ? '+' + fmtNum(p.new_follows) : ct.engagement_rate + '%'}</div></div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-[10px] text-amber-200/75">
                        <span>👥 ${fmtNum(fb.followers)} Followers</span>
                        <span>👍 ${fmtNum(ct.total_likes)} Total Likes</span>
                        <span>💬 ${fmtNum(ct.total_comments)} Comments</span>
                        <span>🎬 ${ct.videos_analyzed || 0} Reels analyzed</span>
                    </div>
                `;
            } else {
                fbBox.innerHTML = `<div class="text-rose-300">${esc(fb.error || 'Facebook Creator Dashboard unavailable')}</div>`;
            }
        }

        async function loadSocialHistory() {
            const days = document.getElementById('analytics-range')?.value ?? '30';
            const res = await api(`/api/social/analytics/history?days=${encodeURIComponent(days)}`);
            if (!res.ok) return;
            loadCreatorDashboard();
            renderTrendSvg(res.daily || []);
            document.getElementById('history-meta').textContent = `${res.tracked_dates || 0} day(s) tracked`;
            document.getElementById('kpi-fb-count').textContent = String(res.total_records || 0);
            document.getElementById('kpi-fb-engagement').textContent = `${res.tracked_dates || 0} saved day(s)`;

            const ins = res.insights || {};
            if (ins.top_video) {
                document.getElementById('ins-top-video').textContent = ins.top_video.title || '—';
                document.getElementById('ins-top-meta').textContent = `${ins.top_video.platform.toUpperCase()} • 👁 ${fmtNum(ins.top_video.views)} views • 👍 ${fmtNum(ins.top_video.likes)}`;
            }
            if (ins.best_hour) {
                document.getElementById('ins-best-hour').textContent = ins.best_hour;
                document.getElementById('ins-best-hour-meta').textContent = `avg ${fmtNum(ins.best_hour_avg_views)} views`;
            }
            if (ins.best_day) {
                document.getElementById('ins-best-day').textContent = ins.best_day;
                document.getElementById('ins-best-day-meta').textContent = `avg ${fmtNum(ins.best_day_avg_views)} views`;
            }
        }

        async function saveSocialSnapshotNow() {
            showToast('Saving permanent daily snapshot...', 'info');
            const res = await api('/api/social/analytics/snapshot', { method: 'POST' });
            if (res.ok) {
                showToast(`Snapshot saved! YT: ${res.saved?.youtube || 0}, FB: ${res.saved?.facebook || 0} (Total: ${res.total_records})`, 'success');
                loadSocialHistory();
            } else {
                showToast(res.error || 'Snapshot failed', 'error');
            }
        }

        function closeDeepModal() {
            const m = document.getElementById('deep-modal');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        }

        async function openDeepVideo(platform, videoId, titleEnc) {
            const modal = document.getElementById('deep-modal');
            const content = document.getElementById('deep-content');
            document.getElementById('deep-badge').textContent = `🔬 ${platform.toUpperCase()} DEEP RESEARCH // ${videoId}`;
            document.getElementById('deep-title').textContent = decodeURIComponent(titleEnc || videoId);
            content.innerHTML = `<div class="p-8 text-center font-mono-hud text-amber-300/75">⏳ Fetching watch seconds, reach &amp; retention drop-off curve...</div>`;
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const res = await api(`/api/social/analytics/video-deep/${encodeURIComponent(platform)}/${encodeURIComponent(videoId)}`);
            if (!res.ok) {
                content.innerHTML = `<div class="p-4 font-mono-hud text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(res.error || 'Could not load deep insights.')}</div>`;
                return;
            }

            const reactHtml = res.reactions_breakdown ? `
                <div class="space-y-1.5">
                    <div class="text-[10px] font-mono-hud text-amber-300/80 uppercase">Reactions Breakdown</div>
                    <div class="flex flex-wrap gap-2 font-mono-hud text-[11px]">
                        ${Object.entries(res.reactions_breakdown).map(([k, v]) => {
                            const ico = { LIKE: '👍', LOVE: '❤️', HAHA: '😂', WOW: '😮', SAD: '😢', ANGRY: '😡' }[k.toUpperCase()] || '✨';
                            return `<span class="px-2.5 py-1 border border-[#d4af37]/30 bg-[#141008] text-[#ffe28a]">${ico} ${esc(k)}: ${fmtNum(v)}</span>`;
                        }).join('')}
                    </div>
                </div>` : '';

            const dropHtml = res.drop_off
                ? `<div class="p-3 border border-rose-500/50 bg-rose-950/35 text-rose-200 font-mono-hud text-xs">⚠️ ${esc(res.drop_off.label)}</div>`
                : '';

            const warnHtml = (res.warnings && res.warnings.length)
                ? `<div class="p-2.5 text-[10px] font-mono-hud text-amber-200/85 border border-amber-400/35 bg-amber-950/25">${esc(res.warnings.join(' | '))}</div>`
                : '';

            const histRows = (res.history || []).map(h => `
                <tr class="border-t border-[#d4af37]/15">
                    <td class="py-1.5 px-2">${esc((h.recorded_date || '').slice(0, 10))}</td>
                    <td class="py-1.5 px-2 text-right text-[#ffe28a]">${fmtNum(h.views)}</td>
                    <td class="py-1.5 px-2 text-right text-sky-300">${fmtNum(h.reach)}</td>
                    <td class="py-1.5 px-2 text-right text-emerald-300">${fmtNum(h.likes)}</td>
                    <td class="py-1.5 px-2 text-right">${fmtNum(h.comments)}</td>
                    <td class="py-1.5 px-2 text-right text-amber-200">${fmtSec(h.avg_watch_seconds)}</td>
                </tr>`).join('');

            content.innerHTML = `
                ${warnHtml}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-amber-300/70">VIEWS</div><div class="font-hud text-lg text-[#ffe28a]">${fmtNum(res.views)}</div></div>
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-sky-300/80">REACH</div><div class="font-hud text-lg text-sky-300">${res.reach ? fmtNum(res.reach) : '—'}</div></div>
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-rose-300/80">LIKES</div><div class="font-hud text-lg text-rose-300">${fmtNum(res.likes)}</div></div>
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-cyan-300/80">COMMENTS</div><div class="font-hud text-lg text-cyan-300">${fmtNum(res.comments)}</div></div>
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-emerald-300/80">AVG WATCH</div><div class="font-hud text-lg text-emerald-300">${fmtSec(res.avg_watch_seconds)}</div></div>
                    <div class="hud-card p-3"><div class="text-[9px] font-mono-hud text-pink-300/80">DURATION / COMPLETE</div><div class="font-hud text-lg text-pink-300">${fmtSec(res.duration_seconds)} ${res.completion_rate ? `(${res.completion_rate}%)` : ''}</div></div>
                </div>
                ${dropHtml}
                <div class="hud-card p-3 space-y-2">
                    <div class="text-[10px] font-mono-hud text-[#f5d061] uppercase">Audience Retention Curve (Where Viewers Keep Watching vs Drop Off)</div>
                    ${renderRetentionSvg(res.retention_curve || [], res.drop_off)}
                </div>
                ${reactHtml}
                <div class="space-y-1.5">
                    <div class="text-[10px] font-mono-hud text-amber-300/80 uppercase">Saved Daily History (${(res.history || []).length} snapshot(s))</div>
                    <div class="overflow-x-auto border border-[#d4af37]/25">
                        <table class="w-full text-[11px] font-mono-hud">
                            <thead class="bg-[#161108] text-amber-300/80">
                                <tr><th class="py-1.5 px-2 text-left">Date</th><th class="py-1.5 px-2 text-right">Views</th><th class="py-1.5 px-2 text-right">Reach</th><th class="py-1.5 px-2 text-right">Likes</th><th class="py-1.5 px-2 text-right">Comments</th><th class="py-1.5 px-2 text-right">Avg Watch</th></tr>
                            </thead>
                            <tbody>${histRows || '<tr><td colspan="6" class="p-3 text-center text-amber-300/50">No daily rows yet</td></tr>'}</tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        async function loadSocialAnalytics(force = false) {
            const btn = document.getElementById('analytics-refresh-btn');
            const ytEl = document.getElementById('analytics-yt-list');
            const fbEl = document.getElementById('analytics-fb-list');
            if (btn) { btn.disabled = true; btn.textContent = '⏳ SYNCING...'; }
            if (force || !window._analyticsLoaded) {
                ytEl.innerHTML = `<div class="p-6 text-center text-xs font-mono-hud text-amber-300/75">⏳ Fetching live YouTube analytics...</div>`;
                fbEl.innerHTML = `<div class="p-6 text-center text-xs font-mono-hud text-amber-300/75">⏳ Fetching live Facebook analytics...</div>`;
            }

            try {
                const res = await api('/api/social/analytics?limit=15');
                window._analyticsLoaded = true;
                if (!res.ok) {
                    showToast(res.error || 'Analytics sync failed', 'error');
                    return;
                }
                const ts = document.getElementById('analytics-updated');
                if (ts) ts.textContent = 'SYNCED ' + new Date(res.fetched_at || Date.now()).toLocaleTimeString();

                const yt = res.youtube || {};
                if (yt.ok && yt.channel) {
                    document.getElementById('kpi-yt-subs').textContent = fmtNum(yt.channel.subscribers);
                    document.getElementById('kpi-yt-channel').textContent = yt.channel.title || 'YouTube';
                    document.getElementById('kpi-yt-views').textContent = fmtNum(yt.channel.total_views);
                    document.getElementById('kpi-yt-videos').textContent = `${yt.channel.video_count || 0} video(s)`;
                    const vids = yt.videos || [];
                    ytEl.innerHTML = vids.length ? vids.map(v => `
                        <div class="hud-card p-3 flex gap-3 items-start">
                            ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" alt="" class="w-24 h-14 object-cover border border-[#d4af37]/30 shrink-0 rounded-sm">` : `<div class="w-24 h-14 bg-[#090704] border border-[#d4af37]/25 shrink-0 flex items-center justify-center text-[10px] font-mono-hud text-amber-300/50">YT</div>`}
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="${esc(v.url)}" target="_blank" class="text-xs font-semibold text-amber-50 hover:text-[#ffe28a] line-clamp-2">${esc(v.title)}</a>
                                    <button type="button" onclick="openDeepVideo('youtube','${esc(v.id)}','${encodeURIComponent(v.title || '')}')" class="text-[9px] font-mono-hud px-2 py-1 shrink-0 border border-[#f5d061]/60 bg-[#d4af37]/15 text-[#ffe28a] hover:bg-[#d4af37]/30">🔬 RESEARCH</button>
                                </div>
                                <div class="flex flex-wrap gap-3 text-[11px] font-mono-hud">
                                    <span class="text-[#ffe28a]">👁 ${fmtNum(v.views)}</span>
                                    <span class="text-emerald-300">👍 ${fmtNum(v.likes)}</span>
                                    <span class="text-sky-300">💬 ${fmtNum(v.comments)}</span>
                                    ${v.duration_seconds ? `<span class="text-amber-200/70">⏱ ${fmtSec(v.duration_seconds)}</span>` : ''}
                                    ${v.published_at ? `<span class="text-amber-200/55">${new Date(v.published_at).toLocaleDateString()}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `).join('') : `<div class="p-6 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// No YouTube videos uploaded yet</div>`;
                } else {
                    ytEl.innerHTML = `<div class="p-5 text-xs font-mono-hud text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(yt.error || 'YouTube not connected')}</div>`;
                }

                const fb = res.facebook || {};
                if (fb.ok && fb.page) {
                    const vids = fb.videos || [];
                    const posts = fb.posts || [];
                    document.getElementById('kpi-fb-followers').textContent = fmtNum(fb.page.followers);
                    document.getElementById('kpi-fb-page').textContent = fb.page.name || 'Facebook Page';

                    const vidHtml = vids.map(v => `
                        <div class="hud-card p-3 flex gap-3 items-start border-sky-400/25">
                            ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" alt="" class="w-20 h-16 object-cover border border-sky-400/30 shrink-0 rounded-sm">` : `<div class="w-20 h-16 bg-[#090704] border border-sky-400/25 shrink-0 flex items-center justify-center text-[10px] font-mono-hud text-sky-300/60">REEL</div>`}
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="${esc(v.url)}" target="_blank" class="text-xs font-semibold text-amber-50 hover:text-sky-300 line-clamp-2">${esc(v.title || v.caption || 'Facebook Video')}</a>
                                    <button type="button" onclick="openDeepVideo('facebook','${esc(v.id)}','${encodeURIComponent(v.title || v.caption || 'Facebook Video')}')" class="text-[9px] font-mono-hud px-2 py-1 shrink-0 border border-sky-400/60 bg-sky-500/15 text-sky-200 hover:bg-sky-500/30">🔬 RESEARCH</button>
                                </div>
                                <div class="flex flex-wrap gap-3 text-[11px] font-mono-hud">
                                    <span class="text-[#ffe28a]">👁 ${fmtNum(v.views)}</span>
                                    <span class="text-pink-300">👍 ${fmtNum(v.likes)}</span>
                                    <span class="text-sky-300">💬 ${fmtNum(v.comments)}</span>
                                    ${v.duration_seconds ? `<span class="text-amber-200/70">⏱ ${fmtSec(v.duration_seconds)}</span>` : ''}
                                    ${v.created_at ? `<span class="text-amber-200/55">${new Date(v.created_at).toLocaleDateString()}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `).join('');

                    const postHtml = posts.map(p => `
                        <div class="hud-card p-3 flex gap-3 items-start">
                            ${p.thumbnail ? `<img src="${esc(p.thumbnail)}" alt="" class="w-20 h-16 object-cover border border-[#d4af37]/30 shrink-0 rounded-sm">` : `<div class="w-20 h-16 bg-[#090704] border border-[#d4af37]/25 shrink-0 flex items-center justify-center text-[10px] font-mono-hud text-amber-300/50">POST</div>`}
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <a href="${esc(p.url)}" target="_blank" class="text-xs text-amber-50 hover:text-[#ffe28a] line-clamp-2">${esc(p.message || 'Facebook Post')}</a>
                                <div class="flex flex-wrap gap-3 text-[11px] font-mono-hud">
                                    <span class="text-pink-300">❤️ ${fmtNum(p.reactions)}</span>
                                    <span class="text-sky-300">💬 ${fmtNum(p.comments)}</span>
                                    <span class="text-emerald-300">↗ ${fmtNum(p.shares)}</span>
                                    ${p.created_at ? `<span class="text-amber-200/55">${new Date(p.created_at).toLocaleDateString()}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `).join('');

                    fbEl.innerHTML = (vidHtml || postHtml)
                        ? vidHtml + postHtml
                        : `<div class="p-6 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// No Facebook videos/posts returned</div>`;
                } else {
                    fbEl.innerHTML = `<div class="p-5 text-xs font-mono-hud text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(fb.error || 'Facebook not configured')}</div>`;
                }

                await loadSocialHistory();
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = '↻ REFRESH LIVE'; }
            }
        }
        async function deleteYoutube(id) {
            await api(`/api/youtube/${id}`, { method: 'DELETE' });
            loadState();
        }

        // Calendar & Daily Briefing Actions
        async function loadCalendarEvents() {
            const list = document.getElementById('calendar-events-list');
            if (!list) return;
            list.innerHTML = `<div class="p-6 text-center text-xs font-mono-hud text-amber-300/75">⏳ Syncing primary Google Calendar...</div>`;
            const res = await api('/api/calendar/events?days=14');
            window._calendarLoaded = true;
            if (!res.ok) {
                list.innerHTML = `<div class="p-6 text-center text-xs font-mono-hud text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(res.error || 'Could not load calendar events')}</div>`;
                return;
            }
            const events = res.events || [];
            if (!events.length) {
                list.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO UPCOMING EVENTS IN NEXT 14 DAYS</div>`;
                return;
            }
            list.innerHTML = events.map(ev => `
                <div class="hud-card p-4 flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="font-semibold text-base text-amber-50">${esc(ev.summary)}</div>
                        <div class="text-xs font-mono-hud text-[#ffe28a]">📅 ${esc(ev.start_formatted || ev.start || '')}</div>
                        ${ev.location ? `<div class="text-xs text-amber-200/75">📍 ${esc(ev.location)}</div>` : ''}
                        ${ev.description ? `<p class="text-xs text-amber-100/70 whitespace-pre-wrap">${esc(ev.description)}</p>` : ''}
                        <div class="flex flex-wrap gap-3 pt-1">
                            ${ev.hangout_link ? `<a href="${esc(ev.hangout_link)}" target="_blank" class="text-xs font-mono-hud text-emerald-300 underline">JOIN MEET ↗</a>` : ''}
                            ${ev.html_link ? `<a href="${esc(ev.html_link)}" target="_blank" class="text-xs font-mono-hud text-[#f5d061] underline">OPEN IN GOOGLE CALENDAR ↗</a>` : ''}
                        </div>
                    </div>
                    <button onclick="deleteCalendarEvent('${esc(ev.id)}')" class="text-xs px-2.5 py-1.5 border border-[#d4af37]/25 bg-[#090704] text-amber-300/70 hover:text-rose-400">✕</button>
                </div>
            `).join('');
        }

        document.getElementById('calendar-event-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            const res = await api('/api/calendar/events', { method: 'POST', body: payload });
            if (res.ok) {
                e.target.reset();
                showToast('Calendar event scheduled!', 'success');
                pushTelemetry('Calendar event created');
                loadCalendarEvents();
            } else {
                showToast(res.error || res.message || 'Failed to create event', 'error');
            }
        });

        async function deleteCalendarEvent(eventId) {
            const res = await api(`/api/calendar/events/${encodeURIComponent(eventId)}`, { method: 'DELETE' });
            if (res.ok) {
                showToast('Calendar event removed', 'info');
                loadCalendarEvents();
            } else {
                showToast(res.error || 'Delete failed', 'error');
            }
        }

        async function previewBriefing() {
            setQubitMode('busy', 'COMPILING // BRIEFING');
            const res = await api('/api/briefing/preview');
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                document.getElementById('briefing-preview-text').textContent = res.summary_text || '';
                document.getElementById('briefing-preview-box').classList.remove('hidden');
                showToast('Daily Briefing compiled!', 'success');
            } else {
                showToast(res.error || 'Failed to preview briefing', 'error');
            }
        }

        async function sendBriefingNow() {
            setQubitMode('busy', 'TRANSMITTING // BRIEFING');
            const res = await api('/api/briefing/send', { method: 'POST' });
            setQubitMode('idle', 'STANDBY // READY');
            if (res.ok) {
                if (res.briefing?.summary_text) {
                    const box = document.getElementById('briefing-preview-box');
                    const txt = document.getElementById('briefing-preview-text');
                    if (box && txt) {
                        txt.textContent = res.briefing.summary_text;
                        box.classList.remove('hidden');
                    }
                }
                showToast(res.telegram_sent ? 'Daily Briefing sent to Telegram!' : 'Daily Briefing saved to Alert Feed!', 'success');
                pushTelemetry('Daily briefing dispatched');
                loadState();
            } else {
                showToast(res.error || 'Failed to send briefing', 'error');
            }
        }

        // Long-Term Memory Vault Actions
        function renderMemories() {
            const el = document.getElementById('memories-list');
            if (!el || !state) return;
            const q = (document.getElementById('memory-search')?.value || '').trim().toLowerCase();
            const items = (state.memories || []).filter(m => {
                if (!q) return true;
                return (m.title || '').toLowerCase().includes(q)
                    || (m.content || '').toLowerCase().includes(q)
                    || (m.category || '').toLowerCase().includes(q);
            });
            if (!items.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-amber-300/60 border border-dashed border-[#d4af37]/30">// NO MEMORIES SAVED YET — ADD ABOVE OR TELL Q.U.B.I.T. "MONE RAKHO..."</div>`;
                return;
            }
            el.innerHTML = items.map(m => `
                <div class="hud-card p-4 space-y-2 ${m.is_pinned ? 'border-[#f5d061]/70' : ''}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            ${m.is_pinned ? `<span class="text-[10px] font-mono-hud px-2 py-0.5 bg-[#f5d061]/25 border border-[#f5d061] text-[#ffe594]">📌 PINNED</span>` : ''}
                            <span class="font-semibold text-base text-amber-50">${esc(m.title)}</span>
                            <span class="text-[10px] font-mono-hud uppercase px-2 py-0.5 bg-[#090704] border border-[#d4af37]/30 text-amber-300/80">${esc(m.category)}</span>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="toggleMemoryPin(${m.id})" class="text-xs font-mono-hud px-2.5 py-1 hud-btn">${m.is_pinned ? 'UNPIN' : '📌 PIN'}</button>
                            <button onclick="deleteMemory(${m.id})" class="text-xs px-2.5 py-1 border border-[#d4af37]/25 bg-[#090704] text-amber-300/70 hover:text-rose-400">✕</button>
                        </div>
                    </div>
                    <p class="text-xs text-amber-100/85 whitespace-pre-wrap">${esc(m.content)}</p>
                </div>
            `).join('');
        }

        document.getElementById('memory-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            payload.is_pinned = !!e.target.querySelector('input[name="is_pinned"]')?.checked;
            const res = await api('/api/memories', { method: 'POST', body: payload });
            if (res.ok) {
                e.target.reset();
                showToast('Memory committed to Q.U.B.I.T. vault!', 'success');
                pushTelemetry('New long-term memory saved');
                loadState();
            } else {
                showToast(res.message || 'Failed to save memory', 'error');
            }
        });

        async function toggleMemoryPin(id) {
            await api(`/api/memories/${id}/pin`, { method: 'POST' });
            loadState();
        }

        async function deleteMemory(id) {
            await api(`/api/memories/${id}`, { method: 'DELETE' });
            showToast('Memory deleted', 'info');
            loadState();
        }

        // Notifications & Settings
        async function markAllRead() {
            await api('/api/notifications/read-all', { method: 'POST' });
            loadState();
        }
        document.getElementById('settings-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            payload.briefing_enabled = e.target.querySelector('input[name="briefing_enabled"]')?.checked ? 1 : 0;
            const res = await api('/api/settings', { method: 'POST', body: payload });
            showToast(res.message || (res.ok ? 'Config committed!' : 'Save failed'), res.ok ? 'success' : 'error');
            loadState();
        });
        async function testTelegram() {
            const res = await api('/api/integrations/telegram/test', { method: 'POST' });
            showToast(res.ok ? 'Telegram ping transmitted!' : (res.error || 'Ping failed'), res.ok ? 'success' : 'error');
        }
        async function detectTelegramChat() {
            const res = await api('/api/integrations/telegram/detect-chat', { method: 'POST' });
            if (res.ok && res.chat_id) {
                const input = document.querySelector('input[name="telegram_chat_id"]');
                if (input) input.value = res.chat_id;
                showToast(`Operator Chat ID locked: ${res.chat_id}`, 'success');
                loadState();
            } else {
                showToast(res.error || 'Send /start to your bot first', 'error');
            }
        }
        async function disconnectGoogle() {
            await api('/api/integrations/google/disconnect', { method: 'POST' });
            showToast('Google uplink disconnected', 'info');
            location.reload();
        }
        document.getElementById('account-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/account/update', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            showToast(res.message || (res.ok ? 'Operator credentials updated!' : 'Update failed'), res.ok ? 'success' : 'error');
        });

        loadState();
        setInterval(loadState, 20000);

        function updateAgyRunnerButton(enabled) {
            const btn = document.getElementById('agy-runner-btn');
            const lbl = document.getElementById('agy-runner-label');
            if (!btn || !lbl) return;
            lbl.textContent = enabled ? 'AGY: ON' : 'AGY: OFF';
            btn.className = 'talk-hide text-[11px] font-mono-hud px-2.5 py-1.5 border transition flex items-center gap-1.5 ' + (enabled
                ? 'border-emerald-400/60 bg-emerald-950/50 text-emerald-300 hover:bg-emerald-900/50'
                : 'border-[#d4af37]/30 bg-[#0c0904]/80 text-amber-200/60 hover:border-[#f5d061]/60 hover:text-[#ffe28a]');
        }

        async function toggleAgyRunner() {
            const res = await api('/api/antigravity/toggle', { method: 'POST' });
            if (res.ok) {
                updateAgyRunnerButton(!!res.enabled);
                showToast(res.message || (res.enabled ? 'AGY Runner ON' : 'AGY Runner OFF'), res.enabled ? 'success' : 'info');
                pushTelemetry('Antigravity Runner: ' + (res.enabled ? 'ENABLED' : 'PAUSED (0 credits)'));
            } else {
                showToast(res.error || 'Could not toggle Antigravity Runner', 'error');
            }
        }

        // TALK MODE: hide all panels, keep only robot + conversation
        function setTalkMode(on) {
            document.body.classList.toggle('talk-mode', !!on);
            localStorage.setItem('qubit_talk_mode', on ? '1' : '0');
            if (on) {
                if (typeof selectChatMode === 'function' && selectedChatMode !== 'auto') {
                    selectChatMode('auto', false);
                }
                document.querySelector('.nav-btn[data-tab="chat"]')?.click();
                document.getElementById('chat-input')?.focus();
            }
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.body.classList.contains('talk-mode')) setTalkMode(false);
        });
        if (localStorage.getItem('qubit_talk_mode') === '1') setTalkMode(true);

        // Progressive Web App (PWA) Registration & Install Prompt
        let deferredInstallPrompt = null;
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredInstallPrompt = e;
            const btn = document.getElementById('pwa-install-btn');
            if (btn) btn.classList.add('animate-pulse');
        });
        window.addEventListener('appinstalled', () => {
            deferredInstallPrompt = null;
            const btn = document.getElementById('pwa-install-btn');
            if (btn) btn.classList.add('hidden');
            showToast('Q.U.B.I.T. App installed on your device!', 'success');
        });
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            document.getElementById('pwa-install-btn')?.classList.add('hidden');
        }
        async function installQubitApp() {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                const choice = await deferredInstallPrompt.userChoice;
                deferredInstallPrompt = null;
                if (choice.outcome === 'accepted') {
                    showToast('Installing Q.U.B.I.T. App...', 'success');
                }
                return;
            }
            const isIOS = /iP(hone|ad|od)/i.test(navigator.userAgent);
            if (isIOS) {
                showToast('iPhone-এ Safari Share (⬆) → "Add to Home Screen" চাপুন!', 'info');
            } else if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                showToast('ফোনে সরাসরি Install করতে সাইটটি HTTPS লিংক দিয়ে খুলুন, অথবা Chrome menu (⋮) → Add to Home screen দিন।', 'info');
            } else {
                showToast('Browser menu (⋮) থেকে "Install app" বা "Add to Home screen" সিলেক্ট করুন।', 'info');
            }
        }
    </script>
</body>
</html>
