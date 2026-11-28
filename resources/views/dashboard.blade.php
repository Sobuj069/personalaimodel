<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>J.A.R.V.I.S. // PERSONAL AI COMMAND HUD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --hud-cyan: #00f0ff;
            --hud-blue: #0088ff;
            --hud-amber: #ffb800;
            --hud-red: #ff3366;
            --hud-bg: #020814;
        }
        body {
            font-family: 'Rajdhani', system-ui, sans-serif;
            background-color: var(--hud-bg);
            background-image:
                radial-gradient(circle at 50% 0%, rgba(0, 240, 255, 0.11), transparent 50%),
                radial-gradient(circle at 90% 90%, rgba(0, 136, 255, 0.08), transparent 45%),
                linear-gradient(rgba(0, 240, 255, 0.032) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 240, 255, 0.032) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 38px 38px, 38px 38px;
            color: #d6f7ff;
        }
        .font-hud { font-family: 'Orbitron', sans-serif; }
        .font-mono-hud { font-family: 'JetBrains Mono', monospace; }

        .tab-panel { display: none; }
        .tab-panel.active { display: flex; }

        /* Holographic Scanline Overlay */
        .scanlines {
            position: fixed; inset: 0; pointer-events: none; z-index: 50;
            background: repeating-linear-gradient(0deg, rgba(0, 240, 255, 0.015) 0px, rgba(0, 240, 255, 0.015) 1px, transparent 1px, transparent 3px);
        }

        /* HUD Panels */
        .hud-card {
            background: linear-gradient(155deg, rgba(4, 19, 40, 0.88), rgba(2, 10, 24, 0.92));
            border: 1px solid rgba(0, 240, 255, 0.22);
            box-shadow: 0 0 22px rgba(0, 240, 255, 0.06), inset 0 0 18px rgba(0, 240, 255, 0.03);
            position: relative;
        }
        .hud-card::before, .hud-card::after {
            content: ''; position: absolute; width: 10px; height: 10px; pointer-events: none;
        }
        .hud-card::before { top: -1px; left: -1px; border-top: 2px solid #00f0ff; border-left: 2px solid #00f0ff; }
        .hud-card::after { bottom: -1px; right: -1px; border-bottom: 2px solid #00f0ff; border-right: 2px solid #00f0ff; }

        .hud-input {
            background: rgba(2, 10, 24, 0.92);
            border: 1px solid rgba(0, 240, 255, 0.28);
            color: #e2fbff;
            transition: all 0.2s ease;
        }
        .hud-input:focus {
            outline: none;
            border-color: #00f0ff;
            box-shadow: 0 0 14px rgba(0, 240, 255, 0.25);
        }

        .hud-btn {
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.18), rgba(0, 136, 255, 0.22));
            border: 1px solid rgba(0, 240, 255, 0.5);
            color: #9bf7ff;
            transition: all 0.2s ease;
        }
        .hud-btn:hover {
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.34), rgba(0, 136, 255, 0.38));
            box-shadow: 0 0 18px rgba(0, 240, 255, 0.35);
            color: #ffffff;
        }

        .hud-btn-primary {
            background: linear-gradient(90deg, #00e5ff, #00a2ff);
            color: #021020;
            font-weight: 700;
            box-shadow: 0 0 20px rgba(0, 240, 255, 0.35);
            transition: all 0.2s ease;
        }
        .hud-btn-primary:hover {
            filter: brightness(1.12);
            box-shadow: 0 0 28px rgba(0, 240, 255, 0.55);
        }

        /* Nav Button Active */
        .nav-btn.active {
            background: linear-gradient(90deg, rgba(0, 240, 255, 0.22), rgba(0, 240, 255, 0.04));
            border-left: 3px solid #00f0ff;
            color: #00f0ff;
            text-shadow: 0 0 10px rgba(0, 240, 255, 0.5);
        }

        /* Animated JARVIS Core */
        @keyframes spinCW { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes spinCCW { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes coreGlow {
            0%, 100% { box-shadow: 0 0 18px rgba(0, 240, 255, 0.7), 0 0 42px rgba(0, 240, 255, 0.35); transform: scale(1); }
            50% { box-shadow: 0 0 28px rgba(0, 240, 255, 1), 0 0 65px rgba(0, 240, 255, 0.65); transform: scale(1.06); }
        }
        @keyframes waveBar {
            0%, 100% { height: 6px; }
            50% { height: 24px; }
        }
        .jarvis-ring-1 { animation: spinCW 18s linear infinite; }
        .jarvis-ring-2 { animation: spinCCW 11s linear infinite; }
        .jarvis-ring-3 { animation: spinCW 6s linear infinite; }
        .jarvis-core-orb { animation: coreGlow 2.8s ease-in-out infinite; }

        /* Processing / Active Turbo State */
        .jarvis-busy .jarvis-ring-1 { animation-duration: 2.5s; border-color: rgba(255, 184, 0, 0.85); }
        .jarvis-busy .jarvis-ring-2 { animation-duration: 1.6s; border-top-color: #ffb800; border-bottom-color: #00f0ff; }
        .jarvis-busy .jarvis-ring-3 { animation-duration: 1s; }
        .jarvis-busy .jarvis-core-orb {
            background: radial-gradient(circle, #fff6d6 0%, #ffb800 45%, #00c8ff 100%);
            box-shadow: 0 0 32px rgba(255, 184, 0, 0.9), 0 0 65px rgba(0, 240, 255, 0.65);
        }

        .eq-bar { width: 3px; height: 6px; background: #00f0ff; border-radius: 2px; transition: height 0.15s; }
        .eq-active .eq-bar:nth-child(1) { animation: waveBar 0.55s ease-in-out infinite 0.05s; }
        .eq-active .eq-bar:nth-child(2) { animation: waveBar 0.45s ease-in-out infinite 0.15s; }
        .eq-active .eq-bar:nth-child(3) { animation: waveBar 0.6s ease-in-out infinite 0.25s; }
        .eq-active .eq-bar:nth-child(4) { animation: waveBar 0.4s ease-in-out infinite 0.1s; }
        .eq-active .eq-bar:nth-child(5) { animation: waveBar 0.5s ease-in-out infinite 0.2s; }

        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(2, 10, 24, 0.9); }
        ::-webkit-scrollbar-thumb { background: rgba(0, 240, 255, 0.35); border-radius: 2px; }
    </style>
</head>
<body class="h-screen overflow-hidden flex flex-col select-none md:select-auto">
    <div class="scanlines"></div>

    <!-- TOP STARK TELEMETRY HUD BAR -->
    <header class="h-14 px-4 bg-[#030d1e]/95 border-b border-cyan-500/30 flex items-center justify-between gap-3 shrink-0 z-20 shadow-[0_0_25px_rgba(0,240,255,0.08)]">
        <div class="flex items-center gap-3 min-w-0">
            <div class="relative w-8 h-8 flex items-center justify-center shrink-0">
                <div class="jarvis-ring-1 absolute inset-0 rounded-full border border-dashed border-cyan-400"></div>
                <div class="w-3.5 h-3.5 rounded-full bg-cyan-300 shadow-[0_0_12px_#00f0ff]"></div>
            </div>
            <div class="truncate">
                <div class="font-hud text-sm md:text-base font-bold tracking-[0.22em] text-cyan-300 drop-shadow-[0_0_8px_rgba(0,240,255,0.6)]">
                    J.A.R.V.I.S. <span class="hidden sm:inline text-[10px] font-mono-hud text-cyan-500/90 tracking-widest">// MK-IV HUD</span>
                </div>
                <div class="text-[10px] font-mono-hud text-cyan-400/70 tracking-wider uppercase truncate">
                    OPERATOR: {{ strtoupper($ownerName) }} • CORE: <span id="sidebar-model">{{ $currentModel }}</span>
                </div>
            </div>
        </div>

        <!-- Center Telemetry Status Pills -->
        <div class="hidden xl:flex items-center gap-4 text-[11px] font-mono-hud">
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-cyan-500/25 bg-cyan-950/30">
                <span class="w-2 h-2 rounded-full {{ $geminiConfigured ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-rose-500' }}"></span>
                <span class="text-cyan-300/80">NEURAL</span>
                <span class="{{ $geminiConfigured ? 'text-emerald-300' : 'text-rose-400' }}">{{ $geminiConfigured ? 'ONLINE' : 'OFFLINE' }}</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-cyan-500/25 bg-cyan-950/30">
                <span class="w-2 h-2 rounded-full {{ $googleConnected ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-amber-400 animate-pulse' }}"></span>
                <span class="text-cyan-300/80">GMAIL/YT</span>
                <span class="{{ $googleConnected ? 'text-emerald-300' : 'text-amber-300' }}">{{ $googleConnected ? 'LINKED' : 'STANDBY' }}</span>
            </div>
            <div class="flex items-center gap-1.5 px-2.5 py-1 border border-cyan-500/25 bg-cyan-950/30">
                <span class="w-2 h-2 rounded-full {{ $telegramConfigured ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-slate-500' }}"></span>
                <span class="text-cyan-300/80">TELEGRAM</span>
                <span class="{{ $telegramConfigured ? 'text-emerald-300' : 'text-slate-400' }}">{{ $telegramConfigured ? 'ACTIVE' : 'IDLE' }}</span>
            </div>
        </div>

        <!-- Right Controls: Voice Toggle, Live Clock, Logout -->
        <div class="flex items-center gap-2 shrink-0">
            <button id="voice-toggle-btn" onclick="toggleVoiceReply()" title="Toggle JARVIS Voice Reply"
                class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-cyan-500/35 bg-cyan-950/40 text-cyan-300 hover:bg-cyan-500/20 transition flex items-center gap-1.5">
                <span id="voice-toggle-icon">🔇</span>
                <span class="hidden sm:inline" id="voice-toggle-label">VOICE OFF</span>
            </button>
            <div class="hidden md:block text-right font-mono-hud px-2 border-l border-cyan-500/25">
                <div id="hud-time" class="text-xs text-cyan-300 font-semibold leading-tight">00:00:00</div>
                <div id="hud-date" class="text-[10px] text-cyan-500/80 leading-tight">---</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button title="Terminate Session" class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-rose-500/40 bg-rose-950/40 hover:bg-rose-500/25 text-rose-300 transition">
                    EXIT
                </button>
            </form>
        </div>
    </header>

    <!-- BODY: LEFT TACTICAL RAIL + CENTER WORKSPACE + RIGHT JARVIS CORE HUD -->
    <div class="flex-1 flex flex-col md:flex-row min-h-0 overflow-hidden">

        <!-- Left Navigation Rail -->
        <aside class="w-full md:w-56 bg-[#030b1a]/90 border-b md:border-b-0 md:border-r border-cyan-500/25 flex md:flex-col shrink-0 z-10">
            <div class="hidden md:block px-4 pt-4 pb-2 text-[10px] font-mono-hud tracking-[0.22em] text-cyan-500/70 uppercase">
                // SUBSYSTEM MODULES
            </div>

            <nav class="p-2 flex md:flex-col gap-1 overflow-x-auto md:overflow-visible flex-1">
                <button data-tab="chat" class="nav-btn active flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>◈ NEURAL COMMAND</span>
                </button>
                <button data-tab="tasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>⚡ TASK PROTOCOLS</span>
                    <span id="badge-tasks" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-amber-500/20 border border-amber-400/50 text-amber-300">0</span>
                </button>
                <button data-tab="emails" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>✉ COMMS / GMAIL</span>
                    <span id="badge-emails" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-cyan-500/20 border border-cyan-400/50 text-cyan-200">0</span>
                </button>
                <button data-tab="youtube" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>▶ YOUTUBE UPLINK</span>
                    <span id="badge-youtube" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-rose-500/20 border border-rose-400/50 text-rose-300">0</span>
                </button>
                <button data-tab="notifications" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>◎ ALERT FEED</span>
                    <span id="badge-notifs" class="hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-cyan-400 text-slate-950 font-bold">0</span>
                </button>
                <button data-tab="settings" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold tracking-wide text-cyan-200/75 hover:bg-cyan-500/10 hover:text-cyan-200 whitespace-nowrap transition">
                    <span>⚙ SYSTEM CONFIG</span>
                </button>
            </nav>

            <!-- Compact Diagnostics Footer (Desktop) -->
            <div class="hidden md:block p-3 border-t border-cyan-500/20 font-mono-hud text-[10px] text-cyan-400/75 space-y-1.5 bg-slate-950/60">
                <div class="flex justify-between"><span>24/7 DAEMON</span><span class="text-emerald-400">ARMED</span></div>
                <div class="flex justify-between"><span>APPROVALS</span><span id="stat-approvals" class="text-amber-300">0</span></div>
                <div class="flex justify-between"><span>COMPLETED</span><span id="stat-completed" class="text-cyan-300">0</span></div>
            </div>
        </aside>

        <!-- CENTER COMMAND WORKSPACE -->
        <main class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">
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
            <div id="toast" class="hidden fixed bottom-5 right-5 z-50 px-4 py-3 border text-xs font-mono-hud shadow-[0_0_25px_rgba(0,240,255,0.25)] max-w-sm"></div>

            <!-- TAB 1: NEURAL COMMAND (CHAT) -->
            <section id="tab-chat" class="tab-panel active flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 flex items-center justify-between bg-[#030e22]/70 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">Neural Command Interface</h2>
                        <p class="text-xs text-cyan-200/60">Speak or type in Banglish, Bangla, or English — J.A.R.V.I.S. executes autonomous tools in real time.</p>
                    </div>
                    <button onclick="clearChat()" class="text-[11px] font-mono-hud px-3 py-1.5 border border-cyan-500/30 bg-cyan-950/40 hover:bg-cyan-500/20 text-cyan-300">
                        PURGE LOG
                    </button>
                </div>

                <div id="chat-messages" class="flex-1 overflow-y-auto p-5 space-y-4"></div>

                <!-- Quick Tactical Directives -->
                <div class="px-5 pt-2.5 pb-1.5 flex flex-wrap gap-2 border-t border-cyan-500/20 bg-[#030d1e]/60 shrink-0">
                    <button onclick="quickPrompt('Amar full system status check koro — ki ki connected ache ar koto gula pending task ache?')" class="text-[11px] font-mono-hud px-2.5 py-1 border border-cyan-500/30 bg-cyan-950/40 hover:bg-cyan-400/20 text-cyan-200 transition">
                        ◈ DIAGNOSTICS
                    </button>
                    <button onclick="quickPrompt('Amar unread email gula check kore summary dao ar dorkar hole reply draft kore approval-e pathao')" class="text-[11px] font-mono-hud px-2.5 py-1 border border-cyan-500/30 bg-cyan-950/40 hover:bg-cyan-400/20 text-cyan-200 transition">
                        ✉ SCAN INBOX
                    </button>
                    <button onclick="quickPrompt('Kal sokal 10 tay YouTube-e ekta AI Tech video upload korar task schedule koro with catchy Banglish SEO title and tags')" class="text-[11px] font-mono-hud px-2.5 py-1 border border-cyan-500/30 bg-cyan-950/40 hover:bg-cyan-400/20 text-cyan-200 transition">
                        ▶ SCHEDULE UPLOAD
                    </button>
                    <button onclick="quickPrompt('Ajke rat 9 tay amake notification diye remind koro jeno new video edit complete kori')" class="text-[11px] font-mono-hud px-2.5 py-1 border border-cyan-500/30 bg-cyan-950/40 hover:bg-cyan-400/20 text-cyan-200 transition">
                        ⏱ SET REMINDER
                    </button>
                </div>

                <!-- Command Input Bar with Voice Mic -->
                <form id="chat-form" class="p-4 bg-[#020a18]/90 border-t border-cyan-500/25 shrink-0 flex gap-2">
                    <button type="button" id="mic-btn" onclick="startVoiceInput()" title="Speak Command to J.A.R.V.I.S."
                        class="px-3.5 py-3 hud-btn font-mono-hud text-sm shrink-0">
                        🎤
                    </button>
                    <input id="chat-input" type="text" placeholder="Enter directive for J.A.R.V.I.S... (e.g. Amar unread mail check koro)"
                        class="flex-1 px-4 py-3 hud-input text-sm font-medium tracking-wide" autocomplete="off">
                    <button id="chat-send-btn" type="submit"
                        class="px-6 py-3 hud-btn-primary font-hud text-xs tracking-[0.2em] uppercase shrink-0">
                        EXECUTE
                    </button>
                </form>
            </section>

            <!-- TAB 2: TASK PROTOCOLS & APPROVALS -->
            <section id="tab-tasks" class="tab-panel flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 flex flex-wrap items-center justify-between gap-2 bg-[#030e22]/70 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">Autonomous Task Protocols</h2>
                        <p class="text-xs text-cyan-200/60">24/7 Cloud Scheduler runs due protocols even while your PC is offline. Critical ops await operator authorization.</p>
                    </div>
                    <button onclick="runDueTasks()" class="text-xs font-hud tracking-wider px-4 py-2 hud-btn-primary uppercase">
                        ▶ RUN DUE PROTOCOLS
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    <form id="task-form" class="hud-card p-4 grid grid-cols-1 md:grid-cols-12 gap-3">
                        <input name="title" required placeholder="Protocol Directive Title..." class="md:col-span-4 px-3 py-2 hud-input text-sm">
                        <select name="type" class="md:col-span-2 px-3 py-2 hud-input text-sm">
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
            <section id="tab-emails" class="tab-panel flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 flex flex-wrap items-center justify-between gap-2 bg-[#030e22]/70 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">Gmail Neural Comms</h2>
                        <p class="text-xs text-cyan-200/60">Intercept unread messages, synthesize executive summaries & draft replies for 1-click authorization.</p>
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
            <section id="tab-youtube" class="tab-panel flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 bg-[#030e22]/70 shrink-0">
                    <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">YouTube Broadcast Uplink</h2>
                    <p class="text-xs text-cyan-200/60">Generate high-CTR SEO metadata via Gemini and schedule automated uploads from Google Drive or local storage.</p>
                </div>

                <div class="flex-1 overflow-y-auto p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-5 space-y-4">
                        <div class="hud-card p-4 space-y-2.5 border-amber-400/40">
                            <div class="text-xs font-hud tracking-widest text-amber-300 uppercase">✨ AI SEO Synthesizer</div>
                            <div class="flex gap-2">
                                <input id="yt-topic" type="text" placeholder="Video topic (e.g. Build JARVIS Personal AI)" class="flex-1 px-3 py-2 hud-input text-xs">
                                <button type="button" onclick="generateYoutubeSeo()" id="yt-seo-btn" class="px-3.5 py-2 hud-btn-primary font-hud text-[11px] uppercase shrink-0">SYNTH</button>
                            </div>
                        </div>

                        <form id="youtube-form" class="hud-card p-4 space-y-3">
                            <div class="text-xs font-hud tracking-widest text-cyan-300 uppercase">// Queue Broadcast Payload</div>
                            <input id="yt-title" name="title" required maxlength="100" placeholder="Video Title" class="w-full px-3 py-2 hud-input text-sm">
                            <textarea id="yt-desc" name="description" rows="4" placeholder="Video Description & Hashtags..." class="w-full px-3 py-2 hud-input text-sm"></textarea>
                            <input id="yt-tags" name="tags" placeholder="SEO Tags (comma separated)" class="w-full px-3 py-2 hud-input text-sm">

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="text-[10px] font-mono-hud text-cyan-400/80 uppercase block mb-1">Visibility</label>
                                    <select name="privacy_status" class="w-full px-3 py-2 hud-input text-sm">
                                        <option value="private">Private (Safe)</option>
                                        <option value="unlisted">Unlisted</option>
                                        <option value="public">Public</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] font-mono-hud text-cyan-400/80 uppercase block mb-1">Media Source</label>
                                    <select id="yt-source" name="video_source" onchange="toggleYtSource()" class="w-full px-3 py-2 hud-input text-sm">
                                        <option value="google_drive">Google Drive File ID (24/7)</option>
                                        <option value="local">Local Video File</option>
                                    </select>
                                </div>
                            </div>

                            <div id="yt-drive-wrap">
                                <label class="text-[10px] font-mono-hud text-cyan-400/80 uppercase block mb-1">Google Drive File ID</label>
                                <input name="drive_file_id" placeholder="e.g. 1AbCdEfGhIjKlMnOpQrStUvWxYz" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                            </div>

                            <div id="yt-file-wrap" class="hidden">
                                <label class="text-[10px] font-mono-hud text-cyan-400/80 uppercase block mb-1">Video File (.mp4 / .mov)</label>
                                <input type="file" name="video_file" accept="video/*" class="w-full text-xs text-cyan-200 file:mr-3 file:py-1.5 file:px-3 file:border file:border-cyan-500/40 file:bg-cyan-950 file:text-cyan-300">
                            </div>

                            <div>
                                <label class="text-[10px] font-mono-hud text-cyan-400/80 uppercase block mb-1">Scheduled Launch Time (Optional)</label>
                                <input type="datetime-local" name="scheduled_at" class="w-full px-3 py-2 hud-input text-xs font-mono-hud">
                            </div>

                            <button type="submit" class="w-full py-2.5 hud-btn-primary font-hud text-xs tracking-[0.2em] uppercase">
                                LOCK INTO UPLOAD QUEUE
                            </button>
                        </form>
                    </div>

                    <div class="lg:col-span-7 space-y-3">
                        <div class="text-xs font-hud tracking-widest text-cyan-300 uppercase">// Active Upload Manifest</div>
                        <div id="youtube-list" class="space-y-3"></div>
                    </div>
                </div>
            </section>

            <!-- TAB 5: ALERT FEED -->
            <section id="tab-notifications" class="tab-panel flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 flex items-center justify-between bg-[#030e22]/70 shrink-0">
                    <div>
                        <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">Holographic Alert Feed</h2>
                        <p class="text-xs text-cyan-200/60">All telemetry events & approval alerts mirrored live to your Telegram terminal.</p>
                    </div>
                    <button onclick="markAllRead()" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">ACKNOWLEDGE ALL</button>
                </div>
                <div id="notifications-list" class="flex-1 overflow-y-auto p-5 space-y-3"></div>
            </section>

            <!-- TAB 6: SYSTEM CONFIG & INTEGRATIONS -->
            <section id="tab-settings" class="tab-panel flex-1 flex-col h-full overflow-hidden">
                <div class="px-5 py-3 border-b border-cyan-500/20 bg-[#030e22]/70 shrink-0">
                    <h2 class="font-hud text-sm tracking-[0.18em] text-cyan-300 uppercase">System Configuration & Uplinks</h2>
                    <p class="text-xs text-cyan-200/60">Calibrate Gemini Neural Core, Google OAuth (Gmail/YouTube/Drive), Telegram Relay & 24/7 Cron.</p>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5 max-w-4xl">
                    <form id="settings-form" class="space-y-5">
                        <div class="hud-card p-5 space-y-3">
                            <div class="font-hud text-xs tracking-[0.18em] text-cyan-300 uppercase">◈ Gemini Neural Core & Persona</div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">OPERATOR NAME</label>
                                    <input name="owner_name" value="{{ $ownerName }}" class="w-full px-3 py-2 hud-input text-sm">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">NEURAL MODEL</label>
                                    <select name="gemini_model" class="w-full px-3 py-2 hud-input text-sm">
                                        @foreach ($availableModels as $modelId => $label)
                                            <option value="{{ $modelId }}" @selected($currentModel === $modelId)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">GEMINI API KEY (LEAVE BLANK TO KEEP ACTIVE KEY)</label>
                                <input name="gemini_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace API key" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                            </div>
                            <div>
                                <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">CUSTOM DIRECTIVES / PERSONALITY RULES</label>
                                <textarea name="custom_instructions" rows="3" placeholder="e.g., Address me as Sir/Boss in stylish Banglish like JARVIS. Draft concise professional replies for sponsor emails." class="w-full px-3 py-2 hud-input text-sm">{{ $customInstructions }}</textarea>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-cyan-300 uppercase">◈ Google OAuth (Gmail + YouTube + Drive)</div>
                                <div class="flex gap-2">
                                    @if ($googleConnected)
                                        <button type="button" onclick="disconnectGoogle()" class="text-xs font-mono-hud px-3 py-1.5 border border-rose-500/40 bg-rose-950/40 text-rose-300">DISCONNECT</button>
                                    @endif
                                    <a href="{{ route('google.connect') }}" class="text-xs font-hud tracking-wider px-4 py-1.5 hud-btn-primary uppercase">
                                        {{ $googleConnected ? 'RECONNECT GOOGLE' : 'CONNECT GOOGLE' }}
                                    </a>
                                </div>
                            </div>
                            <div class="text-xs font-mono-hud text-cyan-300/75">
                                Authorised Redirect URI:
                                <code class="block mt-1 p-2 bg-slate-950/90 border border-cyan-500/25 text-cyan-300 select-all">{{ $googleRedirectUri }}</code>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">GOOGLE CLIENT ID</label>
                                    <input name="google_client_id" value="{{ $googleClientId }}" placeholder="xxxx.apps.googleusercontent.com" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">GOOGLE CLIENT SECRET</label>
                                    <input name="google_client_secret" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Click only to update secret" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                        </div>

                        <div class="hud-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-hud text-xs tracking-[0.18em] text-cyan-300 uppercase">◈ Telegram Remote Relay</div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="detectTelegramChat()" class="text-xs font-mono-hud px-3 py-1.5 hud-btn">AUTO-DETECT ID</button>
                                    <button type="button" onclick="testTelegram()" class="text-xs font-hud tracking-wider px-3.5 py-1.5 hud-btn-primary uppercase">PING TEST</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">BOT TOKEN</label>
                                    <input name="telegram_bot_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                                <div>
                                    <label class="text-[11px] font-mono-hud text-cyan-400/80 block mb-1">OPERATOR CHAT ID</label>
                                    <input name="telegram_chat_id" value="{{ $telegramChatId }}" placeholder="e.g. 8537645733" class="w-full px-3 py-2 hud-input text-sm font-mono-hud">
                                </div>
                            </div>
                            <div class="text-xs font-mono-hud text-cyan-400/75">
                                Webhook Uplink: <code class="px-1.5 py-0.5 bg-slate-950 text-cyan-300 select-all">{{ $telegramWebhookUrl }}</code>
                            </div>
                        </div>

                        <button type="submit" class="px-6 py-2.5 hud-btn-primary font-hud text-xs tracking-[0.2em] uppercase">
                            COMMIT SYSTEM CONFIG
                        </button>
                    </form>

                    <!-- 24/7 Cron Heartbeat -->
                    <div class="hud-card p-5 space-y-2 border-emerald-400/35">
                        <div class="font-hud text-xs tracking-[0.18em] text-emerald-300 uppercase">☁ 24/7 Cloud Heartbeat URL</div>
                        <p class="text-xs text-cyan-200/70">Ping this endpoint every minute (or via cPanel Cron) to keep J.A.R.V.I.S. executing tasks while your PC is offline:</p>
                        <code class="block p-2.5 bg-slate-950/90 border border-emerald-500/30 text-emerald-300 text-xs font-mono-hud select-all break-all">{{ $cronUrl }}</code>
                    </div>

                    <!-- Security Credentials -->
                    <form id="account-form" class="hud-card p-5 space-y-3">
                        <div class="font-hud text-xs tracking-[0.18em] text-amber-300 uppercase">🔐 Operator Security Override</div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input name="name" value="{{ auth()->user()->name }}" required placeholder="Operator Name" class="px-3 py-2 hud-input text-sm">
                            <input name="email" type="email" value="{{ auth()->user()->email }}" required placeholder="Operator Email" class="px-3 py-2 hud-input text-sm font-mono-hud">
                            <input name="password" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="New Passcode (optional)" class="px-3 py-2 hud-input text-sm font-mono-hud">
                        </div>
                        <button type="submit" class="px-4 py-2 border border-amber-400/50 bg-amber-500/20 hover:bg-amber-500/35 text-amber-200 font-hud text-xs tracking-wider uppercase">
                            UPDATE CREDENTIALS
                        </button>
                    </form>
                </div>
            </section>
        </main>

        <!-- RIGHT HOLOGRAPHIC JARVIS CORE TELEMETRY PANEL (Desktop XL+) -->
        <aside class="hidden lg:flex w-72 bg-[#030b1a]/90 border-l border-cyan-500/25 flex-col p-4 gap-4 shrink-0 overflow-y-auto">
            <!-- Animated Arc Reactor Core -->
            <div id="jarvis-core-box" class="hud-card p-5 flex flex-col items-center text-center">
                <div class="text-[10px] font-mono-hud tracking-[0.25em] text-cyan-400/80 uppercase mb-3">
                    NEURAL CORE // ONLINE
                </div>
                <div class="relative w-36 h-36 flex items-center justify-center my-1">
                    <!-- Outer segmented ring -->
                    <div class="jarvis-ring-1 absolute inset-0 rounded-full border-2 border-dashed border-cyan-400/55"></div>
                    <!-- Mid arc ring -->
                    <div class="jarvis-ring-2 absolute inset-2.5 rounded-full border-[3px] border-t-cyan-300 border-r-transparent border-b-sky-400 border-l-cyan-500/40"></div>
                    <!-- Inner scanner ring -->
                    <div class="jarvis-ring-3 absolute inset-6 rounded-full border border-dotted border-cyan-300/80"></div>
                    <!-- Glowing Core Orb -->
                    <div class="jarvis-core-orb w-16 h-16 rounded-full bg-gradient-to-br from-white via-cyan-300 to-blue-600 flex items-center justify-center">
                        <div class="w-7 h-7 rounded-full bg-white/90 shadow-[0_0_15px_#ffffff]"></div>
                    </div>
                </div>

                <!-- Voice Equalizer Bars -->
                <div id="jarvis-eq" class="flex items-end justify-center gap-1.5 h-7 mt-3">
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                    <div class="eq-bar"></div>
                </div>

                <div id="jarvis-state-label" class="font-hud text-xs tracking-[0.22em] text-cyan-300 mt-2">
                    STANDBY // READY
                </div>
                <div class="text-[11px] font-mono-hud text-cyan-400/65 mt-1">
                    Awaiting operator directive
                </div>
            </div>

            <!-- Live Metrics Grid -->
            <div class="grid grid-cols-2 gap-2.5 font-mono-hud">
                <div class="hud-card p-3">
                    <div class="text-[10px] text-cyan-400/70">PENDING</div>
                    <div id="hud-stat-pending" class="font-hud text-xl text-cyan-300 mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-amber-400/80">APPROVALS</div>
                    <div id="hud-stat-approval" class="font-hud text-xl text-amber-300 mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-sky-400/80">UNREAD MAIL</div>
                    <div id="hud-stat-emails" class="font-hud text-xl text-sky-300 mt-0.5">0</div>
                </div>
                <div class="hud-card p-3">
                    <div class="text-[10px] text-rose-400/80">YT QUEUE</div>
                    <div id="hud-stat-yt" class="font-hud text-xl text-rose-300 mt-0.5">0</div>
                </div>
            </div>

            <!-- Recent Tool Telemetry -->
            <div class="hud-card p-3.5 flex-1 flex flex-col min-h-[150px]">
                <div class="text-[10px] font-hud tracking-[0.2em] text-cyan-300 uppercase mb-2 pb-1.5 border-b border-cyan-500/20">
                    // LIVE TELEMETRY LOG
                </div>
                <div id="telemetry-log" class="space-y-2 text-[11px] font-mono-hud text-cyan-200/80 overflow-y-auto flex-1">
                    <div class="text-cyan-400/60">&gt; Core initialized.</div>
                    <div class="text-cyan-400/60">&gt; Listening for commands...</div>
                </div>
            </div>
        </aside>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        let state = null;
        let voiceReplyEnabled = false;

        // Live HUD Clock
        function updateHudClock() {
            const now = new Date();
            const t = document.getElementById('hud-time');
            const d = document.getElementById('hud-date');
            if (t) t.textContent = now.toLocaleTimeString('en-GB', { hour12: false });
            if (d) d.textContent = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).toUpperCase();
        }
        updateHudClock();
        setInterval(updateHudClock, 1000);

        function setJarvisMode(mode, text) {
            const box = document.getElementById('jarvis-core-box');
            const eq = document.getElementById('jarvis-eq');
            const label = document.getElementById('jarvis-state-label');
            if (!box || !label) return;
            box.classList.toggle('jarvis-busy', mode === 'busy' || mode === 'listening');
            eq?.classList.toggle('eq-active', mode === 'busy' || mode === 'speaking' || mode === 'listening');
            label.textContent = text;
        }

        function pushTelemetry(line) {
            const log = document.getElementById('telemetry-log');
            if (!log) return;
            const time = new Date().toLocaleTimeString('en-GB', { hour12: false });
            const div = document.createElement('div');
            div.className = 'text-cyan-300/90 border-l-2 border-cyan-400/60 pl-2';
            div.textContent = `[${time}] ${line}`;
            log.prepend(div);
            while (log.children.length > 14) log.removeChild(log.lastChild);
        }

        function toggleVoiceReply() {
            voiceReplyEnabled = !voiceReplyEnabled;
            document.getElementById('voice-toggle-icon').textContent = voiceReplyEnabled ? '🔊' : '🔇';
            document.getElementById('voice-toggle-label').textContent = voiceReplyEnabled ? 'VOICE ON' : 'VOICE OFF';
            showToast(voiceReplyEnabled ? 'J.A.R.V.I.S. Voice Synthesis Enabled' : 'Voice Synthesis Muted', 'info');
            if (!voiceReplyEnabled && 'speechSynthesis' in window) window.speechSynthesis.cancel();
        }

        function speakText(text) {
            if (!voiceReplyEnabled || !('speechSynthesis' in window)) return;
            window.speechSynthesis.cancel();
            const clean = String(text).replace(/[*_`#]/g, '').slice(0, 400);
            const utter = new SpeechSynthesisUtterance(clean);
            utter.rate = 1.03;
            utter.pitch = 0.92;
            utter.onstart = () => setJarvisMode('speaking', 'SPEAKING // AUDIO');
            utter.onend = () => setJarvisMode('idle', 'STANDBY // READY');
            window.speechSynthesis.speak(utter);
        }

        function startVoiceInput() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                return showToast('Voice recognition works best in Chrome / Edge.', 'error');
            }
            const rec = new SpeechRecognition();
            rec.lang = 'en-US';
            rec.interimResults = false;
            const btn = document.getElementById('mic-btn');
            btn.classList.add('border-amber-400', 'text-amber-300');
            setJarvisMode('listening', 'LISTENING // MIC');
            pushTelemetry('Voice mic listening...');

            rec.onresult = (e) => {
                const transcript = e.results[0][0].transcript;
                document.getElementById('chat-input').value = transcript;
                pushTelemetry('Voice captured: ' + transcript.slice(0, 35));
                document.getElementById('chat-form').requestSubmit();
            };
            rec.onerror = () => {
                showToast('Mic input cancelled or unavailable.', 'error');
                setJarvisMode('idle', 'STANDBY // READY');
            };
            rec.onend = () => {
                btn.classList.remove('border-amber-400', 'text-amber-300');
            };
            rec.start();
        }

        function showToast(msg, type = 'info') {
            const el = document.getElementById('toast');
            el.textContent = (type === 'error' ? '[ALERT] ' : type === 'success' ? '[OK] ' : '[SYS] ') + msg;
            el.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 border text-xs font-mono-hud shadow-2xl max-w-sm ' + (
                type === 'error' ? 'bg-rose-950/95 border-rose-500/60 text-rose-200' :
                type === 'success' ? 'bg-emerald-950/95 border-emerald-400/60 text-emerald-200' :
                'bg-[#03132b]/95 border-cyan-400/50 text-cyan-200'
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
            const res = await fetch(url, { ...options, headers });
            const data = await res.json().catch(() => ({ ok: false, error: 'Invalid server response' }));
            if (!res.ok && data.ok !== false) data.ok = false;
            return data;
        }

        // Navigation Tabs
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tab = btn.dataset.tab;
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                document.getElementById('tab-' + tab).classList.add('active');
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
            document.getElementById('sidebar-model').textContent = state.status.model;
            setBadge('badge-tasks', state.stats.pending_tasks + state.stats.awaiting_approval);
            setBadge('badge-emails', state.stats.unread_emails);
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
            renderTasks();
            renderEmails();
            renderYoutube();
            renderNotifications();
        }

        function renderChat() {
            const container = document.getElementById('chat-messages');
            if (!state.messages.length) {
                container.innerHTML = `
                    <div class="max-w-lg mx-auto mt-8 text-center space-y-3 hud-card p-7">
                        <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
                            <div class="jarvis-ring-1 absolute inset-0 rounded-full border border-dashed border-cyan-400/70"></div>
                            <div class="jarvis-ring-2 absolute inset-2 rounded-full border-2 border-t-cyan-300 border-b-sky-500 border-l-transparent border-r-transparent"></div>
                            <div class="jarvis-core-orb w-8 h-8 rounded-full bg-cyan-300"></div>
                        </div>
                        <h3 class="font-hud text-base tracking-[0.2em] text-cyan-300 uppercase">At your service, {{ $ownerName }}.</h3>
                        <p class="text-sm text-cyan-100/70">All systems are online. Issue a voice or text directive to manage Gmail, schedule YouTube broadcasts, or deploy autonomous background tasks.</p>
                    </div>`;
                return;
            }
            container.innerHTML = state.messages.map(m => {
                const isUser = m.role === 'user';
                const toolsHtml = (m.tool_calls && m.tool_calls.length)
                    ? `<div class="mt-2.5 pt-2 border-t border-cyan-500/25 flex flex-wrap gap-1.5">` +
                      m.tool_calls.map(t => `<span class="font-mono-hud text-[10px] px-2 py-0.5 bg-amber-500/15 text-amber-300 border border-amber-400/40">⚡ EXEC:${esc(t.name)}</span>`).join('') +
                      `</div>`
                    : '';
                return `
                    <div class="flex ${isUser ? 'justify-end' : 'justify-start'}">
                        <div class="max-w-2xl px-4 py-3 text-sm leading-relaxed whitespace-pre-wrap ${
                            isUser
                                ? 'bg-gradient-to-r from-cyan-500/25 to-blue-600/25 border border-cyan-400/50 text-cyan-50 shadow-[0_0_15px_rgba(0,240,255,0.12)]'
                                : 'hud-card text-cyan-100'
                        }">
                            <div class="text-[10px] font-mono-hud uppercase tracking-widest mb-1 ${isUser ? 'text-cyan-300/80 text-right' : 'text-amber-300/90'}">
                                ${isUser ? 'OPERATOR' : 'J.A.R.V.I.S. // NEURAL RESPONSE'}
                            </div>
                            <div>${esc(m.content)}</div>${toolsHtml}
                        </div>
                    </div>`;
            }).join('');
            container.scrollTop = container.scrollHeight;
        }

        function renderTasks() {
            const el = document.getElementById('tasks-list');
            if (!state.tasks.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-cyan-400/60 border border-dashed border-cyan-500/30">// NO ACTIVE TASK PROTOCOLS QUEUED</div>`;
                return;
            }
            const colors = {
                awaiting_approval: 'bg-amber-500/20 text-amber-300 border-amber-400/60',
                scheduled: 'bg-cyan-500/15 text-cyan-300 border-cyan-400/50',
                pending: 'bg-sky-500/15 text-sky-300 border-sky-400/50',
                completed: 'bg-emerald-500/15 text-emerald-300 border-emerald-400/50',
                failed: 'bg-rose-500/15 text-rose-300 border-rose-500/50',
                cancelled: 'bg-slate-900 text-slate-400 border-slate-700',
            };
            el.innerHTML = state.tasks.map(t => `
                <div class="hud-card p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-base text-cyan-100">${esc(t.title)}</span>
                            <span class="font-mono-hud text-[10px] uppercase px-2 py-0.5 border ${colors[t.status] || 'border-cyan-500/30 text-cyan-300'}">${esc(t.status)}</span>
                            <span class="font-mono-hud text-[10px] uppercase px-2 py-0.5 bg-slate-950 border border-cyan-500/20 text-cyan-400/80">${esc(t.type)}</span>
                        </div>
                        ${t.description ? `<p class="text-xs text-cyan-200/75 whitespace-pre-wrap">${esc(t.description)}</p>` : ''}
                        <div class="text-[11px] font-mono-hud text-cyan-400/70 flex flex-wrap gap-3">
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
                        <button onclick="deleteTask(${t.id})" class="text-xs px-2.5 py-1.5 border border-cyan-500/25 bg-slate-950 text-cyan-400/70 hover:text-rose-400">✕</button>
                    </div>
                </div>
            `).join('');
        }

        function renderEmails() {
            const el = document.getElementById('emails-list');
            if (!state.emails.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-cyan-400/60 border border-dashed border-cyan-500/30">// COMMS BUFFER EMPTY — CLICK "SYNC GMAIL" OR "+ SIMULATE EMAIL"</div>`;
                return;
            }
            el.innerHTML = state.emails.map(e => `
                <div class="hud-card p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-base text-cyan-100">${esc(e.subject)}</div>
                            <div class="text-xs font-mono-hud text-cyan-400/75">FROM: ${esc(e.from_name || '')} &lt;${esc(e.from_email)}&gt; • <span class="text-amber-300 uppercase">${esc(e.status)}</span></div>
                        </div>
                        <button onclick="analyzeEmail(${e.id})" class="text-xs font-hud tracking-wider px-3.5 py-1.5 hud-btn-primary uppercase">✨ AI ANALYZE & DRAFT</button>
                    </div>
                    <p class="text-xs text-cyan-100/80 bg-slate-950/80 border border-cyan-500/20 p-3 whitespace-pre-wrap">${esc(e.body || e.snippet)}</p>
                    ${e.ai_summary ? `<div class="text-xs p-2.5 bg-cyan-950/50 border-l-2 border-cyan-400 text-cyan-200"><strong class="font-mono-hud text-cyan-300">J.A.R.V.I.S. BRIEF:</strong> ${esc(e.ai_summary)}</div>` : ''}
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
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-cyan-400/60 border border-dashed border-cyan-500/30">// NO YOUTUBE PAYLOADS QUEUED</div>`;
                return;
            }
            el.innerHTML = state.youtube_uploads.map(u => `
                <div class="hud-card p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-base text-cyan-100">${esc(u.title)}</div>
                            <div class="text-xs font-mono-hud text-cyan-400/75">
                                VISIBILITY: ${esc(u.privacy_status)} • SRC: ${esc(u.video_source)} •
                                <span class="uppercase font-semibold ${u.status === 'uploaded' ? 'text-emerald-400' : u.status === 'failed' ? 'text-rose-400' : 'text-amber-300'}">${esc(u.status)}</span>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            ${u.status !== 'uploaded' ? `<button onclick="publishYoutube(${u.id})" class="text-xs font-hud px-3 py-1.5 bg-rose-600/30 border border-rose-400 text-rose-200 hover:bg-rose-600/50">⬆ LAUNCH</button>` : ''}
                            <button onclick="deleteYoutube(${u.id})" class="text-xs px-2 py-1.5 border border-cyan-500/25 bg-slate-950 text-cyan-400/70">✕</button>
                        </div>
                    </div>
                    ${u.description ? `<p class="text-xs text-cyan-200/70 line-clamp-2">${esc(u.description)}</p>` : ''}
                    ${u.tags && u.tags.length ? `<div class="flex flex-wrap gap-1">${u.tags.map(tag => `<span class="text-[10px] font-mono-hud px-2 py-0.5 bg-cyan-950/60 border border-cyan-500/25 text-cyan-300">#${esc(tag)}</span>`).join('')}</div>` : ''}
                    ${u.scheduled_at ? `<div class="text-[11px] font-mono-hud text-amber-300">⏱ LAUNCH AT: ${new Date(u.scheduled_at).toLocaleString()}</div>` : ''}
                    ${u.youtube_video_id ? `<a href="https://youtu.be/${esc(u.youtube_video_id)}" target="_blank" class="inline-block text-xs font-mono-hud text-emerald-400 underline">VIEW LIVE BROADCAST ↗</a>` : ''}
                    ${u.error_message ? `<div class="text-xs font-mono-hud text-rose-400">[ERROR] ${esc(u.error_message)}</div>` : ''}
                </div>
            `).join('');
        }

        function renderNotifications() {
            const el = document.getElementById('notifications-list');
            if (!state.notifications.length) {
                el.innerHTML = `<div class="p-8 text-center text-xs font-mono-hud text-cyan-400/60 border border-dashed border-cyan-500/30">// NO SYSTEM ALERTS RECORDED</div>`;
                return;
            }
            el.innerHTML = state.notifications.map(n => `
                <div class="hud-card p-4 ${n.is_read ? 'opacity-75' : 'border-cyan-400/60'}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-sm text-cyan-200">${esc(n.title)}</div>
                        <span class="text-[10px] font-mono-hud text-cyan-500">${new Date(n.created_at).toLocaleString()}</span>
                    </div>
                    <p class="text-xs text-cyan-100/80 mt-1 whitespace-pre-wrap">${esc(n.message)}</p>
                </div>
            `).join('');
        }

        // Chat Actions
        function quickPrompt(text) {
            document.getElementById('chat-input').value = text;
            document.getElementById('chat-form').requestSubmit();
        }

        document.getElementById('chat-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('chat-input');
            const btn = document.getElementById('chat-send-btn');
            const msg = input.value.trim();
            if (!msg) return;

            input.value = '';
            btn.disabled = true;
            btn.textContent = 'SYNCING...';
            setJarvisMode('busy', 'PROCESSING // NEURAL');
            pushTelemetry('Directive received');

            state.messages.push({ role: 'user', content: msg });
            renderChat();

            const res = await api('/api/chat', { method: 'POST', body: { message: msg } });
            btn.disabled = false;
            btn.textContent = 'EXECUTE';

            if (!res.ok) {
                showToast(res.error || 'Neural Core Error', 'error');
                setJarvisMode('idle', 'STANDBY // ERROR');
                pushTelemetry('Error: ' + (res.error || 'Failed').slice(0, 40));
            } else {
                if (res.tools_used && res.tools_used.length) {
                    res.tools_used.forEach(t => pushTelemetry('Tool executed: ' + t.name));
                } else {
                    pushTelemetry('Response synthesized via ' + (res.model || 'Gemini'));
                }
                setJarvisMode('idle', 'STANDBY // READY');
                speakText(res.reply);
            }
            await loadState();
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
            setJarvisMode('busy', 'EXECUTING // TASK');
            const res = await api(`/api/tasks/${id}/run`, { method: 'POST' });
            setJarvisMode('idle', 'STANDBY // READY');
            showToast(res.ok ? 'Protocol executed!' : 'Execution error (check log)', res.ok ? 'success' : 'error');
            loadState();
        }
        async function runDueTasks() {
            setJarvisMode('busy', 'RUNNING // SCHEDULER');
            const res = await api('/api/tasks/run-due', { method: 'POST' });
            setJarvisMode('idle', 'STANDBY // READY');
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
            setJarvisMode('busy', 'SYNCING // GMAIL');
            showToast('Scanning Gmail uplink...', 'info');
            const res = await api('/api/emails/sync', { method: 'POST' });
            setJarvisMode('idle', 'STANDBY // READY');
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
            setJarvisMode('busy', 'ANALYZING // COMMS');
            showToast('J.A.R.V.I.S. analyzing email...', 'info');
            const res = await api(`/api/emails/${id}/analyze`, { method: 'POST' });
            setJarvisMode('idle', 'STANDBY // READY');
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
            setJarvisMode('busy', 'SYNTHESIZING // SEO');
            const res = await api('/api/youtube/generate-seo', { method: 'POST', body: { topic } });
            btn.disabled = false; btn.textContent = 'SYNTH';
            setJarvisMode('idle', 'STANDBY // READY');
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
            setJarvisMode('busy', 'UPLOADING // YOUTUBE');
            showToast('Transmitting video to YouTube...', 'info');
            const res = await api(`/api/youtube/${id}/publish`, { method: 'POST' });
            setJarvisMode('idle', 'STANDBY // READY');
            showToast(res.ok ? 'Broadcast uploaded to YouTube!' : (res.result?.error || res.error || 'Upload failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function deleteYoutube(id) {
            await api(`/api/youtube/${id}`, { method: 'DELETE' });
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
            const res = await api('/api/settings', { method: 'POST', body: Object.fromEntries(fd.entries()) });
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
    </script>
</body>
</html>
