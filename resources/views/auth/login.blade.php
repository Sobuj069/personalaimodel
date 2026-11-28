<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Q.U.B.I.T. // AUTHENTICATION PROTOCOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --gold-bright: #ffe28a;
            --gold-main: #d4af37;
            --gold-deep: #9c741a;
            --obsidian: #060503;
        }
        body {
            font-family: 'Rajdhani', sans-serif;
            background-color: var(--obsidian);
            background-image:
                radial-gradient(circle at 50% 30%, rgba(212, 175, 55, 0.16), transparent 55%),
                radial-gradient(circle at 80% 85%, rgba(168, 126, 27, 0.10), transparent 45%),
                linear-gradient(rgba(212, 175, 55, 0.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(212, 175, 55, 0.045) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 42px 42px, 42px 42px;
            color: #f8eed0;
        }
        .font-hud { font-family: 'Orbitron', sans-serif; }
        .font-mono-hud { font-family: 'JetBrains Mono', monospace; }

        .hud-panel {
            background: linear-gradient(160deg, rgba(18, 13, 5, 0.68), rgba(8, 6, 3, 0.78));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(245, 208, 97, 0.42);
            box-shadow: 0 0 55px rgba(212, 175, 55, 0.20), inset 0 0 30px rgba(212, 175, 55, 0.08);
            clip-path: polygon(18px 0, 100% 0, 100% calc(100% - 18px), calc(100% - 18px) 100%, 0 100%, 0 18px);
        }
        .gold-btn {
            background: linear-gradient(135deg, #fbe49b 0%, #d4af37 52%, #a87e1b 100%);
            color: #0b0803;
            box-shadow: 0 0 26px rgba(212, 175, 55, 0.42);
            transition: all 0.2s ease;
        }
        .gold-btn:hover {
            filter: brightness(1.1);
            box-shadow: 0 0 36px rgba(245, 208, 97, 0.6);
        }
        .scanline {
            position: fixed; inset: 0; pointer-events: none; z-index: 40;
            background: repeating-linear-gradient(0deg, rgba(212, 175, 55, 0.016) 0px, rgba(212, 175, 55, 0.016) 1px, transparent 1px, transparent 3px);
        }
        @keyframes spinCW { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes spinCCW { from { transform: rotate(360deg); } to { transform: rotate(0deg); } }
        @keyframes pulseCore {
            0%, 100% { box-shadow: 0 0 18px #f5d061, 0 0 40px rgba(212, 175, 55, 0.55); transform: scale(1); }
            50% { box-shadow: 0 0 30px #ffe699, 0 0 65px rgba(212, 175, 55, 0.85); transform: scale(1.06); }
        }
        .ring-cw { animation: spinCW 15s linear infinite; }
        .ring-ccw { animation: spinCCW 9s linear infinite; }
        .qubit-core { animation: pulseCore 2.6s ease-in-out infinite; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    @include('partials.qubit-hud-bg')
    <div class="scanline"></div>

    <div class="fixed top-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-amber-300/75 tracking-widest pointer-events-none z-20">
        <span>QUBIT.OS // MARK-85 QUANTUM HUD</span>
        <span>VAULT: AES-256-GCM // ONLINE</span>
    </div>
    <div class="fixed bottom-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-amber-300/65 tracking-widest pointer-events-none z-20">
        <span>NEURAL ENGINE: Q.U.B.I.T. QUANTUM CORE</span>
        <span id="hud-clock">00:00:00</span>
    </div>

    <div class="w-full max-w-md relative z-10">
        <!-- Rich Gold Corner Brackets -->
        <div class="pointer-events-none absolute -top-2 -left-2 w-6 h-6 border-t-2 border-l-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -top-2 -right-2 w-6 h-6 border-t-2 border-r-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -bottom-2 -left-2 w-6 h-6 border-b-2 border-l-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -bottom-2 -right-2 w-6 h-6 border-b-2 border-r-2 border-[#f5d061]"></div>

        <div class="hud-panel p-8 relative">
            <!-- Animated Quantum Qubit Gold Core -->
            <div class="flex flex-col items-center mb-6">
                <div class="relative w-24 h-24 flex items-center justify-center mb-3">
                    <div class="ring-cw absolute inset-0 rounded-full border-2 border-dashed border-[#d4af37]/70"></div>
                    <div class="ring-ccw absolute inset-2 rounded-full border-2 border-t-[#ffe28a] border-r-transparent border-b-[#b8860b] border-l-transparent"></div>
                    <div class="absolute inset-4 rounded-full border border-[#d4af37]/40"></div>
                    <div class="qubit-core w-10 h-10 rounded-full bg-gradient-to-br from-[#fff5cc] via-[#f5d061] to-[#9c741a] flex items-center justify-center">
                        <div class="w-4 h-4 rounded-full bg-white/95"></div>
                    </div>
                </div>
                <h1 class="font-hud text-2xl font-bold tracking-[0.3em] text-transparent bg-clip-text bg-gradient-to-r from-[#fff0b3] via-[#f5d061] to-[#c99724] drop-shadow-[0_0_12px_rgba(212,175,55,0.5)]">
                    Q.U.B.I.T.
                </h1>
                <p class="font-mono-hud text-[11px] text-amber-200/70 tracking-[0.22em] uppercase mt-1">
                    Autonomous Personal AI Command
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 border border-rose-500/50 bg-rose-950/50 text-rose-300 text-xs font-mono-hud tracking-wide">
                    [ACCESS DENIED] {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-5 p-3 border border-[#d4af37]/30 bg-[#d4af37]/10 text-xs font-mono-hud text-amber-100/90 space-y-1">
                <div class="text-[#f5d061] font-semibold tracking-wider text-[11px]">// OPERATOR ACCESS KEY</div>
                <div>ID: <span class="text-[#ffe28a]">{{ $defaultEmail ?? 'owner@myai.local' }}</span></div>
                <div>KEY: <span class="text-[#ffe28a]">assistant123</span></div>
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-mono-hud uppercase tracking-widest text-amber-200/80 mb-1.5">Operator Identity</label>
                    <input type="email" name="email" value="{{ old('email', $defaultEmail ?? 'owner@myai.local') }}" required autofocus
                        class="w-full px-3.5 py-2.5 bg-[#0a0804]/95 border border-[#d4af37]/40 text-sm font-mono-hud text-amber-50 focus:outline-none focus:border-[#ffe28a] focus:shadow-[0_0_16px_rgba(212,175,55,0.3)] transition">
                </div>

                <div>
                    <label class="block text-[11px] font-mono-hud uppercase tracking-widest text-amber-200/80 mb-1.5">Security Passcode</label>
                    <input type="password" name="password" placeholder="••••••••••••" value="{{ $defaultCreated ? 'assistant123' : '' }}" required
                        class="w-full px-3.5 py-2.5 bg-[#0a0804]/95 border border-[#d4af37]/40 text-sm font-mono-hud text-amber-50 focus:outline-none focus:border-[#ffe28a] focus:shadow-[0_0_16px_rgba(212,175,55,0.3)] transition">
                </div>

                <label class="flex items-center gap-2 text-xs font-mono-hud text-amber-300/75 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" checked class="accent-[#d4af37]">
                    MAINTAIN QUANTUM SESSION LINK
                </label>

                <button type="submit"
                    class="w-full py-3 px-4 font-hud text-xs tracking-[0.25em] uppercase font-bold gold-btn">
                    INITIALIZE Q.U.B.I.T.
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
