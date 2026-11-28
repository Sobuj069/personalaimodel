<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Personal AI Assistant</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Inter, system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-indigo-950/60 via-slate-950 to-slate-950">
    <div class="w-full max-w-md bg-slate-900/80 backdrop-blur-xl border border-slate-800 rounded-2xl p-8 shadow-2xl">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-400 flex items-center justify-center text-xl shadow-lg shadow-indigo-500/20">
                🤖
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight">Personal AI Assistant</h1>
                <p class="text-xs text-slate-400">Private 24/7 Autonomous Control Center</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="mb-5 p-3.5 rounded-xl bg-indigo-500/10 border border-indigo-500/25 text-xs text-indigo-200 space-y-1">
            <div class="font-semibold text-indigo-300">Default Owner Login (Change anytime in Settings):</div>
            <div>Email: <code class="bg-slate-950/70 px-1.5 py-0.5 rounded text-cyan-300">owner@myai.local</code></div>
            <div>Password: <code class="bg-slate-950/70 px-1.5 py-0.5 rounded text-cyan-300">assistant123</code></div>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Owner Email</label>
                <input type="email" name="email" value="{{ old('email', $defaultEmail ?? 'owner@myai.local') }}" required autofocus
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Password</label>
                <input type="password" name="password" placeholder="assistant123" value="{{ $defaultCreated ? 'assistant123' : '' }}" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-400 cursor-pointer">
                <input type="checkbox" name="remember" value="1" checked class="rounded bg-slate-900 border-slate-700 text-indigo-500">
                Keep me signed in on this device
            </label>

            <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-semibold text-sm transition shadow-lg shadow-indigo-500/20">
                Unlock Control Center
            </button>
        </form>
    </div>
</body>
</html>
