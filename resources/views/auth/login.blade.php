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
    <title>Q.U.B.I.T. // BIOMETRIC ACCESS VAULT</title>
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
            background: linear-gradient(160deg, rgba(18, 13, 5, 0.72), rgba(8, 6, 3, 0.84));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(245, 208, 97, 0.42);
            box-shadow: 0 0 55px rgba(212, 175, 55, 0.22), inset 0 0 30px rgba(212, 175, 55, 0.08);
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
            box-shadow: 0 0 36px rgba(245, 208, 97, 0.65);
        }
        .gold-outline-btn {
            background: rgba(212, 175, 55, 0.10);
            border: 1px solid rgba(245, 208, 97, 0.55);
            color: #ffe594;
            transition: all 0.2s ease;
        }
        .gold-outline-btn:hover {
            background: rgba(245, 208, 97, 0.22);
            color: #ffffff;
            box-shadow: 0 0 24px rgba(212, 175, 55, 0.35);
        }
        .scanline {
            position: fixed; inset: 0; pointer-events: none; z-index: 40;
            background: repeating-linear-gradient(0deg, rgba(212, 175, 55, 0.016) 0px, rgba(212, 175, 55, 0.016) 1px, transparent 1px, transparent 3px);
        }
        @keyframes scanBeam {
            0% { top: 6%; opacity: 0.2; }
            50% { top: 88%; opacity: 0.95; }
            100% { top: 6%; opacity: 0.2; }
        }
        .face-scan-beam {
            position: absolute; left: 8%; right: 8%; height: 2px;
            background: linear-gradient(90deg, transparent, #ffe594, #f5d061, transparent);
            box-shadow: 0 0 12px #f5d061;
            animation: scanBeam 2.2s ease-in-out infinite;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    @include('partials.qubit-hud-bg')
    <div class="scanline"></div>

    <div class="fixed top-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-amber-300/75 tracking-widest pointer-events-none z-20">
        <span>QUBIT.OS // BIOMETRIC VAULT</span>
        <span>{{ ($biometricOnly ?? false) ? 'LOCK: BIOMETRIC ONLY' : 'VAULT: AES-256-GCM // ONLINE' }}</span>
    </div>
    <div class="fixed bottom-4 left-5 right-5 flex justify-between text-[11px] font-mono-hud text-amber-300/65 tracking-widest pointer-events-none z-20">
        <span>NEURAL ENGINE: Q.U.B.I.T. QUANTUM CORE</span>
        <span id="hud-clock">00:00:00</span>
    </div>

    <div class="w-full max-w-md relative z-10">
        <div class="pointer-events-none absolute -top-2 -left-2 w-6 h-6 border-t-2 border-l-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -top-2 -right-2 w-6 h-6 border-t-2 border-r-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -bottom-2 -left-2 w-6 h-6 border-b-2 border-l-2 border-[#f5d061]"></div>
        <div class="pointer-events-none absolute -bottom-2 -right-2 w-6 h-6 border-b-2 border-r-2 border-[#f5d061]"></div>

        <div class="hud-panel p-7 sm:p-8 relative">
            <div class="flex flex-col items-center mb-5">
                @include('partials.qubit-robot', ['size' => 'md'])
                <h1 class="font-hud text-2xl font-bold tracking-[0.3em] text-transparent bg-clip-text bg-gradient-to-r from-[#fff0b3] via-[#f5d061] to-[#c99724] drop-shadow-[0_0_12px_rgba(212,175,55,0.5)] mt-2">
                    Q.U.B.I.T.
                </h1>
                <p class="font-mono-hud text-[11px] text-amber-200/70 tracking-[0.2em] uppercase mt-1">
                    {{ ($biometricOnly ?? false) ? 'Biometric Verification Required' : 'Personal AI Command Vault' }}
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 border border-rose-500/50 bg-rose-950/50 text-rose-300 text-xs font-mono-hud tracking-wide">
                    [ACCESS DENIED] {{ $errors->first() }}
                </div>
            @endif

            <div id="bio-status" class="hidden mb-4 p-3 border text-xs font-mono-hud tracking-wide"></div>

            <!-- BIOMETRIC UNLOCK CONTROLS (Shown whenever Fingerprint/Passkey or Camera Face ID is enrolled) -->
            @if (($hasPasskey ?? false) || ($hasOwnerFace ?? false))
                <div class="space-y-3 mb-4">
                    @if ($hasPasskey ?? false)
                        <button type="button" id="btn-passkey-unlock" onclick="unlockWithPasskey()"
                            class="w-full py-3.5 px-4 font-hud text-xs tracking-[0.2em] uppercase font-bold gold-btn flex items-center justify-center gap-2.5">
                            <span class="text-lg">👆</span>
                            <span>Unlock with Fingerprint / Face ID</span>
                        </button>
                    @endif

                    @if ($hasOwnerFace ?? false)
                        <button type="button" id="btn-face-unlock" onclick="startCameraFaceUnlock()"
                            class="w-full py-3 px-4 font-hud text-xs tracking-[0.2em] uppercase font-bold {{ ($hasPasskey ?? false) ? 'gold-outline-btn' : 'gold-btn' }} flex items-center justify-center gap-2.5">
                            <span class="text-lg">📸</span>
                            <span>Unlock with Camera Face ID</span>
                        </button>

                        <!-- Live Camera Face ID Scanner Viewport -->
                        <div id="face-login-stage" class="hidden space-y-2.5 pt-1">
                            <div class="relative w-full aspect-video bg-black border border-[#f5d061]/60 overflow-hidden rounded-lg">
                                <video id="face-login-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                                <div class="face-scan-beam"></div>
                                <div class="pointer-events-none absolute inset-4 border border-dashed border-[#f5d061]/55 rounded-full"></div>
                                <div id="face-login-overlay-text" class="absolute bottom-2 inset-x-2 text-center text-[11px] font-mono-hud bg-black/75 text-[#ffe594] py-1 px-2">
                                    Look straight into the camera...
                                </div>
                            </div>
                            <button type="button" onclick="stopCameraFaceUnlock()" class="w-full py-2 text-xs font-mono-hud border border-rose-500/40 bg-rose-950/35 text-rose-300">
                                ✕ CANCEL CAMERA SCAN
                            </button>
                        </div>
                    @endif
                </div>
            @endif

            @if ($biometricOnly ?? false)
                <!-- BIOMETRIC-ONLY LOCK ACTIVE: PASSWORD COMPLETELY HIDDEN & DISABLED -->
                <div class="p-3 border border-emerald-400/35 bg-emerald-950/30 text-[11px] font-mono-hud text-emerald-200/90 text-center space-y-1">
                    <div>🔒 PASSWORD LOGIN DISABLED</div>
                    <div class="text-amber-200/65 text-[10px]">Only Sobuj's enrolled Fingerprint or Face ID can unlock Q.U.B.I.T.</div>
                </div>
            @else
                <!-- ONE-TIME INITIAL SETUP LOGIN (Automatically disappears once Fingerprint or Face ID is enrolled in Settings) -->
                <div class="mb-4 p-3 border border-[#d4af37]/30 bg-[#d4af37]/10 text-[11px] font-mono-hud text-amber-100/85">
                    <div class="text-[#f5d061] font-semibold mb-0.5">👆 SETUP BIOMETRIC-ONLY LOCK</div>
                    <div>Sign in once → open <strong>System Settings → Biometric Lock</strong> to enroll your Fingerprint or Face ID. Password login locks automatically after enrollment!</div>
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
                        <input type="password" name="password" placeholder="••••••••••••" required
                            class="w-full px-3.5 py-2.5 bg-[#0a0804]/95 border border-[#d4af37]/40 text-sm font-mono-hud text-amber-50 focus:outline-none focus:border-[#ffe28a] focus:shadow-[0_0_16px_rgba(212,175,55,0.3)] transition">
                    </div>

                    <label class="flex items-center gap-2 text-xs font-mono-hud text-amber-300/75 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" checked class="accent-[#d4af37]">
                        MAINTAIN QUANTUM SESSION LINK
                    </label>

                    <button type="submit" class="w-full py-3 px-4 font-hud text-xs tracking-[0.25em] uppercase font-bold gold-btn">
                        INITIALIZE Q.U.B.I.T.
                    </button>
                </form>
            @endif
        </div>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;

        function tick() {
            document.getElementById('hud-clock').textContent = new Date().toLocaleTimeString('en-GB', { hour12: false }) + ' BDT';
        }
        tick(); setInterval(tick, 1000);

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        function setBioStatus(msg, type = 'info') {
            const el = document.getElementById('bio-status');
            if (!el) return;
            el.classList.remove('hidden', 'border-rose-500/50', 'bg-rose-950/50', 'text-rose-300', 'border-emerald-400/50', 'bg-emerald-950/50', 'text-emerald-200', 'border-[#d4af37]/40', 'bg-[#d4af37]/10', 'text-amber-100');
            if (type === 'error') el.classList.add('border-rose-500/50', 'bg-rose-950/50', 'text-rose-300');
            else if (type === 'success') el.classList.add('border-emerald-400/50', 'bg-emerald-950/50', 'text-emerald-200');
            else el.classList.add('border-[#d4af37]/40', 'bg-[#d4af37]/10', 'text-amber-100');
            el.textContent = msg;
        }

        function b64UrlToBytes(str) {
            const pad = '='.repeat((4 - (str.length % 4)) % 4);
            const raw = atob((str + pad).replace(/-/g, '+').replace(/_/g, '/'));
            const bytes = new Uint8Array(raw.length);
            for (let i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);
            return bytes;
        }

        function bytesToB64Url(buf) {
            const bytes = new Uint8Array(buf);
            let bin = '';
            for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        // 1. Hardware Fingerprint / Phone Face ID / Windows Hello Unlock (WebAuthn)
        async function unlockWithPasskey() {
            if (!window.PublicKeyCredential || !navigator.credentials) {
                setBioStatus('[UNSUPPORTED] This browser does not support WebAuthn Fingerprint/Face ID. Use Camera Face ID instead.', 'error');
                return;
            }
            const btn = document.getElementById('btn-passkey-unlock');
            if (btn) btn.disabled = true;
            setBioStatus('👆 Waiting for your Fingerprint / Device Face ID...', 'info');

            try {
                const optRes = await fetch('/auth/biometric/passkey/options', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                const optData = await optRes.json();
                if (!optRes.ok || !optData.ok) {
                    throw new Error(optData.error || 'Could not start biometric unlock.');
                }

                const pk = optData.publicKey;
                pk.challenge = b64UrlToBytes(pk.challenge);
                pk.allowCredentials = (pk.allowCredentials || []).map(c => ({
                    ...c,
                    id: b64UrlToBytes(c.id),
                }));

                const assertion = await navigator.credentials.get({ publicKey: pk });
                if (!assertion) throw new Error('Biometric prompt cancelled.');

                setBioStatus('🔐 Verifying cryptographic biometric signature...', 'info');
                const verRes = await fetch('/auth/biometric/passkey/verify', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        credential_id: bytesToB64Url(assertion.rawId),
                        client_data_json: bytesToB64Url(assertion.response.clientDataJSON),
                        authenticator_data: bytesToB64Url(assertion.response.authenticatorData),
                        signature: bytesToB64Url(assertion.response.signature),
                    }),
                });
                const verData = await verRes.json();
                if (!verRes.ok || !verData.ok) {
                    throw new Error(verData.error || 'Biometric verification failed.');
                }

                setBioStatus('✓ IDENTITY CONFIRMED — UNLOCKING Q.U.B.I.T....', 'success');
                window.location.href = verData.redirect || '/';
            } catch (err) {
                setBioStatus('[BIOMETRIC FAILED] ' + (err.message || 'Verification cancelled.'), 'error');
                if (btn) btn.disabled = false;
            }
        }

        // 2. Live Camera Face ID Unlock (face-api.js -> server Euclidean verification)
        let faceLoginStream = null;
        let faceLoginTimer = null;
        let faceLoginModelsLoaded = false;

        async function loadFaceLoginModels() {
            if (faceLoginModelsLoaded && window.faceapi) return true;
            setBioStatus('⏳ Loading Face ID neural scanner (~5MB, cached)...', 'info');
            if (!window.faceapi) {
                await new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js';
                    s.onload = resolve;
                    s.onerror = () => reject(new Error('Could not load Face ID library.'));
                    document.head.appendChild(s);
                });
            }
            const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model';
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
                faceapi.nets.faceLandmark68TinyNet.loadFromUri(modelUrl),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
            ]);
            faceLoginModelsLoaded = true;
            return true;
        }

        function stopCameraFaceUnlock() {
            if (faceLoginTimer) { clearInterval(faceLoginTimer); faceLoginTimer = null; }
            if (faceLoginStream) { faceLoginStream.getTracks().forEach(t => t.stop()); faceLoginStream = null; }
            const v = document.getElementById('face-login-video');
            if (v) v.srcObject = null;
            document.getElementById('face-login-stage')?.classList.add('hidden');
        }

        async function startCameraFaceUnlock() {
            try {
                await loadFaceLoginModels();
                const stage = document.getElementById('face-login-stage');
                const video = document.getElementById('face-login-video');
                const overlay = document.getElementById('face-login-overlay-text');
                stage?.classList.remove('hidden');

                faceLoginStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false,
                });
                video.srcObject = faceLoginStream;
                await video.play();
                setBioStatus('📸 Look straight at the camera for Face ID unlock...', 'info');

                let checking = false;
                let attempts = 0;
                faceLoginTimer = setInterval(async () => {
                    if (checking || !faceLoginStream || video.readyState < 2) return;
                    checking = true;
                    try {
                        const det = await faceapi
                            .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
                            .withFaceLandmarks(true)
                            .withFaceDescriptor();

                        if (det) {
                            attempts++;
                            if (overlay) overlay.textContent = 'Face detected — verifying identity...';
                            const res = await fetch('/auth/biometric/face/verify', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({ descriptor: Array.from(det.descriptor) }),
                            });
                            const data = await res.json();
                            if (res.ok && data.ok) {
                                stopCameraFaceUnlock();
                                setBioStatus(`✓ FACE ID MATCHED (${data.confidence}%) — WELCOME ${data.matched_name || 'SOBUJ'}!`, 'success');
                                window.location.href = data.redirect || '/';
                                return;
                            }
                            if (overlay) overlay.textContent = data.error || 'Face not matched — adjust lighting...';
                            if (attempts >= 8) {
                                stopCameraFaceUnlock();
                                setBioStatus('[ACCESS DENIED] ' + (data.error || 'Face ID did not match.'), 'error');
                            }
                        } else if (overlay) {
                            overlay.textContent = 'Position your face inside the golden circle...';
                        }
                    } catch (e) {
                        if (overlay) overlay.textContent = e.message || 'Scan error';
                    }
                    checking = false;
                }, 900);
            } catch (err) {
                stopCameraFaceUnlock();
                setBioStatus('[CAMERA ERROR] ' + (err.message || 'Camera permission denied.'), 'error');
            }
        }
    </script>
</body>
</html>
