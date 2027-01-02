<!-- TAB: BRAIN (PERSONAL RAG KNOWLEDGE BASE — CLEAN FLAT ENTERPRISE UI) -->
<section id="tab-brain" class="tab-panel native-app app-settings flex-1 flex-col min-h-0 overflow-hidden">
    <div class="px-6 py-3.5 bg-white border-b border-[#e2e8f0] flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-[#1e293b] text-white inline-flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5a3 3 0 1 0-5.997.125 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 1 0 12 18Z"/><path d="M12 5a3 3 0 1 1 5.997.125 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 1 1 12 18Z"/><path d="M12 5v13"/></svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-[#0f172a] leading-tight">Brain Knowledge Base</h2>
                <p class="text-[11px] text-[#64748b]">Store large articles, public datasets, PDFs &amp; web pages. Q.U.B.I.T. auto-searches Brain whenever you ask anything in chat.</p>
            </div>
        </div>
        <button type="button" onclick="loadBrain()" class="px-3.5 py-1.5 rounded-lg border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#0f172a] text-xs font-semibold">
            ↻ Refresh Brain
        </button>
    </div>

    <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5 bg-[#f5f7fa]">
        <!-- 4 Clean KPI Cards -->
        <div id="brain-kpis" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5"></div>

        <!-- Add Knowledge Form + Category Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-8 q-chart-card fm-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e2e8f0] pb-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#334155]">Store Data into Brain</div>
                    <div class="flex items-center gap-1.5 text-xs">
                        <button type="button" onclick="switchBrainInputTab('text')" data-brain-tab="text" class="brain-in-btn px-3 py-1 rounded-md border border-[#0f172a] bg-[#0f172a] text-white font-semibold">Paste Text</button>
                        <button type="button" onclick="switchBrainInputTab('file')" data-brain-tab="file" class="brain-in-btn px-3 py-1 rounded-md border border-[#cbd5e1] bg-white text-[#334155] font-medium hover:bg-[#f1f5f9]">Upload File</button>
                        <button type="button" onclick="switchBrainInputTab('url')" data-brain-tab="url" class="brain-in-btn px-3 py-1 rounded-md border border-[#cbd5e1] bg-white text-[#334155] font-medium hover:bg-[#f1f5f9]">Import URL</button>
                    </div>
                </div>

                <!-- Mode 1: Paste Large Text / Public Data -->
                <form id="brain-text-form" class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input name="title" required placeholder="Title (e.g. Bangladesh Tax Guide 2027)" class="md:col-span-2 px-3 py-2 native-input text-sm font-medium">
                        <select name="category" class="px-3 py-2 native-input text-sm">
                            <option value="general">General</option>
                            <option value="research">Research</option>
                            <option value="business">Business</option>
                            <option value="project">Project</option>
                            <option value="document">Document</option>
                            <option value="dataset">Public Dataset</option>
                        </select>
                    </div>
                    <textarea name="content" rows="5" required placeholder="Paste huge text, article, documentation, rules, or public info here... Q.U.B.I.T. automatically splits it into searchable chunks!" class="w-full px-3 py-2 native-input text-sm"></textarea>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-[#64748b]">Auto-chunked (900 chars overlap 150) for accurate future recall.</span>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0f172a] hover:bg-[#1e293b] text-white text-xs font-semibold">Save to Brain</button>
                    </div>
                </form>

                <!-- Mode 2: Upload File (TXT, MD, CSV, JSON, PDF, SQL, HTML) -->
                <form id="brain-file-form" class="hidden space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input name="title" placeholder="Custom Title (optional — defaults to filename)" class="md:col-span-2 px-3 py-2 native-input text-sm">
                        <select name="category" class="px-3 py-2 native-input text-sm">
                            <option value="document">Document</option>
                            <option value="dataset">Public Dataset</option>
                            <option value="research">Research</option>
                            <option value="business">Business</option>
                            <option value="project">Project</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="p-4 rounded-lg border border-dashed border-[#cbd5e1] bg-[#f8fafc]">
                        <input name="file" type="file" required accept=".txt,.md,.csv,.json,.log,.sql,.xml,.html,.htm,.pdf,.php,.js,.ts,.py,.yaml,.yml" class="w-full text-xs text-[#334155] file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-[#cbd5e1] file:bg-white file:text-[#0f172a] file:font-semibold">
                        <div class="text-[11px] text-[#64748b] mt-2">Supports TXT, MD, CSV, JSON, PDF (text-based), SQL, HTML, LOG, and code files (max 15 MB).</div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0f172a] hover:bg-[#1e293b] text-white text-xs font-semibold">Upload &amp; Index File</button>
                    </div>
                </form>

                <!-- Mode 3: Import Public Web URL -->
                <form id="brain-url-form" class="hidden space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input name="url" type="url" required placeholder="https://example.com/article" class="md:col-span-2 px-3 py-2 native-input text-sm font-mono">
                        <select name="category" class="px-3 py-2 native-input text-sm">
                            <option value="web">Web Article</option>
                            <option value="research">Research</option>
                            <option value="document">Document</option>
                            <option value="business">Business</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <input name="title" placeholder="Custom Title (optional — auto-detected from page title)" class="w-full px-3 py-2 native-input text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-[#64748b]">Fetches clean readable text from public pages (strips scripts &amp; ads).</span>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0f172a] hover:bg-[#1e293b] text-white text-xs font-semibold">Fetch &amp; Store URL</button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-4 q-chart-card fm-card flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#334155]">Sources by Category</h3>
                    <span class="text-[10px] text-[#64748b]">Live Graph</span>
                </div>
                <div class="relative flex-1 min-h-[190px]"><canvas id="chart-brain-cat"></canvas></div>
                <div class="mt-3 pt-2.5 border-t border-[#e2e8f0] text-[11px] text-[#64748b]">
                    Ask anything in <strong>Neural Command</strong> — Q.U.B.I.T. automatically pulls matching facts from your Brain first!
                </div>
            </div>
        </div>

        <!-- Live Search Tester -->
        <div class="q-chart-card fm-card space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold uppercase tracking-wider text-[#334155]">Test Brain Recall (Live Search)</div>
                <span id="brain-search-meta" class="text-[11px] text-[#64748b]">Type a keyword or question to preview what AI retrieves</span>
            </div>
            <form id="brain-search-form" class="flex gap-2">
                <input id="brain-search-input" type="search" placeholder="Search stored data inside Brain (Bangla, Banglish, or English)..." class="flex-1 px-3 py-2 native-input text-sm">
                <button type="submit" class="px-4 py-2 rounded-lg border border-[#cbd5e1] bg-[#f8fafc] hover:bg-[#e2e8f0] text-[#0f172a] text-xs font-semibold shrink-0">Search Brain</button>
            </form>
            <div id="brain-search-results"></div>
        </div>

        <!-- Stored Sources Bordered Table -->
        <div id="brain-sources-list" class="w-full min-w-0"></div>
    </div>
</section>

<script>
    window._brainSources = [];
    window._openBrainRows = window._openBrainRows || new Set();
    window._brainChunkCache = window._brainChunkCache || {};

    function switchBrainInputTab(mode) {
        ['text', 'file', 'url'].forEach(m => {
            document.getElementById('brain-' + m + '-form')?.classList.toggle('hidden', m !== mode);
        });
        document.querySelectorAll('.brain-in-btn').forEach(btn => {
            const active = btn.dataset.brainTab === mode;
            btn.className = 'brain-in-btn px-3 py-1 rounded-md border font-medium transition ' + (active
                ? 'border-[#0f172a] bg-[#0f172a] text-white font-semibold'
                : 'border-[#cbd5e1] bg-white text-[#334155] hover:bg-[#f1f5f9]');
        });
    }

    async function loadBrain() {
        const res = await api('/api/brain');
        if (!res.ok) {
            showToast(res.error || 'Could not load Brain data', 'error');
            return;
        }
        window._brainSources = res.sources || [];
        renderBrain(res.stats || {});
        if (typeof setBadge === 'function') setBadge('badge-brain', window._brainSources.length);
    }

    function renderBrain(stats = {}) {
        const kpiEl = document.getElementById('brain-kpis');
        const listEl = document.getElementById('brain-sources-list');
        if (kpiEl) {
            const totalChars = Number(stats.total_chars || 0);
            const sizeLabel = totalChars >= 1024 ? (totalChars / 1024).toFixed(1) + ' KB' : totalChars + ' ch';
            const lastUsed = window._brainSources.find(s => s.last_queried_at)?.last_queried_at;
            kpiEl.innerHTML = [
                ['Stored Sources', stats.total_sources || 0, 'Docs, texts & URLs'],
                ['Indexed Chunks', stats.total_chunks || 0, 'Searchable segments'],
                ['Total Data Size', sizeLabel, `${totalChars.toLocaleString()} chars`],
                ['Last AI Recall', lastUsed ? new Date(lastUsed).toLocaleDateString() : 'Never', lastUsed ? 'Used in chat' : 'Ready for queries'],
            ].map(([lbl, val, sub], i) => `
                <div class="q-kpi-card fm-card" style="animation-delay:${i * 40}ms;">
                    <div class="text-[11px] font-semibold text-[#64748b] uppercase tracking-wider">${lbl}</div>
                    <div class="text-2xl font-bold text-[#0f172a] mt-1">${val}</div>
                    <div class="text-[11px] text-[#64748b] mt-0.5">${sub}</div>
                </div>
            `).join('');
        }

        // Category Bar Chart
        const byCat = stats.by_category || {};
        const catLabels = Object.keys(byCat);
        if (typeof renderQubitChart === 'function') {
            renderQubitChart('chart-brain-cat', {
                type: 'bar',
                data: {
                    labels: catLabels.length ? catLabels : ['Empty'],
                    datasets: [{
                        label: 'Sources',
                        data: catLabels.length ? catLabels.map(k => byCat[k]) : [0],
                        backgroundColor: 'rgba(30, 41, 59, 0.85)',
                        borderRadius: 5,
                        maxBarThickness: 32,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 650, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10.5 } }, grid: { color: '#e2e8f0' } },
                        x: { ticks: { font: { size: 10.5 } }, grid: { display: false } },
                    },
                },
            });
        }

        if (!listEl) return;
        const rows = window._brainSources;
        if (!rows.length) {
            listEl.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#64748b]">Your Brain is empty. Paste a big article, upload a PDF/TXT/CSV/JSON file, or import a public web page above!</div>`;
            return;
        }

        listEl.innerHTML = `
            <div class="q-table-wrap fm-card">
                <table class="q-table">
                    <thead>
                        <tr>
                            <th class="w-12 text-center">#</th>
                            <th>Source Title &amp; Origin</th>
                            <th class="w-24">Type</th>
                            <th class="w-28">Category</th>
                            <th class="w-24 text-right">Chunks</th>
                            <th class="w-24 text-right">Size</th>
                            <th class="w-36">Last Used</th>
                            <th class="w-40">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map((s, idx) => {
                            const isOpen = window._openBrainRows.has(String(s.id));
                            const kb = s.char_count >= 1024 ? (s.char_count / 1024).toFixed(1) + ' KB' : s.char_count + ' ch';
                            const cachedChunks = window._brainChunkCache[s.id] || [];
                            return `
                            <tr class="q-row-data fm-row" style="--row-i:${idx};">
                                <td class="text-center font-mono text-[11px] text-[#64748b]">${idx + 1}</td>
                                <td class="min-w-[220px]">
                                    <div class="font-semibold text-[13px] text-[#0f172a]">${esc(s.title)}</div>
                                    ${s.origin_ref ? `<div class="text-[11px] text-[#64748b] truncate max-w-[320px] font-mono">${esc(s.origin_ref)}</div>` : ''}
                                </td>
                                <td class="whitespace-nowrap"><span class="q-pill uppercase bg-slate-100 text-slate-700 border-slate-200">${esc(s.source_type)}</span></td>
                                <td class="whitespace-nowrap"><span class="q-pill uppercase bg-slate-100 text-slate-700 border-slate-200">${esc(s.category)}</span></td>
                                <td class="text-right font-mono font-semibold">${s.chunk_count}</td>
                                <td class="text-right font-mono text-[11.5px] text-[#475569]">${kb}</td>
                                <td class="whitespace-nowrap text-[11.5px] text-[#64748b]">${s.last_queried_at ? new Date(s.last_queried_at).toLocaleDateString() : '—'}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-1.5">
                                        <button type="button" onclick="toggleBrainSource(${s.id})" class="text-[11px] px-2.5 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#334155] font-medium">${isOpen ? '▲ Hide' : '▼ Chunks'}</button>
                                        <button type="button" onclick="deleteBrainSource(${s.id})" class="text-[11px] px-2 py-1 rounded-md hover:bg-rose-50 text-slate-400 hover:text-rose-600">✕</button>
                                    </div>
                                </td>
                            </tr>
                            ${isOpen ? `
                            <tr class="q-row-expand">
                                <td colspan="8" class="space-y-2">
                                    ${cachedChunks.length ? cachedChunks.map(c => `
                                        <div class="p-3 rounded-lg bg-white border border-[#cbd5e1] text-xs space-y-1">
                                            <div class="font-mono text-[10px] font-semibold text-[#64748b]">CHUNK #${c.chunk_index + 1} • ${c.char_count} chars</div>
                                            <div class="text-[#1e293b] whitespace-pre-wrap leading-relaxed">${esc(c.content)}</div>
                                        </div>
                                    `).join('') : `<div class="text-xs text-[#64748b]">Loading chunks...</div>`}
                                </td>
                            </tr>` : ''}`;
                        }).join('')}
                    </tbody>
                </table>
            </div>`;
    }

    async function toggleBrainSource(id) {
        const key = String(id);
        if (window._openBrainRows.has(key)) {
            window._openBrainRows.delete(key);
            renderBrain({ total_sources: window._brainSources.length, total_chunks: window._brainSources.reduce((a, b) => a + (b.chunk_count || 0), 0), total_chars: window._brainSources.reduce((a, b) => a + (b.char_count || 0), 0) });
            return;
        }
        window._openBrainRows.add(key);
        if (!window._brainChunkCache[id]) {
            const res = await api(`/api/brain/${id}`);
            if (res.ok && res.source) {
                window._brainChunkCache[id] = res.source.chunks || [];
            }
        }
        loadBrain();
    }

    async function deleteBrainSource(id) {
        const res = await api(`/api/brain/${id}`, { method: 'DELETE' });
        if (res.ok) {
            delete window._brainChunkCache[id];
            window._openBrainRows.delete(String(id));
            showToast(res.message || 'Deleted from Brain', 'info');
            loadBrain();
        } else {
            showToast(res.error || 'Could not delete source', 'error');
        }
    }

    document.getElementById('brain-text-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Indexing...'; }
        try {
            const res = await api('/api/brain/text', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            showToast(res.message || res.error || 'Done', res.ok ? 'success' : 'error');
            if (res.ok) { e.target.reset(); await loadBrain(); }
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Save to Brain'; }
        }
    });

    document.getElementById('brain-file-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Extracting & Indexing...'; }
        try {
            const res = await api('/api/brain/upload', { method: 'POST', body: fd });
            showToast(res.message || res.error || 'Done', res.ok ? 'success' : 'error');
            if (res.ok) { e.target.reset(); await loadBrain(); }
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Upload & Index File'; }
        }
    });

    document.getElementById('brain-url-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Fetching Page...'; }
        try {
            const res = await api('/api/brain/url', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            showToast(res.message || res.error || 'Done', res.ok ? 'success' : 'error');
            if (res.ok) { e.target.reset(); await loadBrain(); }
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Fetch & Store URL'; }
        }
    });

    document.getElementById('brain-search-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const q = document.getElementById('brain-search-input')?.value?.trim() || '';
        const meta = document.getElementById('brain-search-meta');
        const box = document.getElementById('brain-search-results');
        if (!q || !box) return;
        if (meta) meta.textContent = 'Searching Brain...';
        const res = await api('/api/brain/search?q=' + encodeURIComponent(q));
        if (!res.ok) {
            if (meta) meta.textContent = res.error || 'Search failed';
            return;
        }
        const results = res.results || [];
        if (meta) meta.textContent = `${results.length} matching excerpt(s) found`;
        if (!results.length) {
            box.innerHTML = `<div class="p-4 rounded-lg border border-dashed border-[#cbd5e1] text-xs text-[#64748b] text-center">No matching information found in Brain for "${esc(q)}".</div>`;
            return;
        }
        box.innerHTML = `
            <div class="q-table-wrap">
                <table class="q-table">
                    <thead>
                        <tr>
                            <th class="w-48">Source</th>
                            <th class="w-20 text-right">Score</th>
                            <th class="w-20 text-center">Chunk</th>
                            <th>Matched Excerpt</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${results.map((r, i) => `
                        <tr class="q-row-data fm-row" style="--row-i:${i};">
                            <td>
                                <div class="font-semibold text-[#0f172a]">${esc(r.source_title)}</div>
                                <div class="text-[10.5px] uppercase text-[#64748b]">${esc(r.category)} • ${esc(r.source_type)}</div>
                            </td>
                            <td class="text-right font-mono font-bold text-[#0f172a]">${r.score}</td>
                            <td class="text-center font-mono text-[11px] text-[#64748b]">#${r.chunk_index + 1}</td>
                            <td class="text-xs text-[#334155] whitespace-pre-wrap leading-relaxed min-w-[260px]">${esc(r.content)}</td>
                        </tr>`).join('')}
                    </tbody>
                </table>
            </div>`;
    });
</script>
