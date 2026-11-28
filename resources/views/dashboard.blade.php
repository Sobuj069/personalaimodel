<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Personal AI Assistant — Control Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Inter, system-ui, -apple-system, sans-serif; }
        .tab-panel { display: none; }
        .tab-panel.active { display: flex; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 9999px; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 h-screen overflow-hidden flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="w-full md:w-64 bg-slate-900/95 border-b md:border-b-0 md:border-r border-slate-800 flex flex-col shrink-0">
        <div class="p-4 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-400 flex items-center justify-center text-lg shadow-lg shadow-indigo-500/20">
                    🤖
                </div>
                <div>
                    <div class="font-bold text-sm leading-tight">Personal AI</div>
                    <div class="text-[11px] text-emerald-400 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span id="sidebar-model">{{ $currentModel }}</span>
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button title="Sign Out" class="text-xs px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300">Logout</button>
            </form>
        </div>

        <nav class="p-2.5 flex md:flex-col gap-1 overflow-x-auto md:overflow-visible flex-1">
            <button data-tab="chat" class="nav-btn active flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 whitespace-nowrap">
                <span>💬 AI Command</span>
            </button>
            <button data-tab="tasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 whitespace-nowrap">
                <span>⚡ Tasks & Approvals</span>
                <span id="badge-tasks" class="hidden text-[11px] px-1.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-semibold">0</span>
            </button>
            <button data-tab="emails" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 whitespace-nowrap">
                <span>📧 Email Assistant</span>
                <span id="badge-emails" class="hidden text-[11px] px-1.5 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 font-semibold">0</span>
            </button>
            <button data-tab="youtube" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 whitespace-nowrap">
                <span>🎬 YouTube Studio</span>
                <span id="badge-youtube" class="hidden text-[11px] px-1.5 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-semibold">0</span>
            </button>
            <button data-tab="notifications" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 whitespace-nowrap">
                <span>🔔 Notifications</span>
                <span id="badge-notifs" class="hidden text-[11px] px-1.5 py-0.5 rounded-full bg-indigo-500 text-white font-semibold">0</span>
            </button>
            <button data-tab="settings" class="nav-btn flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800/70 hover:text-slate-100 whitespace-nowrap">
                <span>⚙️ Integrations</span>
            </button>
        </nav>

        <!-- Live Connection Health -->
        <div class="hidden md:block p-3.5 border-t border-slate-800 text-xs space-y-2 bg-slate-950/40">
            <div class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">24/7 Integration Status</div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Gemini AI Brain</span>
                <span id="pill-gemini" class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $geminiConfigured ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">
                    {{ $geminiConfigured ? 'Connected' : 'Missing Key' }}
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Gmail & YouTube</span>
                <span id="pill-google" class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $googleConnected ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">
                    {{ $googleConnected ? 'Connected' : 'Setup Needed' }}
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Telegram Remote</span>
                <span id="pill-telegram" class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $telegramConfigured ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">
                    {{ $telegramConfigured ? 'Active' : 'Optional' }}
                </span>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">

        @if (session('success'))
            <div class="mx-4 mt-3 px-4 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-200 text-sm">
                ✅ {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mx-4 mt-3 px-4 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-200 text-sm">
                ⚠️ {{ session('error') }}
            </div>
        @endif

        <!-- Toast Alert -->
        <div id="toast" class="hidden fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl bg-slate-800 border border-slate-700 text-sm shadow-2xl max-w-sm"></div>

        <!-- TAB 1: AI COMMAND CENTER (CHAT) -->
        <section id="tab-chat" class="tab-panel active flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 flex items-center justify-between bg-slate-900/40 shrink-0">
                <div>
                    <h2 class="font-semibold text-base">AI Command Center</h2>
                    <p class="text-xs text-slate-400">Banglish, Bangla ba English-e command din — AI nijei tool call kore task schedule, mail check, ba YouTube queue korbe.</p>
                </div>
                <button onclick="clearChat()" class="text-xs px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300">Clear Chat</button>
            </header>

            <div id="chat-messages" class="flex-1 overflow-y-auto p-5 space-y-4"></div>

            <!-- Quick Command Chips -->
            <div class="px-5 pt-2 pb-1 flex flex-wrap gap-2 border-t border-slate-800/60 bg-slate-900/30 shrink-0">
                <button onclick="quickPrompt('Amar system status check koro — ki ki connected ache ar koto gula pending task ache?')" class="text-xs px-2.5 py-1 rounded-full bg-slate-800 hover:bg-indigo-600/30 hover:text-indigo-200 text-slate-300 border border-slate-700">
                    🔍 Check System Status
                </button>
                <button onclick="quickPrompt('Amar unread email gula check kore summary dao ar dorkar hole reply draft kore approval-e pathao')" class="text-xs px-2.5 py-1 rounded-full bg-slate-800 hover:bg-indigo-600/30 hover:text-indigo-200 text-slate-300 border border-slate-700">
                    📧 Check & Draft Emails
                </button>
                <button onclick="quickPrompt('Kal sokal 10 tay YouTube-e ekta Tech Tips video upload korar task schedule koro with catchy Banglish SEO title and tags')" class="text-xs px-2.5 py-1 rounded-full bg-slate-800 hover:bg-indigo-600/30 hover:text-indigo-200 text-slate-300 border border-slate-700">
                    🎬 Schedule YouTube Video
                </button>
                <button onclick="quickPrompt('Ajke rat 9 tay amake notification diye remind koro jeno new video edit complete kori')" class="text-xs px-2.5 py-1 rounded-full bg-slate-800 hover:bg-indigo-600/30 hover:text-indigo-200 text-slate-300 border border-slate-700">
                    ⏰ Set Reminder
                </button>
            </div>

            <form id="chat-form" class="p-4 bg-slate-900/60 shrink-0 flex gap-2.5">
                <input id="chat-input" type="text" placeholder="Apnar AI assistant-ke ekhane command din... (e.g. Amar mail check koro)"
                    class="flex-1 px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-indigo-500" autocomplete="off">
                <button id="chat-send-btn" type="submit"
                    class="px-5 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-semibold text-sm transition shrink-0">
                    Send
                </button>
            </form>
        </section>

        <!-- TAB 2: TASKS & APPROVALS -->
        <section id="tab-tasks" class="tab-panel flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-2 bg-slate-900/40 shrink-0">
                <div>
                    <h2 class="font-semibold text-base">Tasks, Scheduler & Approval Queue</h2>
                    <p class="text-xs text-slate-400">PC off thakleo cloud cron scheduled tasks run korbe. Sensitive actions apnar approval niye execute hobe.</p>
                </div>
                <button onclick="runDueTasks()" class="text-xs px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold">
                    ▶ Run Due Tasks Now
                </button>
            </header>

            <div class="flex-1 overflow-y-auto p-5 space-y-5">
                <!-- Quick Add Task -->
                <form id="task-form" class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 grid grid-cols-1 md:grid-cols-12 gap-3">
                    <input name="title" required placeholder="Task Title (e.g., Check Gmail every morning)" class="md:col-span-4 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                    <select name="type" class="md:col-span-2 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        <option value="general">General</option>
                        <option value="reminder">Reminder</option>
                        <option value="email_check">Email Sync</option>
                        <option value="youtube_upload">YouTube</option>
                    </select>
                    <input name="scheduled_at" type="datetime-local" class="md:col-span-3 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-300">
                    <input name="description" placeholder="Short instructions..." class="md:col-span-2 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                    <button type="submit" class="md:col-span-1 px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm">Add</button>
                </form>

                <div id="tasks-list" class="space-y-3"></div>
            </div>
        </section>

        <!-- TAB 3: EMAIL ASSISTANT -->
        <section id="tab-emails" class="tab-panel flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-2 bg-slate-900/40 shrink-0">
                <div>
                    <h2 class="font-semibold text-base">AI Email Assistant (Gmail)</h2>
                    <p class="text-xs text-slate-400">Unread mail sync korun, AI diye summary o reply draft banan, ar 1 click-e Approve kore send korun.</p>
                </div>
                <div class="flex gap-2">
                    <button onclick="simulateEmail()" class="text-xs px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">
                        + Add Demo Email (Test)
                    </button>
                    <button onclick="syncGmail()" class="text-xs px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-semibold">
                        🔄 Sync Gmail Inbox
                    </button>
                </div>
            </header>
            <div id="emails-list" class="flex-1 overflow-y-auto p-5 space-y-4"></div>
        </section>

        <!-- TAB 4: YOUTUBE STUDIO -->
        <section id="tab-youtube" class="tab-panel flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 flex items-center justify-between bg-slate-900/40 shrink-0">
                <div>
                    <h2 class="font-semibold text-base">YouTube Auto-Upload Manager</h2>
                    <p class="text-xs text-slate-400">Local video upload ba Google Drive File ID din — PC off thakleo scheduled time-e YouTube-e upload hobe!</p>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Create Upload Form -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="p-4 rounded-2xl bg-indigo-950/40 border border-indigo-500/30 space-y-2.5">
                        <div class="text-xs font-semibold text-indigo-300">✨ AI YouTube SEO Generator</div>
                        <div class="flex gap-2">
                            <input id="yt-topic" type="text" placeholder="Video topic (e.g., How to make Personal AI in Laravel)" class="flex-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                            <button type="button" onclick="generateYoutubeSeo()" id="yt-seo-btn" class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-semibold text-white shrink-0">Generate</button>
                        </div>
                    </div>

                    <form id="youtube-form" class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <div class="text-sm font-semibold">Queue / Schedule Video Upload</div>
                        <input id="yt-title" name="title" required maxlength="100" placeholder="Video Title" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        <textarea id="yt-desc" name="description" rows="4" placeholder="Video Description & Hashtags..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm"></textarea>
                        <input id="yt-tags" name="tags" placeholder="Tags (comma separated: ai, laravel, bangla)" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="text-[11px] text-slate-400 block mb-1">Privacy</label>
                                <select name="privacy_status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                                    <option value="private">Private (Safe)</option>
                                    <option value="unlisted">Unlisted</option>
                                    <option value="public">Public</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[11px] text-slate-400 block mb-1">Video Source</label>
                                <select id="yt-source" name="video_source" onchange="toggleYtSource()" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                                    <option value="google_drive">Google Drive File ID (Best for 24/7)</option>
                                    <option value="local">Upload Local Video File</option>
                                </select>
                            </div>
                        </div>

                        <div id="yt-drive-wrap">
                            <label class="text-[11px] text-slate-400 block mb-1">Google Drive File ID (from share link)</label>
                            <input name="drive_file_id" placeholder="e.g. 1AbCdEfGhIjKlMnOpQrStUvWxYz" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        </div>

                        <div id="yt-file-wrap" class="hidden">
                            <label class="text-[11px] text-slate-400 block mb-1">Video File (.mp4 / .mov)</label>
                            <input type="file" name="video_file" accept="video/*" class="w-full text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-slate-200">
                        </div>

                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Schedule Auto-Upload Time (Optional)</label>
                            <input type="datetime-local" name="scheduled_at" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-300">
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-semibold text-sm">
                            Save to Upload Queue
                        </button>
                    </form>
                </div>

                <!-- Upload Queue List -->
                <div class="lg:col-span-7 space-y-3">
                    <div class="text-sm font-semibold text-slate-300">Queued & Uploaded Videos</div>
                    <div id="youtube-list" class="space-y-3"></div>
                </div>
            </div>
        </section>

        <!-- TAB 5: NOTIFICATIONS -->
        <section id="tab-notifications" class="tab-panel flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 flex items-center justify-between bg-slate-900/40 shrink-0">
                <div>
                    <h2 class="font-semibold text-base">Notifications & Activity Feed</h2>
                    <p class="text-xs text-slate-400">Sob alerts ekhane ar apnar Telegram Bot-e automatically jabe.</p>
                </div>
                <button onclick="markAllRead()" class="text-xs px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">Mark All Read</button>
            </header>
            <div id="notifications-list" class="flex-1 overflow-y-auto p-5 space-y-3"></div>
        </section>

        <!-- TAB 6: INTEGRATIONS & SETTINGS -->
        <section id="tab-settings" class="tab-panel flex-1 flex-col h-full overflow-hidden">
            <header class="px-5 py-3.5 border-b border-slate-800/80 bg-slate-900/40 shrink-0">
                <h2 class="font-semibold text-base">Integrations, AI Brain & 24/7 Cloud Setup</h2>
                <p class="text-xs text-slate-400">Gemini API, Google (Gmail + YouTube + Drive), Telegram Bot, ar Free 24/7 Cron ekhan theke control korun.</p>
            </header>

            <div class="flex-1 overflow-y-auto p-5 space-y-5 max-w-4xl">
                <form id="settings-form" class="space-y-5">
                    <!-- Gemini AI Brain -->
                    <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <div class="font-semibold text-sm text-indigo-300">🧠 Gemini AI Brain & Personality</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Your Name (AI calls you by this)</label>
                                <input name="owner_name" value="{{ $ownerName }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Gemini Model</label>
                                <select name="gemini_model" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                                    @foreach ($availableModels as $modelId => $label)
                                        <option value="{{ $modelId }}" @selected($currentModel === $modelId)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-slate-400 block mb-1">Gemini API Key (leave blank to keep current active key)</label>
                            <input name="gemini_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Already configured — click here only to enter a new key" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        </div>
                        <div>
                            <label class="text-xs text-slate-400 block mb-1">Personal Rules / Custom Instructions</label>
                            <textarea name="custom_instructions" rows="3" placeholder="e.g., Always reply in friendly Banglish. For sponsor emails, politely ask for budget and timeline." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">{{ $customInstructions }}</textarea>
                        </div>
                    </div>

                    <!-- Google Gmail + YouTube + Drive -->
                    <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold text-sm text-cyan-300">🔗 Google Account (Gmail + YouTube + Google Drive)</div>
                            <div class="flex gap-2">
                                @if ($googleConnected)
                                    <button type="button" onclick="disconnectGoogle()" class="text-xs px-3 py-1.5 rounded-lg bg-rose-500/20 text-rose-300 border border-rose-500/30">Disconnect Google</button>
                                @endif
                                <a href="{{ route('google.connect') }}" class="text-xs px-3.5 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-semibold">
                                    {{ $googleConnected ? 'Reconnect Google' : 'Connect Google Account' }}
                                </a>
                            </div>
                        </div>
                        <p class="text-xs text-slate-400">
                            Google Cloud Console-e (free, no card) OAuth Client ID create kore ei Redirect URI add korun:
                            <code class="block mt-1 p-2 rounded-lg bg-slate-950 text-cyan-300 select-all">{{ $googleRedirectUri }}</code>
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Google OAuth Client ID</label>
                                <input name="google_client_id" value="{{ $googleClientId }}" placeholder="xxxx.apps.googleusercontent.com" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Google OAuth Client Secret</label>
                                <input name="google_client_secret" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Click only to update client secret" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                            </div>
                        </div>
                    </div>

                    <!-- Telegram Bot -->
                    <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold text-sm text-sky-300">✈️ Telegram Bot (Mobile Notification & Remote Control)</div>
                            <div class="flex gap-2">
                                <button type="button" onclick="detectTelegramChat()" class="text-xs px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-sky-300 border border-slate-700">Auto-Detect Chat ID</button>
                                <button type="button" onclick="testTelegram()" class="text-xs px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold">Send Test Message</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Bot Token (from @BotFather)</label>
                                <input name="telegram_bot_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Already configured — click only to replace" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-slate-400 block mb-1">Your Telegram Chat ID</label>
                                <input name="telegram_chat_id" value="{{ $telegramChatId }}" placeholder="e.g. 987654321" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                            </div>
                        </div>
                        <div class="text-xs text-slate-400">
                            Live deploy korar por Telegram Webhook URL: <code class="px-1.5 py-0.5 rounded bg-slate-950 text-sky-300 select-all">{{ $telegramWebhookUrl }}</code>
                        </div>
                    </div>

                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm shadow-lg shadow-indigo-500/20">
                        Save All Settings
                    </button>
                </form>

                <!-- 24/7 PC-Off Cron URL -->
                <div class="p-5 rounded-2xl bg-emerald-950/30 border border-emerald-500/30 space-y-2">
                    <div class="font-semibold text-sm text-emerald-300">☁️ 24/7 Automation URL (PC Off Thakleo Cholbe!)</div>
                    <p class="text-xs text-slate-300">
                        Site live korar por <strong>cron-job.org</strong> (100% Free, No Card)-e giye proti 5 minute por por ei secret URL-ta ping korar schedule set korun. Ete scheduled tasks & YouTube uploads PC off thakleo auto-run hobe:
                    </p>
                    <code class="block p-2.5 rounded-xl bg-slate-950 text-emerald-300 text-xs select-all break-all">{{ $cronUrl }}</code>
                </div>

                <!-- Owner Credentials -->
                <form id="account-form" class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                    <div class="font-semibold text-sm text-amber-300">🔐 Change Owner Login Credentials</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input name="name" value="{{ auth()->user()->name }}" required placeholder="Name" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        <input name="email" type="email" value="{{ auth()->user()->email }}" required placeholder="Email" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                        <input name="password" type="password" placeholder="New Password (optional)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold">Update Login</button>
                </form>
            </div>
        </section>
    </main>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        let state = null;

        function showToast(msg, type = 'info') {
            const el = document.getElementById('toast');
            el.textContent = msg;
            el.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl border text-sm shadow-2xl max-w-sm ' + (
                type === 'error' ? 'bg-rose-950 border-rose-500/40 text-rose-200' :
                type === 'success' ? 'bg-emerald-950 border-emerald-500/40 text-emerald-200' :
                'bg-slate-800 border-slate-700 text-slate-100'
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
                document.querySelectorAll('.nav-btn').forEach(b => {
                    b.classList.remove('active', 'bg-indigo-600/20', 'text-indigo-300', 'border', 'border-indigo-500/30');
                    b.classList.add('text-slate-400');
                });
                btn.classList.add('active', 'bg-indigo-600/20', 'text-indigo-300', 'border', 'border-indigo-500/30');
                btn.classList.remove('text-slate-400');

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
                    <div class="max-w-xl mx-auto mt-10 text-center space-y-3">
                        <div class="text-4xl">🤖</div>
                        <h3 class="text-lg font-bold">Assalamu Alaikum! Ami apnar Personal AI Assistant.</h3>
                        <p class="text-sm text-slate-400">Amake Banglish, Bangla ba English-e je kono task din — mail check, reply draft, reminder, ba YouTube video upload schedule!</p>
                    </div>`;
                return;
            }
            container.innerHTML = state.messages.map(m => {
                const isUser = m.role === 'user';
                const toolsHtml = (m.tool_calls && m.tool_calls.length)
                    ? `<div class="mt-2 pt-2 border-t border-slate-700/60 flex flex-wrap gap-1.5">` +
                      m.tool_calls.map(t => `<span class="text-[11px] px-2 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">⚡ ${esc(t.name)}</span>`).join('') +
                      `</div>`
                    : '';
                return `
                    <div class="flex ${isUser ? 'justify-end' : 'justify-start'}">
                        <div class="max-w-2xl rounded-2xl px-4 py-3 text-sm leading-relaxed whitespace-pre-wrap ${
                            isUser
                                ? 'bg-indigo-600 text-white rounded-br-sm'
                                : 'bg-slate-900 border border-slate-800 text-slate-100 rounded-bl-sm'
                        }">${esc(m.content)}${toolsHtml}</div>
                    </div>`;
            }).join('');
            container.scrollTop = container.scrollHeight;
        }

        function renderTasks() {
            const el = document.getElementById('tasks-list');
            if (!state.tasks.length) {
                el.innerHTML = `<div class="p-8 text-center text-sm text-slate-500 border border-dashed border-slate-800 rounded-2xl">Kono task nei ekhono. Uporer form ba AI Chat theke task assign korun!</div>`;
                return;
            }
            const colors = {
                awaiting_approval: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                scheduled: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
                pending: 'bg-sky-500/20 text-sky-300 border-sky-500/40',
                completed: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                failed: 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                cancelled: 'bg-slate-800 text-slate-400 border-slate-700',
            };
            el.innerHTML = state.tasks.map(t => `
                <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-sm">${esc(t.title)}</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full border ${colors[t.status] || 'bg-slate-800 text-slate-300'}">${esc(t.status)}</span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-400">${esc(t.type)}</span>
                        </div>
                        ${t.description ? `<p class="text-xs text-slate-400 whitespace-pre-wrap">${esc(t.description)}</p>` : ''}
                        <div class="text-[11px] text-slate-500 flex flex-wrap gap-3">
                            ${t.scheduled_at ? `<span>🕒 Scheduled: ${new Date(t.scheduled_at).toLocaleString()}</span>` : ''}
                            ${t.result_log ? `<span class="text-slate-300">📝 Log: ${esc(t.result_log)}</span>` : ''}
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        ${t.status === 'awaiting_approval' ? `
                            <button onclick="approveTask(${t.id})" class="text-xs px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold">✅ Approve & Run</button>
                            <button onclick="rejectTask(${t.id})" class="text-xs px-3 py-1.5 rounded-lg bg-rose-600/20 hover:bg-rose-600/30 text-rose-300">Reject</button>
                        ` : ''}
                        ${['pending','scheduled','failed'].includes(t.status) ? `
                            <button onclick="runTaskNow(${t.id})" class="text-xs px-3 py-1.5 rounded-lg bg-indigo-600/20 hover:bg-indigo-600/40 text-indigo-300 border border-indigo-500/30">▶ Run Now</button>
                        ` : ''}
                        <button onclick="deleteTask(${t.id})" class="text-xs px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400">🗑</button>
                    </div>
                </div>
            `).join('');
        }

        function renderEmails() {
            const el = document.getElementById('emails-list');
            if (!state.emails.length) {
                el.innerHTML = `<div class="p-8 text-center text-sm text-slate-500 border border-dashed border-slate-800 rounded-2xl">Kono email synced nei. "Sync Gmail Inbox" ba test korte "+ Add Demo Email" click korun!</div>`;
                return;
            }
            el.innerHTML = state.emails.map(e => `
                <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-sm">${esc(e.subject)}</div>
                            <div class="text-xs text-slate-400">From: ${esc(e.from_name || '')} &lt;${esc(e.from_email)}&gt; • <span class="uppercase text-cyan-300">${esc(e.status)}</span></div>
                        </div>
                        <button onclick="analyzeEmail(${e.id})" class="text-xs px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-semibold">✨ AI Summarize & Draft</button>
                    </div>
                    <p class="text-xs text-slate-300 bg-slate-950/70 p-3 rounded-xl whitespace-pre-wrap">${esc(e.body || e.snippet)}</p>
                    ${e.ai_summary ? `<div class="text-xs p-2.5 rounded-xl bg-cyan-950/40 border border-cyan-500/30 text-cyan-200"><strong>AI Summary:</strong> ${esc(e.ai_summary)}</div>` : ''}
                    ${e.status !== 'replied' ? `
                        <div class="space-y-2">
                            <textarea id="reply-box-${e.id}" rows="3" placeholder="AI draft reply will appear here (or write your own)..." class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-100">${esc(e.ai_draft_reply || '')}</textarea>
                            <button onclick="sendEmailReply(${e.id})" class="text-xs px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold">📨 Approve & Send Reply</button>
                        </div>
                    ` : `<div class="text-xs text-emerald-400 font-semibold">✅ Replied</div>`}
                </div>
            `).join('');
        }

        function renderYoutube() {
            const el = document.getElementById('youtube-list');
            if (!state.youtube_uploads.length) {
                el.innerHTML = `<div class="p-8 text-center text-sm text-slate-500 border border-dashed border-slate-800 rounded-2xl">Kono YouTube upload queue nei. Bam pashe video add korun ba AI Chat-e bolun!</div>`;
                return;
            }
            el.innerHTML = state.youtube_uploads.map(u => `
                <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-sm">${esc(u.title)}</div>
                            <div class="text-xs text-slate-400">
                                Privacy: <span class="text-slate-200">${esc(u.privacy_status)}</span> •
                                Source: <span class="text-slate-200">${esc(u.video_source)}</span> •
                                Status: <span class="uppercase font-semibold ${u.status === 'uploaded' ? 'text-emerald-400' : u.status === 'failed' ? 'text-rose-400' : 'text-amber-300'}">${esc(u.status)}</span>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            ${u.status !== 'uploaded' ? `<button onclick="publishYoutube(${u.id})" class="text-xs px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-semibold">⬆ Upload Now</button>` : ''}
                            <button onclick="deleteYoutube(${u.id})" class="text-xs px-2 py-1.5 rounded-lg bg-slate-800 text-slate-400">🗑</button>
                        </div>
                    </div>
                    ${u.description ? `<p class="text-xs text-slate-400 line-clamp-2">${esc(u.description)}</p>` : ''}
                    ${u.tags && u.tags.length ? `<div class="flex flex-wrap gap-1">${u.tags.map(tag => `<span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300">#${esc(tag)}</span>`).join('')}</div>` : ''}
                    ${u.scheduled_at ? `<div class="text-[11px] text-indigo-300">🕒 Scheduled: ${new Date(u.scheduled_at).toLocaleString()}</div>` : ''}
                    ${u.youtube_video_id ? `<a href="https://youtu.be/${esc(u.youtube_video_id)}" target="_blank" class="inline-block text-xs text-emerald-400 underline">Watch on YouTube ↗</a>` : ''}
                    ${u.error_message ? `<div class="text-xs text-rose-400">⚠️ ${esc(u.error_message)}</div>` : ''}
                </div>
            `).join('');
        }

        function renderNotifications() {
            const el = document.getElementById('notifications-list');
            if (!state.notifications.length) {
                el.innerHTML = `<div class="p-8 text-center text-sm text-slate-500 border border-dashed border-slate-800 rounded-2xl">Kono notification nei ekhono.</div>`;
                return;
            }
            el.innerHTML = state.notifications.map(n => `
                <div class="p-4 rounded-2xl border ${n.is_read ? 'bg-slate-900/40 border-slate-800/70' : 'bg-indigo-950/30 border-indigo-500/40'}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-sm">${esc(n.title)}</div>
                        <span class="text-[11px] text-slate-500">${new Date(n.created_at).toLocaleString()}</span>
                    </div>
                    <p class="text-xs text-slate-300 mt-1 whitespace-pre-wrap">${esc(n.message)}</p>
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
            btn.textContent = 'Thinking...';

            // Optimistic user bubble
            state.messages.push({ role: 'user', content: msg });
            renderChat();

            const res = await api('/api/chat', { method: 'POST', body: { message: msg } });
            btn.disabled = false;
            btn.textContent = 'Send';

            if (!res.ok) {
                showToast(res.error || 'AI request failed', 'error');
            }
            await loadState();
        });

        async function clearChat() {
            await api('/api/chat/clear', { method: 'POST' });
            showToast('Chat cleared', 'success');
            loadState();
        }

        // Task Actions
        document.getElementById('task-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/api/tasks', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            if (res.ok) {
                e.target.reset();
                showToast('Task added!', 'success');
                loadState();
            } else {
                showToast(res.message || 'Failed to add task', 'error');
            }
        });

        async function approveTask(id) {
            const res = await api(`/api/tasks/${id}/approve`, { method: 'POST' });
            showToast(res.message || (res.ok ? 'Approved!' : 'Failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function rejectTask(id) {
            await api(`/api/tasks/${id}/reject`, { method: 'POST' });
            showToast('Task rejected', 'info');
            loadState();
        }
        async function runTaskNow(id) {
            const res = await api(`/api/tasks/${id}/run`, { method: 'POST' });
            showToast(res.ok ? 'Task executed!' : 'Task failed (check log)', res.ok ? 'success' : 'error');
            loadState();
        }
        async function runDueTasks() {
            const res = await api('/api/tasks/run-due', { method: 'POST' });
            showToast(`Ran ${res.summary?.tasks_processed ?? 0} task(s), ${res.summary?.youtube_processed ?? 0} YouTube upload(s)`, 'success');
            loadState();
        }
        async function deleteTask(id) {
            await api(`/api/tasks/${id}`, { method: 'DELETE' });
            loadState();
        }

        // Email Actions
        async function syncGmail() {
            showToast('Syncing Gmail...', 'info');
            const res = await api('/api/emails/sync', { method: 'POST' });
            showToast(res.ok ? `Synced ${res.synced} new email(s)` : (res.error || 'Sync failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function simulateEmail() {
            const res = await api('/api/emails/simulate', { method: 'POST' });
            if (res.ok) {
                showToast('Demo email added! Now click "AI Summarize & Draft".', 'success');
                loadState();
            }
        }
        async function analyzeEmail(id) {
            showToast('Gemini AI analyzing email...', 'info');
            const res = await api(`/api/emails/${id}/analyze`, { method: 'POST' });
            showToast(res.ok ? 'AI summary & draft reply ready!' : (res.error || 'Analysis failed'), res.ok ? 'success' : 'error');
            loadState();
        }
        async function sendEmailReply(id) {
            const body = document.getElementById(`reply-box-${id}`)?.value?.trim();
            if (!body) return showToast('Write or generate a reply first', 'error');
            const res = await api(`/api/emails/${id}/reply`, { method: 'POST', body: { reply_body: body } });
            showToast(res.ok ? (res.result?.message || 'Reply sent!') : (res.error || 'Send failed'), res.ok ? 'success' : 'error');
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
            btn.disabled = true;
            btn.textContent = '...';
            const res = await api('/api/youtube/generate-seo', { method: 'POST', body: { topic } });
            btn.disabled = false;
            btn.textContent = 'Generate';
            if (res.ok && res.seo) {
                document.getElementById('yt-title').value = res.seo.title || '';
                document.getElementById('yt-desc').value = res.seo.description || '';
                document.getElementById('yt-tags').value = Array.isArray(res.seo.tags) ? res.seo.tags.join(', ') : '';
                showToast('AI generated SEO title, description & tags!', 'success');
            } else {
                showToast(res.error || 'SEO generation failed', 'error');
            }
        }
        document.getElementById('youtube-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/api/youtube', { method: 'POST', body: fd });
            if (res.ok) {
                e.target.reset();
                toggleYtSource();
                showToast('Added to YouTube queue!', 'success');
                loadState();
            } else {
                showToast(res.message || res.error || 'Failed to save video', 'error');
            }
        });
        async function publishYoutube(id) {
            showToast('Uploading to YouTube...', 'info');
            const res = await api(`/api/youtube/${id}/publish`, { method: 'POST' });
            showToast(res.ok ? 'Uploaded to YouTube!' : (res.result?.error || res.error || 'Upload failed'), res.ok ? 'success' : 'error');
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
            showToast(res.message || (res.ok ? 'Saved!' : 'Save failed'), res.ok ? 'success' : 'error');
            loadState();
        });
        async function testTelegram() {
            const res = await api('/api/integrations/telegram/test', { method: 'POST' });
            showToast(res.ok ? 'Test message sent to Telegram!' : (res.error || 'Telegram failed'), res.ok ? 'success' : 'error');
        }
        async function detectTelegramChat() {
            const res = await api('/api/integrations/telegram/detect-chat', { method: 'POST' });
            if (res.ok && res.chat_id) {
                const input = document.querySelector('input[name="telegram_chat_id"]');
                if (input) input.value = res.chat_id;
                showToast(`Chat ID detected & saved: ${res.chat_id}`, 'success');
                loadState();
            } else {
                showToast(res.error || 'Send /start to your bot first', 'error');
            }
        }
        async function disconnectGoogle() {
            await api('/api/integrations/google/disconnect', { method: 'POST' });
            showToast('Google account disconnected', 'info');
            location.reload();
        }
        document.getElementById('account-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await api('/account/update', { method: 'POST', body: Object.fromEntries(fd.entries()) });
            showToast(res.message || (res.ok ? 'Updated!' : 'Update failed'), res.ok ? 'success' : 'error');
        });

        // Initial load & periodic refresh every 20s
        loadState();
        setInterval(loadState, 20000);
    </script>
</body>
</html>
