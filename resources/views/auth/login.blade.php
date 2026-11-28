<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>J.A.R.V.I.S. // AUTHENTICATION PROTOCOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --hud-cyan: #00f0ff;
            --hud-blue: #0077ff;
            --hud-amber: #ffb800;
            --hud-bg: #020814;
        }
        body {
            font-family: 'Rajdhani', sans-serif;
            background-color: var(--hud-bg);
            background-image:
                radial-gradient(circle at 50% 35%, rgba(0, 240, 255, 0.14), transparent 55%),
                linear-gradient(rgba(0, 240, 255, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 240, 255, 0.04) 1px, transparent 1px);
            background-size: 100% 100%, 40px 40px, 40px 40px;
            color: #d8f8ff;
        }
        .font-hud { font-family: 'Orbitron', sans-serif; }
        .font-mono-hud { font-family: 'JetBrains Mono', monospace; }

        .hud-panel {
            background: linear-gradient(160deg, rgba(4, 18, 38, 0.92), rgba(2, 10, 24, 0.95));
            border: 1px solid rgba(0, 240, 255, 0.28);
            box-shadow: 0 0 40px rgba(0, 240, 255, 0.12), inset 0 0 25px rgba(0, 240, 255, 0.05);
            clip-path: polygon(18px 0, 100% 0, 100% calc(100% - 18px), calc(100% - 18px) 100%, 0 100%, 0 18px);
        }
        .scanline {
            position: fixed; inset: 0; pointer-events: none; z-index: 40;
            background: repeating-linear-gradient(0deg, rgba(0, 240, 255, 0.018) 0px, rgba(0, 240, 255, 0.018) 1px, transparent 1px, transparent 3px);
        }
        @keyframes spinCW { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes spinCCW { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes pulseCore {
            0%, 100% { box-shadow: 0 0 16px #00f0ff, 0 0 36px rgba(0, 240, 255, 0.5); transform: scale(1); }
            50% { box-shadow: 0 0 28px #00f0ff, 0 0 60px rgba(0, 240, 255, 0.85); transform: scale(1.06); }
        }
        .ring-cw { animation: spinCW 14s linear infinite; }
        .ring-ccw { animation: spinCCW 9s linear infinite; }
        .arc-core { animation: pulseCore 2.6s ease-in-out infinite; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    <div class="scanline"></div>

    <!-- Top & Bottom Decorative Telemetry -->
    <div class="fixed top-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-cyan-400/60 tracking-widest pointer-events-none">
        <span>SYS.PROTOCOL // STARK-HUD v4.2</span>
        <span>ENCRYPTION: AES-256-GCM // ONLINE</span>
    </div>
    <div class="fixed bottom-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-cyan-400/50 tracking-widest pointer-events-none">
        <span>NEURAL CORE: GEMINI INTERACTIONS</span>
        <span id="hud-clock">00:00:00</span>
    </div>

    <div class="w-full max-w-md relative">
        <!-- Corner Brackets -->
        <div class="pointer-events-none absolute -top-2 -left-2 w-6 h-6 border-t-2 border-l-2 border-cyan-400"></div>
        <div class="pointer-events-none absolute -top-2 -right-2 w-6 h-6 border-t-2 border-r-2 border-cyan-400"></div>
        <div class="pointer-events-none absolute -bottom-2 -left-2 w-6 h-6 border-b-2 border-l-2 border-cyan-400"></div>
        <div class="pointer-events-none absolute -bottom-2 -right-2 w-6 h-6 border-b-2 border-r-2 border-cyan-400"></div>

        <div class="hud-panel p-8 relative">
            <!-- Animated JARVIS Arc Core -->
            <div class="flex flex-col items-center mb-6">
                <div class="relative w-24 h-24 flex items-center justify-center mb-3">
                    <div class="ring-cw absolute inset-0 rounded-full border-2 border-dashed border-cyan-400/60"></div>
                    <div class="ring-ccw absolute inset-2 rounded-full border-2 border-t-cyan-300 border-r-transparent border-b-cyan-500/80 border-l-transparent"></div>
                    <div class="absolute inset-4 rounded-full border border-cyan-400/40"></div>
                    <div class="arc-core w-10 h-10 rounded-full bg-gradient-to-br from-cyan-200 via-cyan-400 to-blue-600 flex items-center justify-center">
                        <div class="w-4 h-4 rounded-full bg-white/90"></div>
                    </div>
                </div>
                <h1 class="font-hud text-2xl font-bold tracking-[0.25em] text-cyan-300 drop-shadow-[0_0_12px_rgba(0,240,255,0.6)]">
                    J.A.R.V.I.S.
                </h1>
                <p class="font-mono-hud text-[11px] text-cyan-400/75 tracking-[0.2em] uppercase mt-1">
                    Personal Autonomous AI Command
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 border border-rose-500/50 bg-rose-950/50 text-rose-300 text-xs font-mono-hud tracking-wide">
                    [ACCESS DENIED] {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-5 p-3 border border-cyan-500/25 bg-cyan-950/30 text-xs font-mono-hud text-cyan-200/90 space-y-1">
                <div class="text-amber-300 font-semibold tracking-wider text-[11px]">// DEFAULT OPERATOR CREDENTIALS</div>
                <div>ID: <span class="text-cyan-300">{{ $defaultEmail ?? 'owner@myai.local' }}</span></div>
                <div>KEY: <span class="text-cyan-300">assistant123</span></div>
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-mono-hud uppercase tracking-widest text-cyan-300/80 mb-1.5">Operator Identity</label>
                    <input type="email" name="email" value="{{ old('email', $defaultEmail ?? 'owner@myai.local') }}" required autofocus
                        class="w-full px-3.5 py-2.5 bg-slate-950/90 border border-cyan-500/35 text-sm font-mono-hud text-cyan-100 focus:outline-none focus:border-cyan-300 focus:shadow-[0_0_15px_rgba(0,240,255,0.25)] transition">
                </div>

                <div>
                    <label class="block text-[11px] font-mono-hud uppercase tracking-widest text-cyan-300/80 mb-1.5">Security Passcode</label>
                    <input type="password" name="password" placeholder="••••••••••••" value="{{ $defaultCreated ? 'assistant123' : '' }}" required
                        class="w-full px-3.5 py-2.5 bg-slate-950/90 border border-cyan-500/35 text-sm font-mono-hud text-cyan-100 focus:outline-none focus:border-cyan-300 focus:shadow-[0_0_15px_rgba(0,240,255,0.25)] transition">
                </div>

                <label class="flex items-center gap-2 text-xs font-mono-hud text-cyan-400/75 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" checked class="accent-cyan-400">
                    MAINTAIN NEURAL SESSION LINK
                </label>

                <button type="submit"
                    class="w-full py-3 px-4 font-hud text-xs tracking-[0.22em] uppercase font-bold text-slate-950 bg-gradient-to-r from-cyan-400 via-sky-300 to-cyan-400 hover:brightness-110 shadow-[0_0_25px_rgba(0,240,255,0.45)] transition">
                    INITIALIZE J.A.R.V.I.S.
                </button>
            </form>
        </div>
    </div>

    <script>
        function tick() {
            document.getElementById('hud-clock').textContent = new Date().toLocaleTimeString('en-GB', { hour12: false }) + ' BDT';
        }
        tick(); setInterval(tick, 1000);
    </script>
</body>
</html>
