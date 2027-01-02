<!-- TAB: Q.U.B.I.T. VISION STUDIO (CLEAN APPLE CAMERA LIGHT UI) -->
<section id="tab-vision" class="tab-panel native-app app-settings flex-1 flex-col min-h-0 overflow-hidden">
    <div class="px-6 py-3 bg-white border-b border-[#e5e5ea] flex flex-wrap items-center justify-between gap-2 shrink-0">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-[#1d1d1f] text-white inline-flex items-center justify-center text-sm shadow-sm">👁️</span>
            <div>
                <h2 class="text-base font-bold text-[#1d1d1f] leading-tight">Q.U.B.I.T. Vision &amp; Face ID</h2>
                <p class="text-[11px] text-[#6e6e73]">Scan products, landmarks &amp; visiting cards with live Google/Wikipedia info + offline Personal Face ID.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="vision-cam-btn" onclick="toggleJarvisCamera()" class="text-xs px-3.5 py-1.5 settings-btn-primary">📷 Start Camera</button>
            <button type="button" id="vision-flip-btn" onclick="flipJarvisCamera()" class="hidden text-xs px-3 py-1.5 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] font-medium" title="Switch Front/Back Camera">🔄 Flip Cam</button>
            <button type="button" id="vision-faceid-btn" onclick="toggleJarvisFaceId()" class="text-xs px-3 py-1.5 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] font-medium">👤 Face ID: OFF</button>
        </div>
    </div>

    <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5 bg-[#f5f5f7]">
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <!-- LEFT: LIVE CAMERA VIEWPORT + VISUAL SCANNER -->
            <div class="settings-card p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold text-[#1d1d1f] uppercase tracking-wider">Optical Camera Viewfinder</div>
                    <span id="vision-sensor-status" class="text-[11px] font-mono text-[#6e6e73]">STANDBY</span>
                </div>

                <!-- Camera / Preview Viewport -->
                <div class="relative w-full aspect-video bg-[#111214] rounded-xl border border-[#d2d2d7] overflow-hidden flex items-center justify-center">
                    <video id="jarvis-cam-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>
                    <img id="jarvis-preview-img" alt="Scan Preview" class="w-full h-full object-contain hidden">
                    <canvas id="jarvis-cam-overlay" class="pointer-events-none absolute inset-0 w-full h-full z-10"></canvas>

                    <div id="jarvis-cam-placeholder" class="text-center px-6 py-8">
                        <div class="text-3xl mb-2">📷</div>
                        <div class="text-xs font-semibold text-white">Camera Ready</div>
                        <div class="text-xs text-gray-400 mt-1">Click <strong>Start Camera</strong> or upload any photo below to scan.</div>
                    </div>
                </div>

                <!-- Scan Mode Selector -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="setVisionScanMode('auto')" data-vmode="auto" class="vmode-btn active text-xs font-medium px-3 py-1 rounded-full border border-[#0071e3] bg-[#e8f0fe] text-[#0071e3]">✨ Auto</button>
                    <button type="button" onclick="setVisionScanMode('object')" data-vmode="object" class="vmode-btn text-xs font-medium px-3 py-1 rounded-full border border-[#dadce0] bg-white text-[#5f6368] hover:bg-[#f2f4f7]">📦 Product</button>
                    <button type="button" onclick="setVisionScanMode('landmark')" data-vmode="landmark" class="vmode-btn text-xs font-medium px-3 py-1 rounded-full border border-[#dadce0] bg-white text-[#5f6368] hover:bg-[#f2f4f7]">🏛️ Landmark</button>
                    <button type="button" onclick="setVisionScanMode('card')" data-vmode="card" class="vmode-btn text-xs font-medium px-3 py-1 rounded-full border border-[#dadce0] bg-white text-[#5f6368] hover:bg-[#f2f4f7]">🪪 Visiting Card</button>
                </div>

                <!-- Optional Prompt + Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-2">
                    <input id="vision-prompt-input" type="text" placeholder="Optional question (e.g., এটার দাম কত? / এটা কী জিনিস?)" class="flex-1 px-3 py-2 native-input text-xs">
                    <button type="button" id="vision-scan-cam-btn" onclick="scanLiveCameraFrame()" class="px-4 py-2 settings-btn-primary text-xs shrink-0">🔍 Scan Frame</button>
                    <label class="px-4 py-2 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] text-xs font-semibold cursor-pointer text-center shrink-0">
                        📤 Upload
                        <input id="vision-file-input" type="file" accept="image/*" class="hidden" onchange="scanUploadedPhoto(this)">
                    </label>
                </div>

                <!-- Live Recognized Face Banner -->
                <div id="vision-face-banner" class="hidden px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50 text-xs flex items-center justify-between gap-2">
                    <div>
                        <div id="vision-face-match-title" class="font-bold text-emerald-800"></div>
                        <div id="vision-face-match-notes" class="text-[11px] text-emerald-700 mt-0.5"></div>
                    </div>
                    <span id="vision-face-match-score" class="font-mono text-[11px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold"></span>
                </div>
            </div>

            <!-- RIGHT: VISUAL INTELLIGENCE REPORT -->
            <div class="settings-card p-4 flex flex-col space-y-3">
                <div class="flex items-center justify-between border-b border-[#f0f0f5] pb-2">
                    <div class="text-xs font-bold text-[#1d1d1f] uppercase tracking-wider">Q.U.B.I.T. Vision Readout</div>
                    <span id="vision-result-engine" class="text-[11px] font-mono text-[#6e6e73]">READY</span>
                </div>

                <div id="vision-result-box" class="flex-1 text-sm text-[#1d1d1f] space-y-3">
                    <div class="text-xs text-[#6e6e73] py-12 text-center rounded-xl border border-dashed border-[#d2d2d7] bg-[#fafafa]">
                        Point your camera or upload any photo of a product, gadget, landmark, code screenshot, or visiting card — Q.U.B.I.T. will identify it &amp; pull live Google/Wikipedia info!
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM: PERSONAL CONSENTED FACE ID VAULT -->
        <div class="settings-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-sm font-bold text-[#1d1d1f]">👤 Personal Face ID Contacts (Offline in Browser)</div>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Enroll yourself &amp; consented family/friends/team. When Live Face ID is ON, Q.U.B.I.T. recognizes them instantly — 100% private.</p>
                </div>
                <span id="vision-faceapi-status" class="text-xs font-mono text-[#6e6e73]">Models: Standby</span>
            </div>

            <!-- Enroll Form -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2.5">
                <input id="enroll-face-name" type="text" placeholder="Name (e.g. Sobuj)" class="px-3 py-2 native-input text-xs">
                <input id="enroll-face-relation" type="text" placeholder="Role / Relation (e.g. Owner, Friend)" class="px-3 py-2 native-input text-xs">
                <input id="enroll-face-notes" type="text" placeholder="Notes Q.U.B.I.T. will show when recognized..." class="md:col-span-2 px-3 py-2 native-input text-xs">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="enrollFaceFromCamera()" class="px-4 py-2 settings-btn-primary text-xs">📸 Enroll from Live Camera</button>
                <label class="px-4 py-2 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] text-xs font-semibold cursor-pointer">
                    📁 Enroll from Photo
                    <input id="enroll-face-file" type="file" accept="image/*" class="hidden" onchange="enrollFaceFromFile(this)">
                </label>
            </div>

            <!-- Enrolled Faces Grid -->
            <div id="known-faces-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-1"></div>
        </div>
    </div>
</section>

<script>
    let jarvisStream = null;
    let jarvisFacingMode = 'user';
    let jarvisScanMode = 'auto';
    let jarvisFaceIdEnabled = false;
    let jarvisFaceIdTimer = null;
    let jarvisFaceModelsLoaded = false;
    let jarvisKnownFaces = [];
    let jarvisLastGreeted = {};
    let jarvisLastContact = null;

    function setVisionScanMode(mode) {
        jarvisScanMode = mode;
        document.querySelectorAll('.vmode-btn').forEach(btn => {
            const active = btn.dataset.vmode === mode;
            btn.className = 'vmode-btn text-xs font-medium px-3 py-1 rounded-full border transition ' + (active
                ? 'border-[#0071e3] bg-[#e8f0fe] text-[#0071e3]'
                : 'border-[#dadce0] bg-white text-[#5f6368] hover:bg-[#f2f4f7]');
        });
    }

    async function loadKnownFaces() {
        const res = await api('/api/vision/faces');
        if (!res.ok) return;
        jarvisKnownFaces = res.faces || [];
        renderKnownFaces();
        if (typeof setBadge === 'function') setBadge('badge-vision', jarvisKnownFaces.length);
    }

    function renderKnownFaces() {
        const grid = document.getElementById('known-faces-grid');
        if (!grid) return;
        if (!jarvisKnownFaces.length) {
            grid.innerHTML = `<div class="col-span-full text-xs text-[#6e6e73] py-5 text-center rounded-xl border border-dashed border-[#d2d2d7] bg-[#fafafa]">No faces enrolled yet. Enter your name above and click <strong>Enroll from Live Camera</strong> or <strong>Enroll from Photo</strong>.</div>`;
            return;
        }
        grid.innerHTML = jarvisKnownFaces.map(f => `
            <div class="p-3 rounded-xl bg-[#fafafa] border border-[#e5e5ea] flex items-center gap-3">
                ${f.avatar_base64
                    ? `<img src="${esc(f.avatar_base64)}" alt="${esc(f.name)}" class="w-12 h-12 rounded-full object-cover border-2 border-[#0071e3] shrink-0">`
                    : `<div class="w-12 h-12 rounded-full bg-[#e8f0fe] border border-[#0071e3]/30 flex items-center justify-center text-lg shrink-0">👤</div>`}
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-sm text-[#1d1d1f] truncate">${esc(f.name)}</div>
                    ${f.relation ? `<div class="text-[11px] font-medium text-[#0071e3]">${esc(f.relation)}</div>` : ''}
                    ${f.notes ? `<div class="text-xs text-[#515154] truncate mt-0.5">${esc(f.notes)}</div>` : ''}
                    <div class="text-[10px] text-[#86868b] mt-0.5">${f.last_seen_at ? 'Last seen: ' + esc(String(f.last_seen_at).slice(0, 16).replace('T', ' ')) : 'Ready for recognition'}</div>
                </div>
                <button type="button" onclick="deleteKnownFace(${f.id})" class="text-xs px-2 py-1 rounded-lg hover:bg-rose-50 text-gray-400 hover:text-rose-600 shrink-0" title="Remove">✕</button>
            </div>
        `).join('');
    }

    async function deleteKnownFace(id) {
        const res = await api(`/api/vision/faces/${id}`, { method: 'DELETE' });
        if (res.ok) {
            showToast(res.message || 'Face removed', 'info');
            loadKnownFaces();
        }
    }

    async function ensureFaceApiModels() {
        const statusEl = document.getElementById('vision-faceapi-status');
        if (jarvisFaceModelsLoaded && window.faceapi) return true;

        try {
            if (statusEl) statusEl.textContent = 'Loading Face ID engine...';
            if (!window.faceapi) {
                await new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js';
                    s.onload = resolve;
                    s.onerror = () => reject(new Error('Could not load face-api.js from CDN'));
                    document.head.appendChild(s);
                });
            }
            const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model';
            if (statusEl) statusEl.textContent = 'Downloading neural face weights (~5MB, cached)...';
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
                faceapi.nets.faceLandmark68TinyNet.loadFromUri(modelUrl),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
            ]);
            jarvisFaceModelsLoaded = true;
            if (statusEl) statusEl.textContent = 'Models: ONLINE ✓';
            return true;
        } catch (err) {
            if (statusEl) statusEl.textContent = 'Models: Load Failed';
            showToast(err.message || 'Failed to load Face ID models', 'error');
            return false;
        }
    }

    async function toggleJarvisCamera() {
        const video = document.getElementById('jarvis-cam-video');
        const placeholder = document.getElementById('jarvis-cam-placeholder');
        const preview = document.getElementById('jarvis-preview-img');
        const btn = document.getElementById('vision-cam-btn');
        const flipBtn = document.getElementById('vision-flip-btn');
        const status = document.getElementById('vision-sensor-status');

        if (jarvisStream) {
            jarvisStream.getTracks().forEach(t => t.stop());
            jarvisStream = null;
            video.srcObject = null;
            video.classList.add('hidden');
            placeholder.classList.remove('hidden');
            flipBtn.classList.add('hidden');
            btn.textContent = '📷 START CAMERA';
            status.textContent = 'STANDBY';
            stopJarvisFaceIdLoop();
            clearOverlayCanvas();
            return;
        }

        try {
            status.textContent = 'INITIALIZING...';
            jarvisStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: jarvisFacingMode, width: { ideal: 960 }, height: { ideal: 540 } },
                audio: false,
            });
            video.srcObject = jarvisStream;
            await video.play();
            preview.classList.add('hidden');
            placeholder.classList.add('hidden');
            video.classList.remove('hidden');
            flipBtn.classList.remove('hidden');
            btn.textContent = '⏹ STOP CAMERA';
            status.textContent = 'OPTICAL ONLINE';
            if (jarvisFaceIdEnabled) startJarvisFaceIdLoop();
        } catch (err) {
            status.textContent = 'CAMERA BLOCKED';
            showToast('Camera permission denied or unavailable on HTTP (HTTPS required on mobile).', 'error');
        }
    }

    async function flipJarvisCamera() {
        jarvisFacingMode = jarvisFacingMode === 'user' ? 'environment' : 'user';
        if (jarvisStream) {
            await toggleJarvisCamera();
            await toggleJarvisCamera();
        }
    }

    function clearOverlayCanvas() {
        const c = document.getElementById('jarvis-cam-overlay');
        if (!c) return;
        const ctx = c.getContext('2d');
        ctx?.clearRect(0, 0, c.width, c.height);
    }

    async function toggleJarvisFaceId() {
        const btn = document.getElementById('vision-faceid-btn');
        jarvisFaceIdEnabled = !jarvisFaceIdEnabled;
        if (!jarvisFaceIdEnabled) {
            btn.textContent = '👤 FACE ID: OFF';
            stopJarvisFaceIdLoop();
            clearOverlayCanvas();
            document.getElementById('vision-face-banner')?.classList.add('hidden');
            return;
        }

        btn.textContent = '👤 LOADING...';
        const ok = await ensureFaceApiModels();
        if (!ok) {
            jarvisFaceIdEnabled = false;
            btn.textContent = '👤 FACE ID: OFF';
            return;
        }
        await loadKnownFaces();
        btn.textContent = '👤 FACE ID: ON';
        if (!jarvisStream) await toggleJarvisCamera();
        if (jarvisStream) startJarvisFaceIdLoop();
    }

    function stopJarvisFaceIdLoop() {
        if (jarvisFaceIdTimer) {
            clearInterval(jarvisFaceIdTimer);
            jarvisFaceIdTimer = null;
        }
    }

    function euclideanDistance(a, b) {
        let sum = 0;
        for (let i = 0; i < a.length; i++) {
            const d = a[i] - b[i];
            sum += d * d;
        }
        return Math.sqrt(sum);
    }

    function startJarvisFaceIdLoop() {
        stopJarvisFaceIdLoop();
        const video = document.getElementById('jarvis-cam-video');
        const canvas = document.getElementById('jarvis-cam-overlay');
        let busy = false;

        jarvisFaceIdTimer = setInterval(async () => {
            if (busy || !jarvisStream || !jarvisFaceIdEnabled || !jarvisFaceModelsLoaded || video.readyState < 2) return;
            busy = true;
            try {
                const detections = await faceapi
                    .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
                    .withFaceLandmarks(true)
                    .withFaceDescriptors();

                canvas.width = video.videoWidth || 640;
                canvas.height = video.videoHeight || 360;
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                let bestMatchOverall = null;
                for (const det of detections) {
                    const box = det.detection.box;
                    const desc = Array.from(det.descriptor);
                    let matchedFace = null;
                    let bestDist = 0.56;

                    for (const f of jarvisKnownFaces) {
                        if (Array.isArray(f.descriptor) && f.descriptor.length === 128) {
                            const dist = euclideanDistance(desc, f.descriptor);
                            if (dist < bestDist) {
                                bestDist = dist;
                                matchedFace = f;
                            }
                        }
                    }

                    const color = matchedFace ? '#f5d061' : '#f87171';
                    const confidence = matchedFace ? Math.max(55, Math.min(99, Math.round((1 - bestDist) * 100))) : 0;
                    const label = matchedFace
                        ? `✓ ${matchedFace.name.toUpperCase()} (${confidence}%)`
                        : 'UNRECOGNIZED FACE';

                    // Draw sleek JARVIS gold targeting corners
                    ctx.strokeStyle = color;
                    ctx.lineWidth = 2.5;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                    ctx.fillStyle = 'rgba(10, 8, 4, 0.82)';
                    ctx.fillRect(box.x, Math.max(0, box.y - 26), Math.max(box.width, 190), 24);
                    ctx.fillStyle = color;
                    ctx.font = 'bold 13px monospace';
                    ctx.fillText(label, box.x + 6, Math.max(16, box.y - 9));

                    if (matchedFace && !bestMatchOverall) {
                        bestMatchOverall = { face: matchedFace, confidence };
                    }
                }

                const banner = document.getElementById('vision-face-banner');
                if (bestMatchOverall) {
                    const f = bestMatchOverall.face;
                    banner?.classList.remove('hidden');
                    document.getElementById('vision-face-match-title').textContent = `✓ IDENTIFIED: ${f.name}${f.relation ? ' · ' + f.relation : ''}`;
                    document.getElementById('vision-face-match-notes').textContent = f.notes || 'Consented contact verified in local Face ID Vault.';
                    document.getElementById('vision-face-match-score').textContent = `${bestMatchOverall.confidence}% MATCH`;

                    const now = Date.now();
                    if (!jarvisLastGreeted[f.id] || now - jarvisLastGreeted[f.id] > 60000) {
                        jarvisLastGreeted[f.id] = now;
                        api(`/api/vision/faces/${f.id}/seen`, { method: 'POST' });
                        if (typeof window.setQubitRobotMood === 'function') window.setQubitRobotMood('happy');
                        showToast(`👁️ Q.U.B.I.T. Identified: ${f.name} (${bestMatchOverall.confidence}%)`, 'success');
                        if (typeof speakText === 'function' && voiceReplyEnabled) {
                            speakText(`স্বাগতম ${f.name}! তোমাকে দেখে খুব ভালো লাগল।`);
                        }
                    }
                } else {
                    banner?.classList.add('hidden');
                }
            } catch (_) {}
            busy = false;
        }, 550);
    }

    function cropFaceAvatar(sourceEl, box) {
        const c = document.createElement('canvas');
        c.width = 96;
        c.height = 96;
        const ctx = c.getContext('2d');
        const pad = Math.max(box.width, box.height) * 0.25;
        const sx = Math.max(0, box.x - pad);
        const sy = Math.max(0, box.y - pad);
        const sw = Math.min((sourceEl.videoWidth || sourceEl.naturalWidth || 300) - sx, box.width + pad * 2);
        const sh = Math.min((sourceEl.videoHeight || sourceEl.naturalHeight || 300) - sy, box.height + pad * 2);
        ctx.drawImage(sourceEl, sx, sy, sw, sh, 0, 0, 96, 96);
        return c.toDataURL('image/jpeg', 0.78);
    }

    async function enrollFaceElement(sourceEl) {
        const name = (document.getElementById('enroll-face-name')?.value || '').trim();
        const relation = (document.getElementById('enroll-face-relation')?.value || '').trim();
        const notes = (document.getElementById('enroll-face-notes')?.value || '').trim();
        if (!name) {
            showToast('Please enter a Name first before enrolling.', 'error');
            return;
        }
        const ok = await ensureFaceApiModels();
        if (!ok) return;

        showToast('Extracting 128-point Face ID signature...', 'info');
        const det = await faceapi
            .detectSingleFace(sourceEl, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.35 }))
            .withFaceLandmarks(true)
            .withFaceDescriptor();

        if (!det) {
            showToast('No clear face detected! Face the camera in good light and try again.', 'error');
            return;
        }

        const avatar = cropFaceAvatar(sourceEl, det.detection.box);
        const res = await api('/api/vision/faces', {
            method: 'POST',
            body: {
                name,
                relation,
                notes,
                descriptor: Array.from(det.descriptor),
                avatar_base64: avatar,
            },
        });

        if (res.ok) {
            showToast(res.message || 'Face enrolled!', 'success');
            document.getElementById('enroll-face-name').value = '';
            document.getElementById('enroll-face-relation').value = '';
            document.getElementById('enroll-face-notes').value = '';
            loadKnownFaces();
        } else {
            showToast(res.error || 'Could not enroll face', 'error');
        }
    }

    async function enrollFaceFromCamera() {
        const video = document.getElementById('jarvis-cam-video');
        if (!jarvisStream || video.readyState < 2) {
            showToast('Start the camera first, then click ENROLL FROM LIVE CAMERA.', 'error');
            return;
        }
        await enrollFaceElement(video);
    }

    async function enrollFaceFromFile(input) {
        const file = input.files?.[0];
        if (!file) return;
        const img = new Image();
        img.onload = async () => {
            await enrollFaceElement(img);
            input.value = '';
        };
        img.src = URL.createObjectURL(file);
    }

    async function scanLiveCameraFrame() {
        const video = document.getElementById('jarvis-cam-video');
        if (!jarvisStream || video.readyState < 2) {
            showToast('Start the camera first or click UPLOAD to scan a photo.', 'error');
            return;
        }
        const c = document.createElement('canvas');
        const maxW = 960;
        const scale = Math.min(1, maxW / (video.videoWidth || 640));
        c.width = Math.round((video.videoWidth || 640) * scale);
        c.height = Math.round((video.videoHeight || 360) * scale);
        c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
        const dataUrl = c.toDataURL('image/jpeg', 0.85);
        await runJarvisVisualScan({ image_base64: dataUrl });
    }

    async function scanUploadedPhoto(input) {
        const file = input.files?.[0];
        if (!file) return;
        const preview = document.getElementById('jarvis-preview-img');
        const placeholder = document.getElementById('jarvis-cam-placeholder');
        const video = document.getElementById('jarvis-cam-video');
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
        video.classList.add('hidden');

        const fd = new FormData();
        fd.append('image', file, file.name);
        fd.append('mode', jarvisScanMode);
        fd.append('prompt', document.getElementById('vision-prompt-input')?.value || '');
        input.value = '';
        await runJarvisVisualScan(fd, true);
    }

    async function runJarvisVisualScan(payload, isFormData = false) {
        const box = document.getElementById('vision-result-box');
        const eng = document.getElementById('vision-result-engine');
        if (eng) eng.textContent = 'ANALYZING...';
        if (typeof setQubitMode === 'function') setQubitMode('busy', 'VISUAL // SCANNING');

        box.innerHTML = `<div class="py-10 text-center text-xs text-[#0071e3] font-medium animate-pulse">⚡ Analyzing visual input &amp; fetching live Google/Wikipedia info...</div>`;

        let res;
        if (isFormData) {
            res = await api('/api/vision/scan', { method: 'POST', body: payload });
        } else {
            res = await api('/api/vision/scan', {
                method: 'POST',
                body: {
                    ...payload,
                    mode: jarvisScanMode,
                    prompt: document.getElementById('vision-prompt-input')?.value || '',
                },
            });
        }

        if (!res.ok) {
            if (eng) eng.textContent = 'SCAN ERROR';
            if (typeof setQubitMode === 'function') setQubitMode('error', 'VISION // ERROR');
            box.innerHTML = `<div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-xs">${esc(res.error || 'Visual scan failed')}</div>`;
            return;
        }

        if (eng) eng.textContent = res.engine || 'QUBIT-VISION';
        jarvisLastContact = res.contact || null;

        let html = `
            <div class="p-4 rounded-xl bg-[#fafafa] border border-[#e5e5ea] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-bold text-base text-[#1d1d1f]">${esc(res.subject || 'Visual Match')}</div>
                    <span class="text-[10px] font-semibold uppercase px-2.5 py-0.5 rounded-full bg-[#e8f0fe] text-[#0071e3]">${esc(res.category || 'scan')}</span>
                </div>
                <div class="text-sm text-[#1d1d1f] leading-relaxed">${esc(res.summary_bn || '')}</div>
        `;

        if (Array.isArray(res.details) && res.details.length) {
            html += `<ul class="list-disc pl-5 text-xs text-[#515154] space-y-1 pt-1">` +
                res.details.map(d => `<li>${esc(d)}</li>`).join('') +
                `</ul>`;
        }

        if (res.contact && Object.keys(res.contact).length) {
            html += `
                <div class="mt-2 p-3 rounded-xl border border-emerald-200 bg-emerald-50 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-xs text-emerald-800">🪪 Visiting Card Extracted</span>
                        <button type="button" onclick="saveScannedCardToMemory()" class="text-[11px] font-semibold px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white">🧠 Save to Memory</button>
                    </div>
                    <div class="text-xs text-emerald-900 space-y-0.5">
                        ${Object.entries(res.contact).map(([k, v]) => `<div><span class="font-semibold uppercase">${esc(k)}:</span> ${esc(v)}</div>`).join('')}
                    </div>
                </div>
            `;
        }
        html += `</div>`;

        if (Array.isArray(res.web_results) && res.web_results.length) {
            html += `<div class="space-y-1.5">
                <div class="text-[11px] font-bold text-[#6e6e73] uppercase tracking-wider">🌐 Live Google / Wikipedia Info (${esc(res.search_query || '')})</div>` +
                res.web_results.map(w => `
                    <a href="${esc(w.url || '#')}" target="_blank" class="block p-3 rounded-xl bg-white border border-[#e5e5ea] hover:border-[#0071e3] transition">
                        <div class="text-xs font-semibold text-[#0071e3]">${esc(w.title || '')}</div>
                        <div class="text-[11px] text-[#515154] line-clamp-2 mt-0.5">${esc(w.snippet || '')}</div>
                        <div class="text-[10px] text-[#86868b] mt-1">${esc(w.source || 'Web')}</div>
                    </a>
                `).join('') + `</div>`;
        }

        box.innerHTML = html;

        if (res.summary_bn && typeof speakText === 'function' && voiceReplyEnabled) {
            speakText(res.summary_bn);
        } else if (typeof flashQubitHappy === 'function') {
            flashQubitHappy(2200);
        }
    }

    async function saveScannedCardToMemory() {
        if (!jarvisLastContact) return;
        const title = `Contact: ${jarvisLastContact.name || jarvisLastContact.company || 'Scanned Card'}`;
        const content = Object.entries(jarvisLastContact).map(([k, v]) => `${k}: ${v}`).join('\n');
        const res = await api('/api/vision/save-card', { method: 'POST', body: { title, content } });
        if (res.ok) {
            showToast(res.message || 'Saved to Memory Vault!', 'success');
            if (typeof loadState === 'function') loadState();
        } else {
            showToast(res.error || 'Could not save contact', 'error');
        }
    }
</script>
