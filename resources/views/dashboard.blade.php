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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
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

        .tab-panel { display: none; width: 100%; min-width: 0; }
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

        /* =====================================================================
           AUTHENTIC PER-APP NATIVE LIGHT UI SYSTEM (NEURAL COMMAND STAYS GOLD HUD)
           ===================================================================== */
        .native-app {
            font-family: 'Inter', 'Roboto', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #1f2937;
            letter-spacing: 0;
            position: relative;
            z-index: 20;
        }
        .native-app ::-webkit-scrollbar-track { background: #f1f3f4; }
        .native-app ::-webkit-scrollbar-thumb { background: #c5cbd3; border-radius: 6px; }
        .native-app ::-webkit-scrollbar-thumb:hover { background: #9aa0a6; }

        .native-input {
            background: #ffffff;
            border: 1px solid #dadce0;
            border-radius: 8px;
            color: #202124;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .native-input::placeholder { color: #80868b; }
        .native-input:focus {
            outline: none;
            border-color: #1a73e8;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
        }

        /* Gmail Authentic Surface */
        .app-gmail { background: #f6f8fc; color: #202124; }
        .gmail-search { background: #eaf1fb; border-radius: 9999px; border: 1px solid transparent; transition: all 0.15s; }
        .gmail-search:focus-within { background: #ffffff; box-shadow: 0 1px 4px rgba(32,33,36,0.22); border-color: #dadce0; }
        .gmail-row { background: #ffffff; border-bottom: 1px solid #eceff1; transition: box-shadow 0.15s, background 0.15s; }
        .gmail-row:hover { box-shadow: inset 1px 0 0 #dadce0, inset -1px 0 0 #dadce0, 0 1px 3px rgba(60,64,67,0.18); z-index: 2; }
        .gmail-btn-primary { background: #0b57d0; color: #ffffff; border-radius: 9999px; font-weight: 500; transition: background 0.15s, box-shadow 0.15s; }
        .gmail-btn-primary:hover { background: #0842a0; box-shadow: 0 1px 3px rgba(11,87,208,0.35); }
        .gmail-btn-ghost { background: #ffffff; color: #444746; border: 1px solid #dadce0; border-radius: 9999px; font-weight: 500; transition: background 0.15s; }
        .gmail-btn-ghost:hover { background: #edf2fa; color: #1f1f1f; }

        /* Google Calendar Authentic Surface */
        .app-gcal { background: #ffffff; color: #3c4043; }
        .gcal-create-btn { background: #ffffff; color: #3c4043; border: 1px solid #dadce0; border-radius: 9999px; box-shadow: 0 1px 3px rgba(60,64,67,0.25); font-weight: 500; transition: all 0.15s; }
        .gcal-create-btn:hover { background: #f6fafe; box-shadow: 0 2px 6px rgba(60,64,67,0.3); }
        .gcal-day-cell { width: 28px; height: 28px; display: inline-flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 9999px; font-size: 11px; position: relative; }
        .gcal-day-today { background: #1a73e8; color: #ffffff !important; font-weight: 600; }

        /* YouTube Studio Authentic Light Surface */
        .app-ytstudio { background: #f9f9f9; color: #0f0f0f; }
        .yt-light-card { background: #ffffff; border: 1px solid #e5e5e5; border-radius: 12px; }
        .yt-btn-red { background: #cc0000; color: #ffffff; border-radius: 9999px; font-weight: 600; transition: background 0.15s; }
        .yt-btn-red:hover { background: #a80000; }

        /* Jira / Linear Light Surface (DevTasks) */
        .app-jira { background: #f4f5f7; color: #172b4d; }
        .jira-card { background: #ffffff; border: 1px solid #dfe1e6; border-radius: 8px; box-shadow: 0 1px 2px rgba(9,30,66,0.06); transition: border-color 0.15s, box-shadow 0.15s; }
        .jira-card:hover { border-color: #b3d4ff; box-shadow: 0 2px 8px rgba(9,30,66,0.1); }
        .jira-btn-primary { background: #0052cc; color: #ffffff; border-radius: 6px; font-weight: 600; transition: background 0.15s; }
        .jira-btn-primary:hover { background: #0747a6; }

        /* Todoist Authentic Light Surface (Task Protocols) */
        .app-todoist { background: #ffffff; color: #202020; }
        .todoist-btn { background: #dc4c3e; color: #ffffff; border-radius: 8px; font-weight: 600; transition: background 0.15s; }
        .todoist-btn:hover { background: #c53727; }

        /* Notion Authentic Warm Paper Light Surface (Memory Vault) */
        .app-notion { background: #ffffff; color: #37352f; }
        .notion-card { background: #ffffff; border: 1px solid #e9e9e7; border-radius: 10px; transition: box-shadow 0.15s, border-color 0.15s; }
        .notion-card:hover { border-color: #d3d1cb; box-shadow: 0 2px 8px rgba(15,15,15,0.06); }
        .notion-pinned { background: #fffdf5; border-color: #f3d57c; }

        /* macOS / iOS Clean Light Settings & Alerts */
        .app-settings { background: #f5f5f7; color: #1d1d1f; }
        .settings-card { background: #ffffff; border: 1px solid #e5e5ea; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .settings-btn-primary { background: #0071e3; color: #ffffff; border-radius: 8px; font-weight: 600; transition: background 0.15s; }
        .settings-btn-primary:hover { background: #005bb5; }

        /* =====================================================================
           ELEGANT BORDERED DATA TABLES + FRAMER-MOTION SPRING SYSTEM
           ===================================================================== */
        :root {
            --fm-spring: cubic-bezier(0.22, 1, 0.36, 1);
            --fm-bounce: cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes fmFadeUp {
            from { opacity: 0; transform: translateY(14px) scale(0.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fmSlideIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes fmPopIn {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .tab-panel.active { animation: fmFadeUp 0.38s var(--fm-spring) both; }
        .fm-card {
            animation: fmFadeUp 0.42s var(--fm-spring) both;
            transition: transform 0.28s var(--fm-spring), box-shadow 0.28s var(--fm-spring), border-color 0.22s ease;
        }
        .fm-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px -10px rgba(15, 23, 42, 0.14), 0 4px 10px -4px rgba(15, 23, 42, 0.06);
        }
        .fm-row {
            animation: fmSlideIn 0.32s var(--fm-spring) both;
            animation-delay: calc(var(--row-i, 0) * 26ms);
        }
        .fm-modal-box {
            animation: fmPopIn 0.36s var(--fm-bounce) both;
        }
        @media (prefers-reduced-motion: reduce) {
            .tab-panel.active, .fm-card, .fm-row, .fm-modal-box { animation: none !important; transition: none !important; }
        }

        /* Crisp Classy Bordered Data Table System */
        .q-table-wrap {
            width: 100%;
            overflow-x: auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 4px 14px -6px rgba(15, 23, 42, 0.06);
        }
        .q-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            line-height: 1.45;
            font-variant-numeric: tabular-nums;
            color: #1e293b;
        }
        .q-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            padding: 11px 13px;
            border-bottom: 1.5px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 2;
        }
        .q-table thead th:last-child { border-right: none; }
        .q-table tbody td {
            padding: 11px 13px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .q-table tbody td:last-child { border-right: none; }
        .q-table tbody tr:last-child td { border-bottom: none; }
        .q-table tbody tr:nth-child(even) { background-color: #fafbfc; }
        .q-table tbody tr.q-row-data { transition: background-color 0.16s ease; }
        .q-table tbody tr.q-row-data:hover { background-color: #eff6ff !important; }
        .q-table tbody tr.q-row-expand td { background-color: #f8fafc; padding: 14px 16px; }
        .q-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            position: relative;
        }
        .q-kpi-card::before {
            display: none;
        }
        .q-chart-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .q-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 9999px;
            font-size: 10.5px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        /* =====================================================================
           NATIVE SHELL MODE (Active on ALL tabs except Neural Command)
           - Hides right AI Robot panel (#qubit-side-panel) & dark HUD background
           - Transforms Top Header & Left Sidebar into crisp Light Mode Native Chrome
           ===================================================================== */
        body.native-shell {
            background: #f8f9fa !important;
            background-image: none !important;
            color: #1f2937 !important;
            font-family: 'Inter', 'Roboto', system-ui, -apple-system, sans-serif;
        }
        body.native-shell #qubit-ironman-bg,
        body.native-shell .scanlines,
        body.native-shell #qubit-side-panel {
            display: none !important;
        }

        /* Clean Flat Solid Top Header (Linear / Vercel style — NO gradients or neon glow) */
        body.native-shell #qubit-top-header {
            background: #111318 !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border-bottom: 1px solid #22262e !important;
            box-shadow: none !important;
        }
        body.native-shell #qubit-top-header .gold-text-grad {
            background: none !important;
            -webkit-text-fill-color: #f3f4f6 !important;
            color: #f3f4f6 !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            letter-spacing: 0.04em !important;
        }
        body.native-shell #qubit-top-header .header-subline {
            color: #8b949e !important;
            font-family: 'Inter', system-ui, sans-serif !important;
        }
        body.native-shell #qubit-top-header #sidebar-model {
            color: #d1d5db !important;
            font-weight: 500;
        }
        /* Minimal flat inline status indicators — no pill boxes, no borders, no glow */
        body.native-shell #qubit-top-header .header-status-pill {
            background: transparent !important;
            border: none !important;
            padding-left: 6px !important;
            padding-right: 6px !important;
            color: #9ca3af !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            font-size: 11px !important;
        }
        body.native-shell #qubit-top-header .header-status-pill span:first-child {
            box-shadow: none !important;
            width: 6px !important;
            height: 6px !important;
        }
        body.native-shell #qubit-top-header .header-status-pill .pill-label {
            color: #8b949e !important;
            font-weight: 500;
        }
        body.native-shell #qubit-top-header .header-status-pill .pill-ok {
            color: #d1d5db !important;
            font-weight: 500;
        }
        body.native-shell #qubit-top-header .header-status-pill .pill-warn {
            color: #d1d5db !important;
            font-weight: 500;
        }
        /* Flat restrained toolbar controls — no rainbow borders or glows */
        body.native-shell #qubit-top-header .header-ctrl-btn {
            background: #1b1f27 !important;
            border: 1px solid #2b313c !important;
            border-radius: 6px !important;
            color: #d1d5db !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 500;
            box-shadow: none !important;
        }
        body.native-shell #qubit-top-header .header-ctrl-btn:hover {
            background: #252b36 !important;
            border-color: #3b4252 !important;
            color: #ffffff !important;
        }
        body.native-shell #qubit-top-header .header-exit-btn {
            background: #1b1f27 !important;
            border: 1px solid #2b313c !important;
            border-radius: 6px !important;
            color: #d1d5db !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 500;
        }
        body.native-shell #qubit-top-header .header-exit-btn:hover {
            background: #2a1d20 !important;
            border-color: #5b3036 !important;
            color: #fca5a5 !important;
        }
        body.native-shell #qubit-top-header .header-clock-wrap {
            border-left-color: #22262e !important;
        }
        body.native-shell #qubit-top-header #hud-time {
            color: #f3f4f6 !important;
        }
        body.native-shell #qubit-top-header #hud-date {
            color: #8b949e !important;
        }

        /* Active Page Label clean neutral inside Native Shell */
        body.native-shell #header-active-app-label {
            color: #e5e7eb !important;
        }
        body.native-shell #sys-status-menu {
            background: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
            box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.18), 0 4px 10px -4px rgba(15, 23, 42, 0.08) !important;
        }
        body.native-shell #sys-status-menu .sys-row:hover { background: #f8fafc !important; }
        body.native-shell #sys-status-menu .sys-title { color: #64748b !important; border-color: #e2e8f0 !important; }
        body.native-shell #sys-status-menu .sys-name { color: #1e293b !important; }
        body.native-shell.qubit-dark #sys-status-menu {
            background: #161a22 !important;
            border-color: #2b313c !important;
            color: #e5e7eb !important;
            box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.55) !important;
        }
        body.native-shell.qubit-dark #sys-status-menu .sys-row:hover { background: #1f242d !important; }
        body.native-shell.qubit-dark #sys-status-menu .sys-title { color: #8b949e !important; border-color: #262b35 !important; }
        body.native-shell.qubit-dark #sys-status-menu .sys-name { color: #cbd5e1 !important; }

        /* Clean Flat Solid Left Sidebar (NO gradients, NO colored rainbow pills) */
        body.native-shell #qubit-left-sidebar {
            background: #111318 !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border-color: #22262e !important;
            box-shadow: none !important;
        }
        body.native-shell #qubit-left-sidebar .sidebar-section-title {
            color: #6b7280 !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 600;
            letter-spacing: 0.08em !important;
        }
        body.native-shell #qubit-left-sidebar .nav-btn {
            color: #9ca3af !important;
            border-radius: 7px !important;
            border: 1px solid transparent !important;
            font-family: 'Inter', system-ui, sans-serif !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            letter-spacing: 0.01em !important;
            text-shadow: none !important;
            background: transparent !important;
        }
        body.native-shell #qubit-left-sidebar .nav-btn:hover {
            background: #1b1f27 !important;
            color: #f3f4f6 !important;
        }
        body.native-shell #qubit-left-sidebar .nav-btn[data-tab="chat"] {
            background: #1b1f27 !important;
            color: #f3f4f6 !important;
            border: 1px solid #2b313c !important;
            margin-bottom: 6px;
        }
        body.native-shell #qubit-left-sidebar .nav-btn[data-tab="chat"]:hover {
            background: #252b36 !important;
            color: #ffffff !important;
        }
        body.native-shell #qubit-left-sidebar .nav-btn.active {
            background: #222731 !important;
            color: #ffffff !important;
            border: 1px solid #303746 !important;
            font-weight: 600 !important;
            text-shadow: none !important;
        }
        body.native-shell #qubit-left-sidebar .nav-badge {
            background: #1f242d !important;
            border: 1px solid #2d3340 !important;
            color: #d1d5db !important;
            border-radius: 9999px !important;
            font-weight: 600;
        }
        body.native-shell #qubit-left-sidebar .sidebar-footer {
            background: #0d0f14 !important;
            border-top-color: #22262e !important;
            color: #8b949e !important;
        }
        body.native-shell #qubit-left-sidebar .sidebar-footer #stat-approvals,
        body.native-shell #qubit-left-sidebar .sidebar-footer #stat-completed {
            color: #f3f4f6 !important;
            font-weight: 600;
        }

        /* =====================================================================
           CLASSY OBSIDIAN DARK MODE (Toggleable via 🌙 Dark / ☀️ Light button)
           Works across ALL tabs, bordered tables, KPI cards, charts & modals!
           ===================================================================== */
        body.native-shell.qubit-dark {
            background: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark #qubit-top-header {
            background: #111318 !important;
            border-bottom-color: #22262e !important;
            box-shadow: none !important;
        }
        body.native-shell.qubit-dark #qubit-top-header .gold-text-grad {
            -webkit-text-fill-color: #f3f4f6 !important;
            color: #f3f4f6 !important;
        }
        body.native-shell.qubit-dark #qubit-top-header .header-subline { color: #8b949e !important; }
        body.native-shell.qubit-dark #qubit-top-header #sidebar-model { color: #d1d5db !important; }
        body.native-shell.qubit-dark #qubit-top-header .header-status-pill {
            background: transparent !important;
            border: none !important;
            color: #9ca3af !important;
        }
        body.native-shell.qubit-dark #qubit-top-header .header-status-pill .pill-label { color: #8b949e !important; }
        body.native-shell.qubit-dark #qubit-top-header .header-ctrl-btn {
            background: #1b1f27 !important;
            border-color: #2b313c !important;
            color: #d1d5db !important;
        }
        body.native-shell.qubit-dark #qubit-top-header .header-ctrl-btn:hover {
            background: #252b36 !important;
            color: #ffffff !important;
        }
        body.native-shell.qubit-dark #qubit-top-header .header-clock-wrap { border-left-color: #22262e !important; }
        body.native-shell.qubit-dark #qubit-top-header #hud-time { color: #f3f4f6 !important; }
        body.native-shell.qubit-dark #qubit-top-header #hud-date { color: #8b949e !important; }
        body.native-shell.qubit-dark #qubit-top-header .header-exit-btn {
            background: #1b1f27 !important;
            border-color: #2b313c !important;
            color: #d1d5db !important;
        }

        body.native-shell.qubit-dark #qubit-left-sidebar {
            background: #111318 !important;
            border-color: #22262e !important;
        }
        body.native-shell.qubit-dark #qubit-left-sidebar .sidebar-section-title { color: #6b7280 !important; }
        body.native-shell.qubit-dark #qubit-left-sidebar .nav-btn { color: #9ca3af !important; }
        body.native-shell.qubit-dark #qubit-left-sidebar .nav-btn:hover {
            background: #1b1f27 !important;
            color: #ffffff !important;
        }
        body.native-shell.qubit-dark #qubit-left-sidebar .nav-btn.active {
            background: #222731 !important;
            color: #ffffff !important;
            border-color: #303746 !important;
        }
        body.native-shell.qubit-dark #qubit-left-sidebar .nav-badge {
            background: #1e293b !important;
            border-color: #475569 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark #qubit-left-sidebar .sidebar-footer {
            background: #0b1120 !important;
            border-top-color: #1e293b !important;
            color: #94a3b8 !important;
        }
        body.native-shell.qubit-dark #qubit-left-sidebar .sidebar-footer #stat-approvals,
        body.native-shell.qubit-dark #qubit-left-sidebar .sidebar-footer #stat-completed {
            color: #f8fafc !important;
        }

        /* Dark Mode Surfaces across all Native App Tabs */
        body.native-shell.qubit-dark .native-app,
        body.native-shell.qubit-dark .native-app ::-webkit-scrollbar-track {
            background: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark .native-app ::-webkit-scrollbar-thumb {
            background: #334155 !important;
        }
        body.native-shell.qubit-dark .native-app .bg-white,
        body.native-shell.qubit-dark .settings-card,
        body.native-shell.qubit-dark .jira-card,
        body.native-shell.qubit-dark .yt-light-card,
        body.native-shell.qubit-dark .notion-card,
        body.native-shell.qubit-dark .q-kpi-card,
        body.native-shell.qubit-dark .q-chart-card,
        body.native-shell.qubit-dark #tab-analytics .yt-card,
        body.native-shell.qubit-dark #tab-analytics .fb-card,
        body.native-shell.qubit-dark #tab-analytics .fb-kpi,
        body.native-shell.qubit-dark #tab-analytics .studio-bar,
        body.native-shell.qubit-dark #morning-briefing-modal > div {
            background: #111827 !important;
            background-image: none !important;
            border-color: #283548 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark .native-app .bg-\[\#f4f5f7\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f5f5f7\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f6f8fc\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f8f9fa\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f9f9f9\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f0f2f5\],
        body.native-shell.qubit-dark .native-app .bg-\[\#fafafa\],
        body.native-shell.qubit-dark .native-app .bg-\[\#fbfbfa\],
        body.native-shell.qubit-dark .native-app .bg-\[\#fafbfc\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .analytics-scroll-body,
        body.native-shell.qubit-dark #tab-analytics .yt-surface,
        body.native-shell.qubit-dark #tab-analytics .fb-surface {
            background: #0b1120 !important;
        }
        body.native-shell.qubit-dark .native-app .gmail-search,
        body.native-shell.qubit-dark .native-app .bg-\[\#f1f1ef\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f2f2f7\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f2f4f7\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f3f4f6\],
        body.native-shell.qubit-dark .native-app .bg-\[\#f7f6f3\] {
            background: #1e293b !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark .native-app .gmail-btn-ghost,
        body.native-shell.qubit-dark .native-app .gcal-create-btn,
        body.native-shell.qubit-dark #tab-analytics .studio-pill {
            background: #1e293b !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark .native-app .border-\[\#e5e5ea\],
        body.native-shell.qubit-dark .native-app .border-\[\#e5e7eb\],
        body.native-shell.qubit-dark .native-app .border-\[\#dfe1e6\],
        body.native-shell.qubit-dark .native-app .border-\[\#dadce0\],
        body.native-shell.qubit-dark .native-app .border-\[\#cbd5e1\],
        body.native-shell.qubit-dark .native-app .border-\[\#e1e3e1\],
        body.native-shell.qubit-dark .native-app .border-\[\#e9e9e7\],
        body.native-shell.qubit-dark .native-app .border-\[\#eeeeee\],
        body.native-shell.qubit-dark .native-app .border-\[\#e5e5e5\],
        body.native-shell.qubit-dark .native-app .border-\[\#eceff1\],
        body.native-shell.qubit-dark .native-app .border-\[\#ececf2\],
        body.native-shell.qubit-dark .native-app .border-\[\#f0f0f5\] {
            border-color: #283548 !important;
        }

        /* Dark Mode Text High Contrast */
        body.native-shell.qubit-dark .native-app .text-\[\#0f172a\],
        body.native-shell.qubit-dark .native-app .text-\[\#111827\],
        body.native-shell.qubit-dark .native-app .text-\[\#1d1d1f\],
        body.native-shell.qubit-dark .native-app .text-\[\#172b4d\],
        body.native-shell.qubit-dark .native-app .text-\[\#202124\],
        body.native-shell.qubit-dark .native-app .text-\[\#202020\],
        body.native-shell.qubit-dark .native-app .text-\[\#37352f\],
        body.native-shell.qubit-dark .native-app .text-\[\#0f0f0f\],
        body.native-shell.qubit-dark #morning-briefing-modal .text-\[\#111827\],
        body.native-shell.qubit-dark #morning-briefing-modal .text-\[\#1d1d1f\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white {
            color: #f1f5f9 !important;
        }
        body.native-shell.qubit-dark .native-app .text-\[\#334155\],
        body.native-shell.qubit-dark .native-app .text-\[\#3c4043\],
        body.native-shell.qubit-dark .native-app .text-\[\#42526e\],
        body.native-shell.qubit-dark .native-app .text-\[\#444746\],
        body.native-shell.qubit-dark .native-app .text-\[\#475569\],
        body.native-shell.qubit-dark .native-app .text-\[\#515154\],
        body.native-shell.qubit-dark .native-app .text-\[\#55534e\],
        body.native-shell.qubit-dark .native-app .text-\[\#5e6c84\],
        body.native-shell.qubit-dark .native-app .text-\[\#5f6368\],
        body.native-shell.qubit-dark .native-app .text-\[\#606060\],
        body.native-shell.qubit-dark .native-app .text-\[\#64748b\],
        body.native-shell.qubit-dark .native-app .text-\[\#666666\],
        body.native-shell.qubit-dark .native-app .text-\[\#6e6e73\],
        body.native-shell.qubit-dark .native-app .text-\[\#787774\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white\/90,
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white\/85,
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white\/80,
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white\/70,
        body.native-shell.qubit-dark #tab-analytics.app-social-light .text-white\/60 {
            color: #94a3b8 !important;
        }
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#161616\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#181818\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#1c1c1c\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#1c1e21\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#242526\],
        body.native-shell.qubit-dark #tab-analytics.app-social-light .bg-\[\#212121\] {
            background: #1e293b !important;
            border-color: #334155 !important;
        }
        body.native-shell.qubit-dark #tab-analytics.app-social-light .yt-metric-card {
            background: #1e293b !important;
            border-color: #334155 !important;
        }
        body.native-shell.qubit-dark #tab-analytics.app-social-light .yt-metric-card.active {
            background: #0f172a !important;
        }

        /* Dark Mode Crisp Bordered Tables */
        body.native-shell.qubit-dark .q-table-wrap,
        body.qubit-dark #morning-briefing-modal .q-table-wrap {
            background: #111827 !important;
            border-color: #334155 !important;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.35) !important;
        }
        body.native-shell.qubit-dark .q-table,
        body.qubit-dark #morning-briefing-modal .q-table {
            color: #e2e8f0 !important;
        }
        body.native-shell.qubit-dark .q-table thead th,
        body.qubit-dark #morning-briefing-modal .q-table thead th {
            background: #1a1f28 !important;
            color: #cbd5e1 !important;
            border-bottom-color: #334155 !important;
            border-right-color: #283548 !important;
        }
        body.native-shell.qubit-dark .q-table tbody td,
        body.qubit-dark #morning-briefing-modal .q-table tbody td {
            border-bottom-color: #1e293b !important;
            border-right-color: #1e293b !important;
        }
        body.native-shell.qubit-dark .q-table tbody tr:nth-child(even) { background-color: #0f172a !important; }
        body.native-shell.qubit-dark .q-table tbody tr.q-row-data:hover { background-color: #1e293b !important; }
        body.native-shell.qubit-dark .q-table tbody tr.q-row-expand td { background-color: #0b1120 !important; }
        body.qubit-dark #morning-briefing-modal .bg-\[\#f8f9fa\] {
            background: #0f172a !important;
            border-color: #334155 !important;
        }
        body.qubit-dark #morning-briefing-modal #mb-summary-text { color: #cbd5e1 !important; }

        /* Dark Mode Inputs & Selects */
        body.native-shell.qubit-dark .native-input,
        body.native-shell.qubit-dark .native-app select,
        body.native-shell.qubit-dark .native-app input:not([type="checkbox"]):not([type="file"]),
        body.native-shell.qubit-dark .native-app textarea {
            background: #0b1120 !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }
        body.native-shell.qubit-dark .native-input::placeholder,
        body.native-shell.qubit-dark .native-app input::placeholder,
        body.native-shell.qubit-dark .native-app textarea::placeholder {
            color: #64748b !important;
        }
        body.native-shell.qubit-dark .native-app .bg-emerald-50\/40 {
            background: rgba(6, 78, 59, 0.25) !important;
            border-color: rgba(16, 185, 129, 0.4) !important;
        }
        body.native-shell.qubit-dark .native-app .text-emerald-800,
        body.native-shell.qubit-dark .native-app .text-emerald-900\/75 {
            color: #6ee7b7 !important;
        }
        body.native-shell.qubit-dark .native-app code {
            background: #0b1120 !important;
            border-color: #334155 !important;
            color: #93c5fd !important;
        }
        body.native-shell.qubit-dark .native-app .bg-blue-50\/30,
        body.native-shell.qubit-dark .native-app .bg-amber-50\/40 {
            background: rgba(30, 58, 138, 0.22) !important;
        }
    </style>
</head>
<body class="h-dvh-app overflow-hidden flex flex-col select-none md:select-auto relative">
    @include('partials.qubit-hud-bg')
    <div class="scanlines"></div>

    @php
        $connectedServicesCount = ($geminiConfigured ? 1 : 0) + ($googleConnected ? 1 : 0) + ($telegramConfigured ? 1 : 0) + ($devtaskConfigured ? 1 : 0);
    @endphp
    <!-- TOP HEADER: CLEAN 3-ZONE ORGANIZED BAR -->
    <header id="qubit-top-header" class="h-14 px-4 bg-[#0b0804]/75 backdrop-blur-md border-b border-[#d4af37]/40 flex items-center justify-between gap-4 shrink-0 z-30 shadow-[0_0_28px_rgba(212,175,55,0.14)] transition-colors duration-200">
        <!-- Zone 1: Brand + Active Module (Zero Truncation) -->
        <div class="flex items-center gap-3 shrink-0 min-w-0">
            <div class="flex items-center gap-2.5 md:w-[208px] shrink-0">
                <div class="relative w-7 h-7 flex items-center justify-center shrink-0">
                    <div class="qubit-ring-1 absolute inset-0 rounded-full border border-dashed border-[#f5d061]"></div>
                    <div class="w-3 h-3 rounded-full bg-gradient-to-br from-[#fff5cc] to-[#d4af37]"></div>
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="font-hud text-sm font-bold tracking-[0.2em] gold-text-grad whitespace-nowrap">Q.U.B.I.T.</div>
                    <div class="header-subline text-[10px] font-mono-hud text-amber-200/65 uppercase truncate">
                        <span id="sidebar-model" class="text-[#f5d061]">{{ $currentModelLabel }}</span>
                    </div>
                </div>
            </div>
            <span class="hidden sm:block h-5 w-px bg-[#2b313c] shrink-0"></span>
            <span id="header-active-app-label" class="hidden sm:inline text-xs font-medium text-amber-200/80 whitespace-nowrap">Neural Command</span>
        </div>

        <!-- Zone 2: Breathing Spacer -->
        <div class="flex-1 min-w-0"></div>

        <!-- Zone 3: Organized Right Toolbar -->
        <div class="flex items-center gap-2 shrink-0">
            <button id="talk-exit-btn" type="button" onclick="setTalkMode(false)" title="Exit Talk Mode"
                class="text-[11px] font-mono-hud px-2.5 py-1.5 border border-[#f5d061]/60 bg-[#f5d061]/15 text-[#ffe594] hover:bg-[#f5d061]/30 transition items-center gap-1.5 whitespace-nowrap">
                ✕ <span class="hidden sm:inline">Exit Talk</span>
            </button>

            <!-- Compact System Status Dropdown (Adaptive Light/Dark, Clean Vector Icons) -->
            <div class="talk-hide relative hidden lg:block">
                <button id="sys-status-btn" type="button" onclick="toggleSysStatusMenu(event)" title="View connected services"
                    class="header-ctrl-btn h-8 px-2.5 text-[11.5px] font-medium flex items-center gap-1.5 whitespace-nowrap transition">
                    <span class="w-1.5 h-1.5 rounded-full {{ $connectedServicesCount === 4 ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                    <span>{{ $connectedServicesCount }}/4 Connected</span>
                    <svg class="w-3 h-3 opacity-65" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="sys-status-menu" class="hidden absolute right-0 top-10 w-64 rounded-xl bg-[#161a22] border border-[#2b313c] shadow-xl p-1.5 z-50 text-xs text-[#e5e7eb]">
                    <div class="sys-title px-2.5 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#8b949e] border-b border-[#262b35] mb-1">System Connections</div>
                    <div class="sys-row flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-[#1f242d]">
                        <span class="sys-name flex items-center gap-2 font-medium text-[#cbd5e1]">
                            <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2"/></svg>
                            AI Core Engine
                        </span>
                        <span class="flex items-center gap-1.5 text-[11px] font-medium {{ $geminiConfigured ? 'text-emerald-600' : 'text-rose-500' }}"><span class="w-1.5 h-1.5 rounded-full {{ $geminiConfigured ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>{{ $geminiConfigured ? 'Online' : 'Offline' }}</span>
                    </div>
                    <div class="sys-row flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-[#1f242d]">
                        <span class="sys-name flex items-center gap-2 font-medium text-[#cbd5e1]">
                            <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            Google Workspace
                        </span>
                        <span class="flex items-center gap-1.5 text-[11px] font-medium {{ $googleConnected ? 'text-emerald-600' : 'text-amber-500' }}"><span class="w-1.5 h-1.5 rounded-full {{ $googleConnected ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>{{ $googleConnected ? 'Linked' : 'Standby' }}</span>
                    </div>
                    <div class="sys-row flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-[#1f242d]">
                        <span class="sys-name flex items-center gap-2 font-medium text-[#cbd5e1]">
                            <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                            Telegram Relay
                        </span>
                        <span class="flex items-center gap-1.5 text-[11px] font-medium {{ $telegramConfigured ? 'text-emerald-600' : 'text-slate-400' }}"><span class="w-1.5 h-1.5 rounded-full {{ $telegramConfigured ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $telegramConfigured ? 'Active' : 'Idle' }}</span>
                    </div>
                    <div class="sys-row flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-[#1f242d]">
                        <span class="sys-name flex items-center gap-2 font-medium text-[#cbd5e1]">
                            <svg class="w-3.5 h-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/></svg>
                            DevTask Portal
                        </span>
                        <span class="flex items-center gap-1.5 text-[11px] font-medium {{ $devtaskConfigured ? 'text-emerald-600' : 'text-slate-400' }}"><span class="w-1.5 h-1.5 rounded-full {{ $devtaskConfigured ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $devtaskConfigured ? 'Linked' : 'Idle' }}</span>
                    </div>
                </div>
            </div>

            <!-- AGY Runner Toggle (Clean Lucide Play/Pause Icon) -->
            <button id="agy-runner-btn" type="button" onclick="toggleAgyRunner()" title="Toggle 5-min Antigravity Plan Runner (OFF saves AI credits)"
                class="header-ctrl-btn talk-hide h-8 text-[11.5px] font-medium px-2.5 border transition flex items-center gap-1.5 whitespace-nowrap {{ $antigravityRunnerEnabled ? 'border-emerald-400/60 bg-emerald-950/50 text-emerald-300' : 'border-[#d4af37]/30 bg-[#0c0904]/80 text-amber-200/70' }}">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                <span id="agy-runner-label">{{ $antigravityRunnerEnabled ? 'AGY: ON' : 'AGY: OFF' }}</span>
            </button>

            <!-- Compact Vector Icon Action Group -->
            <div class="talk-hide flex items-center gap-1.5">
                <button id="talk-mode-btn" type="button" onclick="setTalkMode(true)" title="Focus Chat Mode"
                    class="header-ctrl-btn w-8 h-8 border flex items-center justify-center transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </button>
                <button id="pwa-install-btn" type="button" onclick="installQubitApp()" title="Install App"
                    class="header-ctrl-btn w-8 h-8 border flex items-center justify-center transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                </button>
                <button id="theme-toggle-btn" type="button" onclick="toggleUiTheme()" title="Toggle Dark / Light Mode"
                    class="header-ctrl-btn w-8 h-8 border flex items-center justify-center transition">
                    <span id="theme-toggle-icon" class="inline-flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    </span>
                    <span id="theme-toggle-label" class="sr-only">DARK</span>
                </button>
            </div>

            <button id="voice-toggle-btn" onclick="toggleVoiceReply()" title="Toggle Voice Reply"
                class="header-ctrl-btn w-8 h-8 border flex items-center justify-center transition">
                <span id="voice-toggle-icon" class="inline-flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" x2="16" y1="9" y2="15"/><line x1="16" x2="22" y1="9" y2="15"/></svg>
                </span>
                <span id="voice-toggle-label" class="sr-only">VOICE OFF</span>
            </button>

            <div class="header-clock-wrap talk-hide hidden md:block text-right font-mono-hud pl-3 pr-1 border-l border-[#22262e] whitespace-nowrap">
                <div id="hud-time" class="text-xs font-semibold leading-tight">00:00:00</div>
                <div id="hud-date" class="text-[10px] leading-tight">---</div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button title="Sign Out" class="header-exit-btn h-8 text-[11.5px] font-medium px-3 border transition whitespace-nowrap">
                    Exit
                </button>
            </form>
        </div>
    </header>

    <!-- BODY: LEFT TACTICAL RAIL + CENTER WORKSPACE + RIGHT QUBIT CORE HUD -->
    <div class="flex-1 flex flex-col md:flex-row min-h-0 overflow-hidden relative z-10">

        <!-- Left Navigation Rail -->
        <aside id="qubit-left-sidebar" class="talk-hide w-full md:w-56 bg-[#0a0804]/65 backdrop-blur-md border-b md:border-b-0 md:border-r border-[#d4af37]/30 flex md:flex-col shrink-0 z-10 transition-colors duration-200">
            <div class="sidebar-section-title hidden md:block px-4 pt-4 pb-2 text-[10px] font-mono-hud tracking-[0.22em] text-[#d4af37]/75 uppercase">
                // QUANTUM MODULES
            </div>

            <nav class="p-2 flex md:flex-col gap-1 overflow-x-auto md:overflow-visible flex-1">
                <button data-tab="chat" class="nav-btn active flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span>NEURAL COMMAND</span></span>
                </button>
                <button data-tab="devtasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 12h6M9 8h6M9 16h3"/></svg><span>DEV TASKS</span></span>
                    <span id="badge-devtasks" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#f5d061]/25 border border-[#f5d061]/60 text-[#ffe594]">0</span>
                </button>
                <button data-tab="tasks" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg><span>TASK PROTOCOLS</span></span>
                    <span id="badge-tasks" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#f5d061]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="emails" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg><span>COMMS / GMAIL</span></span>
                    <span id="badge-emails" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#d4af37]/60 text-amber-200">0</span>
                </button>
                <button data-tab="calendar" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg><span>CALENDAR &amp; BRIEF</span></span>
                </button>
                <button data-tab="memory" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg><span>MEMORY VAULT</span></span>
                    <span id="badge-memories" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#d4af37]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="brain" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5a3 3 0 1 0-5.997.125 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 1 0 12 18Z"/><path d="M12 5a3 3 0 1 1 5.997.125 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 1 1 12 18Z"/><path d="M12 5v13"/></svg><span>BRAIN</span></span>
                    <span id="badge-brain" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#d4af37]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="vision" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>QUBIT VISION</span></span>
                    <span id="badge-vision" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#d4af37]/20 border border-[#f5d061]/60 text-[#ffe28a]">0</span>
                </button>
                <button data-tab="yt-analytics" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="3"/><polygon points="10 9 15 12 10 15 10 9"/></svg><span>YOUTUBE STUDIO</span></span>
                </button>
                <button data-tab="fb-analytics" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg><span>FACEBOOK META</span></span>
                </button>
                <button data-tab="youtube" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg><span>UPLOAD STUDIO</span></span>
                    <span id="badge-youtube" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-rose-500/20 border border-rose-400/50 text-rose-300">0</span>
                </button>
                <button data-tab="notifications" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg><span>ALERT FEED</span></span>
                    <span id="badge-notifs" class="nav-badge hidden font-mono-hud text-[10px] px-1.5 py-0.5 bg-[#f5d061] text-[#0b0803] font-bold">0</span>
                </button>
                <button data-tab="settings" class="nav-btn flex items-center justify-between gap-2 px-3 py-2 text-sm font-medium tracking-wide text-amber-100/70 hover:bg-[#d4af37]/10 hover:text-[#ffe28a] whitespace-nowrap transition">
                    <span class="flex items-center gap-2.5"><svg class="w-4 h-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg><span>SYSTEM CONFIG</span></span>
                </button>
            </nav>

            <!-- Compact Diagnostics Footer (Desktop) -->
            <div class="sidebar-footer hidden md:block p-3 border-t border-[#d4af37]/20 font-mono-hud text-[10px] text-amber-200/70 space-y-1.5 bg-[#060503]/80">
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

            <!-- TAB 1B: AUTHENTIC JIRA / LINEAR LIGHT UI (DEV TASKS) -->
            <section id="tab-devtasks" class="tab-panel native-app app-jira flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-5 py-3 bg-white border-b border-[#dfe1e6] flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#0052cc] text-white inline-flex items-center justify-center font-bold text-sm shadow-sm">⌘</span>
                        <div>
                            <h2 class="text-base font-bold text-[#172b4d] leading-tight">DevTasks Board <span class="font-normal text-[#5e6c84]">· Fast IT Portal</span></h2>
                            <p class="text-[11px] text-[#5e6c84]">Live sync with <span class="text-[#0052cc] font-medium">{{ $devtaskUrl }}</span> — inspect issues, generate AI fix plans, and update status in 1 click.</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="syncDevTasks(true)" class="text-xs px-3 py-2 rounded-md border border-[#dfe1e6] bg-white hover:bg-[#f4f5f7] text-[#42526e] font-medium">
                            ↻ Sync + Completed
                        </button>
                        <button onclick="syncDevTasks(false)" class="text-xs px-4 py-2 jira-btn-primary">
                            ↻ Sync Active Tasks
                        </button>
                    </div>
                </div>

                <!-- Jira Status Filter Bar -->
                <div id="devtask-filters" class="px-5 py-2.5 border-b border-[#dfe1e6] bg-[#fafbfc] flex flex-wrap gap-2 shrink-0 text-xs font-medium">
                    <button onclick="setDevTaskFilter('active')" data-dt-filter="active" class="dt-filter-btn px-3 py-1 rounded-full border border-[#0052cc] bg-[#deebff] text-[#0052cc]">Active</button>
                    <button onclick="setDevTaskFilter('pending')" data-dt-filter="pending" class="dt-filter-btn px-3 py-1 rounded-full border border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]">Pending <span id="dt-cnt-pending"></span></button>
                    <button onclick="setDevTaskFilter('in_progress')" data-dt-filter="in_progress" class="dt-filter-btn px-3 py-1 rounded-full border border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]">In Progress <span id="dt-cnt-in_progress"></span></button>
                    <button onclick="setDevTaskFilter('on_hold')" data-dt-filter="on_hold" class="dt-filter-btn px-3 py-1 rounded-full border border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]">On Hold <span id="dt-cnt-on_hold"></span></button>
                    <button onclick="setDevTaskFilter('under_review')" data-dt-filter="under_review" class="dt-filter-btn px-3 py-1 rounded-full border border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]">Under Review <span id="dt-cnt-under_review"></span></button>
                    <button onclick="setDevTaskFilter('completed')" data-dt-filter="completed" class="dt-filter-btn px-3 py-1 rounded-full border border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]">Completed <span id="dt-cnt-completed"></span></button>
                </div>

                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5 bg-[#f4f5f7]">
                    <!-- DevTasks KPI & Interactive Charts -->
                    <div id="devtasks-kpis" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5"></div>
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                        <div class="lg:col-span-5 q-chart-card fm-card">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-xs font-bold text-[#172b4d] uppercase tracking-wider">Status Breakdown</h3>
                                <span class="text-[10px] text-[#64748b]">Live Chart</span>
                            </div>
                            <div class="relative h-48"><canvas id="chart-devtasks-status"></canvas></div>
                        </div>
                        <div class="lg:col-span-7 q-chart-card fm-card">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-xs font-bold text-[#172b4d] uppercase tracking-wider">Tasks by Type / Category</h3>
                                <span class="text-[10px] text-[#64748b]">Interactive Bar</span>
                            </div>
                            <div class="relative h-48"><canvas id="chart-devtasks-type"></canvas></div>
                        </div>
                    </div>
                    <div id="devtasks-list" class="w-full min-w-0"></div>
                </div>
            </section>

            <!-- TAB 2: AUTHENTIC TODOIST LIGHT UI (TASK PROTOCOLS & APPROVALS) -->
            <section id="tab-tasks" class="tab-panel native-app app-todoist flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-6 py-3.5 bg-white border-b border-[#eeeeee] flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#dc4c3e] text-white inline-flex items-center justify-center font-bold text-sm shadow-sm">✓</span>
                        <div>
                            <h2 class="text-base font-bold text-[#202020] leading-tight">Tasks &amp; Automations</h2>
                            <p class="text-[11px] text-[#666666]">24/7 Cloud Scheduler runs due reminders &amp; tasks automatically. Sensitive actions wait for your approval.</p>
                        </div>
                    </div>
                    <button onclick="runDueTasks()" class="text-xs px-4 py-2 todoist-btn">
                        ▶ Run Due Tasks
                    </button>
                </div>

                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5 bg-[#fafafa]">
                    <!-- Tasks KPI & Status Chart -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                        <div id="tasks-kpis" class="lg:col-span-7 grid grid-cols-2 gap-3.5"></div>
                        <div class="lg:col-span-5 q-chart-card fm-card">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-xs font-bold text-[#202020] uppercase tracking-wider">Task Status Chart</h3>
                                <span class="text-[10px] text-[#6b7280]">Live Graph</span>
                            </div>
                            <div class="relative h-36"><canvas id="chart-tasks-status"></canvas></div>
                        </div>
                    </div>

                    <form id="task-form" class="fm-card bg-white rounded-xl border border-[#cbd5e1] shadow-sm p-4 grid grid-cols-1 md:grid-cols-12 gap-2.5">
                        <input name="title" required placeholder="Add a task or reminder..." class="md:col-span-4 px-3 py-2 native-input text-sm">
                        <select name="type" class="md:col-span-2 px-3 py-2 native-input text-xs">
                            <option value="antigravity_plan">🤖 Antigravity Plan</option>
                            <option value="general">General</option>
                            <option value="reminder">Reminder</option>
                            <option value="email_check">Email Sync</option>
                            <option value="youtube_upload">YouTube</option>
                        </select>
                        <input name="scheduled_at" type="datetime-local" class="md:col-span-3 px-3 py-2 native-input text-xs">
                        <input name="description" placeholder="Notes / details..." class="md:col-span-2 px-3 py-2 native-input text-sm">
                        <button type="submit" class="md:col-span-1 px-3 py-2 todoist-btn text-xs">+ Add</button>
                    </form>

                    <div id="tasks-list" class="w-full min-w-0"></div>
                </div>
            </section>

            <!-- TAB 3: AUTHENTIC GMAIL UI -->
            <section id="tab-emails" class="tab-panel native-app app-gmail flex-1 flex-col min-h-0 overflow-hidden">
                <!-- Authentic Gmail Top Bar -->
                <div class="px-5 py-2.5 bg-[#f6f8fc] border-b border-[#e1e3e1] flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="w-8 h-8 rounded-lg bg-white border border-[#e1e3e1] shadow-sm inline-flex items-center justify-center font-bold text-lg" style="color:#ea4335;">M</span>
                            <span class="text-xl font-medium text-[#444746] tracking-tight">Gmail</span>
                        </div>
                        <div class="gmail-search hidden sm:flex items-center gap-2 px-4 py-1.5 w-64 md:w-80">
                            <span class="text-[#5f6368] text-sm">🔍</span>
                            <input id="gmail-search-input" type="search" oninput="renderEmails()" placeholder="Search mail..." class="bg-transparent w-full text-sm text-[#202124] placeholder:text-[#5f6368] focus:outline-none">
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="simulateEmail()" class="text-xs px-3.5 py-2 gmail-btn-ghost">
                            + Test Email
                        </button>
                        <button onclick="syncGmail()" class="text-xs px-4 py-2 gmail-btn-primary flex items-center gap-1.5">
                            <span>↻</span> Sync Inbox
                        </button>
                    </div>
                </div>

                <!-- Gmail Body with Left Mini Rail + White Inbox Surface -->
                <div class="flex-1 flex min-h-0 overflow-hidden">
                    <div class="hidden md:flex w-48 bg-[#f6f8fc] p-3 flex-col gap-1 shrink-0 text-[13px]">
                        <button type="button" onclick="syncGmail()" class="mb-3 px-4 py-3 rounded-2xl bg-[#c2e7ff] hover:shadow-md text-[#001d35] font-medium flex items-center gap-2.5 transition">
                            <span>✎</span> <span>Refresh Mail</span>
                        </button>
                        <div class="px-3.5 py-2 rounded-full bg-[#d3e3fd] text-[#041e49] font-semibold flex items-center justify-between">
                            <span>📥 Inbox</span>
                            <span id="gmail-inbox-count" class="text-xs">0</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-full text-[#444746] hover:bg-[#eaf1fb] flex items-center gap-2.5 cursor-default">
                            <span>✨</span> <span>AI Drafts Ready</span>
                        </div>
                        <div class="px-3.5 py-2 rounded-full text-[#444746] hover:bg-[#eaf1fb] flex items-center gap-2.5 cursor-default">
                            <span>📨</span> <span>Replied</span>
                        </div>
                    </div>
                    <div class="flex-1 w-full min-w-0 overflow-y-auto p-4 space-y-4 bg-[#f6f8fc]">
                        <div id="emails-kpis" class="grid grid-cols-2 md:grid-cols-4 gap-3"></div>
                        <div id="emails-list" class="w-full min-w-0"></div>
                    </div>
                </div>
            </section>

            <!-- TAB 4: AUTHENTIC YOUTUBE STUDIO UPLOAD UI -->
            <section id="tab-youtube" class="tab-panel native-app app-ytstudio flex-1 flex-col min-h-0 overflow-hidden">
                <!-- Authentic YouTube Studio Light Header -->
                <div class="px-6 py-3 bg-white border-b border-[#e5e5e5] flex flex-wrap items-center justify-between gap-3 shrink-0 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-6 rounded-md bg-[#ff0000] text-white inline-flex items-center justify-center text-xs font-bold shadow-sm">▶</span>
                        <div>
                            <h2 class="text-base font-bold text-[#0f0f0f] leading-tight">YouTube Studio <span class="font-normal text-[#606060]">· Content &amp; Cross-Post</span></h2>
                            <p class="text-[11px] text-[#606060]">Generate high-CTR SEO metadata and upload/schedule to YouTube &amp; Facebook Page.</p>
                        </div>
                    </div>
                    <span class="text-xs font-medium px-3 py-1 rounded-full bg-[#f2f2f2] text-[#606060] border border-[#e5e5e5]">Studio Creator Mode</span>
                </div>

                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 grid grid-cols-1 lg:grid-cols-12 content-start gap-5 bg-[#f9f9f9]">
                    <div class="lg:col-span-5 space-y-4">
                        <div class="yt-light-card p-4 space-y-2.5">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#0f0f0f]">
                                <span class="text-[#cc0000]">✨</span> AI Title, Tags &amp; Description Generator
                            </div>
                            <div class="flex gap-2">
                                <input id="yt-topic" type="text" placeholder="Enter video topic (e.g. Build QUBIT Personal AI)" class="flex-1 px-3 py-2 native-input text-xs">
                                <button type="button" onclick="generateYoutubeSeo()" id="yt-seo-btn" class="px-4 py-2 yt-btn-red text-xs shrink-0">Generate SEO</button>
                            </div>
                        </div>

                        <form id="youtube-form" class="yt-light-card p-5 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-[#ececec] pb-2.5">
                                <span class="text-sm font-bold text-[#0f0f0f]">Upload &amp; Schedule Video</span>
                                <span class="text-[11px] text-[#065fd4] font-medium">YouTube + Facebook</span>
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Title (required)</label>
                                <input id="yt-title" name="title" required maxlength="100" placeholder="Add a title that describes your video" class="w-full px-3 py-2 native-input text-sm">
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Description</label>
                                <textarea id="yt-desc" name="description" rows="3" placeholder="Tell viewers about your video &amp; hashtags..." class="w-full px-3 py-2 native-input text-sm"></textarea>
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Facebook Page Caption (optional)</label>
                                <textarea id="yt-fb-caption" name="facebook_caption" rows="2" placeholder="Defaults to YouTube description if left blank" class="w-full px-3 py-2 native-input text-sm"></textarea>
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Tags</label>
                                <input id="yt-tags" name="tags" placeholder="tag1, tag2, tag3" class="w-full px-3 py-2 native-input text-sm">
                            </div>

                            <div class="flex items-center gap-5 px-3.5 py-2.5 rounded-lg bg-[#f9f9f9] border border-[#e5e5e5]">
                                <span class="text-xs font-semibold text-[#606060]">Publish to:</span>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-[#0f0f0f] cursor-pointer">
                                    <input type="checkbox" name="platforms[]" value="youtube" checked class="accent-[#cc0000]"> YouTube
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-[#0f0f0f] cursor-pointer">
                                    <input type="checkbox" name="platforms[]" value="facebook" checked class="accent-[#1877f2]"> Facebook Page
                                </label>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-medium text-[#606060] block mb-1">Visibility</label>
                                    <select name="privacy_status" class="w-full px-3 py-2 native-input text-sm">
                                        <option value="private">Private (Safe)</option>
                                        <option value="unlisted">Unlisted</option>
                                        <option value="public">Public</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[11px] font-medium text-[#606060] block mb-1">Media Source</label>
                                    <select id="yt-source" name="video_source" onchange="toggleYtSource()" class="w-full px-3 py-2 native-input text-sm">
                                        <option value="google_drive">Google Drive File ID (24/7)</option>
                                        <option value="local">Local Video File</option>
                                    </select>
                                </div>
                            </div>

                            <div id="yt-drive-wrap">
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Google Drive File ID</label>
                                <input name="drive_file_id" placeholder="e.g. 1AbCdEfGhIjKlMnOpQrStUvWxYz" class="w-full px-3 py-2 native-input text-sm font-mono">
                            </div>

                            <div id="yt-file-wrap" class="hidden">
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Video File (.mp4 / .mov)</label>
                                <input type="file" name="video_file" accept="video/*" class="w-full text-xs text-[#0f0f0f] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border file:border-[#dadce0] file:bg-[#f2f2f2] file:text-[#0f0f0f] file:font-medium">
                            </div>

                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Custom Thumbnail (.jpg / .png — optional)</label>
                                <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-[#0f0f0f] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border file:border-[#dadce0] file:bg-[#f2f2f2] file:text-[#0f0f0f] file:font-medium">
                            </div>

                            <div>
                                <label class="text-[11px] font-medium text-[#606060] block mb-1">Schedule Date &amp; Time (optional)</label>
                                <input type="datetime-local" name="scheduled_at" class="w-full px-3 py-2 native-input text-xs">
                            </div>

                            <button type="submit" class="w-full py-2.5 yt-btn-red text-xs tracking-wide uppercase">
                                + Add to Upload Queue
                            </button>
                        </form>
                    </div>

                    <div class="lg:col-span-7 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-sm font-bold text-[#0f0f0f]">Channel Content Queue</div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="setUploadQueueFilter('all')" data-uq-filter="all" class="uq-filter-btn px-2.5 py-1 rounded-full text-[11px] font-semibold border border-[#0f0f0f] bg-[#0f0f0f] text-white">All</button>
                                <button type="button" onclick="setUploadQueueFilter('youtube')" data-uq-filter="youtube" class="uq-filter-btn px-2.5 py-1 rounded-full text-[11px] font-semibold border border-[#e5e5e5] bg-white text-[#cc0000] hover:bg-red-50">▶ YouTube</button>
                                <button type="button" onclick="setUploadQueueFilter('facebook')" data-uq-filter="facebook" class="uq-filter-btn px-2.5 py-1 rounded-full text-[11px] font-semibold border border-[#e5e5e5] bg-white text-[#1877f2] hover:bg-blue-50">f Facebook</button>
                            </div>
                        </div>
                        <div id="youtube-list" class="space-y-3"></div>
                    </div>
                </div>
            </section>

            <!-- TAB 4C: SOCIAL ANALYTICS (AUTHENTIC LIGHT YOUTUBE STUDIO + FACEBOOK META PROFESSIONAL DASHBOARD) -->
            <section id="tab-analytics" class="tab-panel native-app app-social-light flex-1 flex-col min-h-0 overflow-hidden bg-[#f0f2f5]">
                <style>
                    /* Authentic Light Mode YouTube Studio & Facebook Meta Business Suite */
                    #tab-analytics.app-social-light { background: #f0f2f5; color: #1c1e21; }
                    #tab-analytics.app-social-light .studio-bar { background: #ffffff !important; border-bottom: 1px solid #e4e6eb !important; }
                    #tab-analytics .studio-pill { transition: all .15s ease; border: 1px solid #dadce0; background: #ffffff; color: #4b5563; }
                    #tab-analytics .studio-pill:hover { background: #f2f4f7; color: #111827; }
                    #tab-analytics .studio-pill.active[data-mode="overview"] { background: #eef2ff; border-color: #4f46e5; color: #3730a3; }
                    #tab-analytics .studio-pill.active[data-mode="youtube"] { background: #fee2e2; border-color: #cc0000; color: #cc0000; }
                    #tab-analytics .studio-pill.active[data-mode="facebook"] { background: #e7f3ff; border-color: #1877f2; color: #1877f2; }
                    #tab-analytics .studio-pill.active[data-mode="archive"] { background: #ecfdf5; border-color: #059669; color: #047857; }

                    #tab-analytics .yt-surface { background: #f9f9f9; font-family: 'Roboto', 'Inter', system-ui, sans-serif; color: #0f0f0f; }
                    #tab-analytics .yt-card { background: #ffffff; border: 1px solid #e5e5e5; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
                    #tab-analytics .yt-subtab { padding: 10px 4px; font-size: 13px; font-weight: 600; color: #606060; border-bottom: 2px solid transparent; transition: all .15s; }
                    #tab-analytics .yt-subtab:hover { color: #0f0f0f; }
                    #tab-analytics .yt-subtab.active { color: #0f0f0f; border-bottom-color: #0f0f0f; }
                    #tab-analytics .yt-metric-card { background: #f9f9f9; border: 1px solid #e5e5e5; border-top: 3px solid transparent; border-radius: 8px; padding: 14px 12px; text-align: center; cursor: pointer; transition: background .15s, border-color .15s; }
                    #tab-analytics .yt-metric-card:hover { background: #f1f1f1; }
                    #tab-analytics .yt-metric-card.active { background: #ffffff; border-top-color: #065fd4; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }

                    #tab-analytics .fb-surface { background: #f0f2f5; font-family: 'Inter', system-ui, -apple-system, sans-serif; color: #050505; }
                    #tab-analytics .fb-card { background: #ffffff; border: 1px solid #dddfe2; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.06); }
                    #tab-analytics .fb-kpi { background: #ffffff; border: 1px solid #dddfe2; border-radius: 12px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: border-color .15s; }
                    #tab-analytics .fb-kpi:hover { border-color: #1877f2; }
                    @keyframes rtPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }
                    #tab-analytics .rt-dot { animation: rtPulse 1.8s infinite; }

                    /* Clean high-contrast light overrides for dynamic inner elements inside Social Analytics */
                    #tab-analytics.app-social-light .analytics-scroll-body { background: #f0f2f5 !important; }
                    #tab-analytics.app-social-light .text-white { color: #0f172a !important; }
                    #tab-analytics.app-social-light .text-white\/90,
                    #tab-analytics.app-social-light .text-white\/85,
                    #tab-analytics.app-social-light .text-white\/80 { color: #334155 !important; }
                    #tab-analytics.app-social-light .text-white\/70,
                    #tab-analytics.app-social-light .text-white\/60,
                    #tab-analytics.app-social-light .text-white\/50,
                    #tab-analytics.app-social-light .text-white\/40 { color: #64748b !important; }
                    #tab-analytics.app-social-light .text-\[\#aaaaaa\],
                    #tab-analytics.app-social-light .text-\[\#b0b3b8\] { color: #606770 !important; }
                    #tab-analytics.app-social-light .text-\[\#7bb8ff\] { color: #1877f2 !important; }
                    #tab-analytics.app-social-light .text-\[\#3ea6ff\] { color: #065fd4 !important; }
                    #tab-analytics.app-social-light .text-\[\#ffe28a\] { color: #b45309 !important; }
                    #tab-analytics.app-social-light .text-emerald-300,
                    #tab-analytics.app-social-light .text-emerald-400 { color: #059669 !important; }
                    #tab-analytics.app-social-light .bg-\[\#161616\],
                    #tab-analytics.app-social-light .bg-\[\#181818\],
                    #tab-analytics.app-social-light .bg-\[\#1c1c1c\],
                    #tab-analytics.app-social-light .bg-\[\#1c1e21\],
                    #tab-analytics.app-social-light .bg-\[\#242424\],
                    #tab-analytics.app-social-light .bg-\[\#242526\],
                    #tab-analytics.app-social-light .bg-\[\#212121\] { background: #f8f9fa !important; border-color: #e4e6eb !important; }
                    #tab-analytics.app-social-light .bg-\[\#3a3b3c\] { background: #f0f2f5 !important; border-color: #ccd0d5 !important; color: #050505 !important; }
                    #tab-analytics.app-social-light .bg-white\/5,
                    #tab-analytics.app-social-light .bg-white\/10 { background: #f1f3f4 !important; }
                    #tab-analytics.app-social-light .border-white\/5,
                    #tab-analytics.app-social-light .border-white\/10,
                    #tab-analytics.app-social-light .border-white\/15 { border-color: #e5e7eb !important; }
                    #tab-analytics.app-social-light #deep-modal > div { background: #ffffff !important; border-color: #cbd5e1 !important; color: #0f172a !important; }
                    body.native-shell.qubit-dark #tab-analytics.app-social-light #deep-modal > div { background: #111827 !important; border-color: #334155 !important; color: #f1f5f9 !important; }
                    body.native-shell.qubit-dark #tab-analytics.app-social-light #deep-modal .bg-\[\#242424\],
                    body.native-shell.qubit-dark #tab-analytics.app-social-light #deep-modal .bg-\[\#212121\] { background: #1e293b !important; border-color: #334155 !important; }
                    #tab-analytics.app-social-light .keep-white { color: #ffffff !important; }
                </style>

                <!-- Sticky Top Studio Bar -->
                <div class="studio-bar px-5 py-3 shrink-0 flex flex-wrap items-center justify-between gap-3 shadow-2xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-mode="overview" onclick="switchAnalyticsMode('overview')" class="studio-pill active px-3.5 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1.5">
                            <span>⊞</span> Overview
                        </button>
                        <button type="button" data-mode="youtube" onclick="switchAnalyticsMode('youtube')" class="studio-pill px-3.5 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1.5">
                            <span class="text-[#cc0000]">▶</span> YouTube Studio
                        </button>
                        <button type="button" data-mode="facebook" onclick="switchAnalyticsMode('facebook')" class="studio-pill px-3.5 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1.5">
                            <span class="keep-white inline-flex items-center justify-center w-4 h-4 rounded-full bg-[#1877f2] text-white text-[10px] font-bold">f</span> Facebook Meta
                        </button>
                        <button type="button" data-mode="archive" onclick="switchAnalyticsMode('archive')" class="studio-pill px-3.5 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1.5">
                            <span>🗄</span> Archive &amp; CSV
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="analytics-updated" class="text-[11px] font-mono text-gray-500"></span>
                        <select id="analytics-range" onchange="loadSocialHistory()" class="px-3 py-1.5 rounded-lg bg-white border border-[#dadce0] text-xs text-[#202124] focus:outline-none focus:border-[#1877f2]">
                            <option value="7">Last 7 days</option>
                            <option value="28" selected>Last 28 days</option>
                            <option value="90">Last 90 days</option>
                            <option value="0">Lifetime</option>
                        </select>
                        <button type="button" onclick="saveSocialSnapshotNow()" class="px-3 py-1.5 rounded-lg bg-[#f2f4f7] hover:bg-[#e5e7eb] border border-[#dadce0] text-[11px] font-medium text-[#1f2937]">💾 Save Snapshot</button>
                        <a href="/api/social/analytics/export" class="px-3 py-1.5 rounded-lg bg-[#f2f4f7] hover:bg-[#e5e7eb] border border-[#dadce0] text-[11px] font-medium text-[#1f2937]">⬇ CSV</a>
                        <button type="button" id="analytics-refresh-btn" onclick="loadSocialAnalytics(true)" class="keep-white px-3.5 py-1.5 rounded-lg bg-[#1877f2] hover:bg-[#166fe5] text-white text-[11px] font-semibold tracking-wide">
                            ↻ Sync Live
                        </button>
                    </div>
                </div>

                <!-- Scrollable Main Body -->
                <div class="analytics-scroll-body flex-1 overflow-y-auto bg-[#f0f2f5]">

                    <!-- ========== VIEW 1: DUAL OVERVIEW ========== -->
                    <div id="view-overview" class="p-5 space-y-5">
                        <!-- Dual Platform Summary Cards -->
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                            <!-- YouTube Studio Summary -->
                            <div class="yt-card p-5 space-y-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-9 h-9 rounded-full bg-[#ff0033]/15 border border-[#ff4e45]/40 flex items-center justify-center text-[#ff4e45] text-base shrink-0">▶</span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-white truncate" id="kpi-yt-channel">YouTube Studio</div>
                                            <div class="text-[11px] text-[#aaaaaa]" id="yt-studio-days">Last 28 days</div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="switchAnalyticsMode('youtube')" class="px-3 py-1.5 rounded-full bg-[#3ea6ff]/15 hover:bg-[#3ea6ff]/25 border border-[#3ea6ff]/40 text-[#3ea6ff] text-[11px] font-medium shrink-0">Open Studio →</button>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    <div class="rounded-lg bg-[#161616] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#aaaaaa]">Subscribers</div>
                                        <div id="kpi-yt-subs" class="text-xl font-bold text-white mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#161616] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#aaaaaa]">Total views</div>
                                        <div id="kpi-yt-views" class="text-xl font-bold text-white mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#161616] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#aaaaaa]">Watch time (h)</div>
                                        <div id="ov-yt-watch" class="text-xl font-bold text-white mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#161616] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#aaaaaa]">Videos</div>
                                        <div id="kpi-yt-videos" class="text-xl font-bold text-white mt-0.5">0</div>
                                    </div>
                                </div>
                                <div id="ov-yt-note" class="text-[11px] text-amber-200/80 hidden"></div>
                            </div>

                            <!-- Meta Professional Summary -->
                            <div class="fb-card p-5 space-y-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-9 h-9 rounded-full bg-[#2e89ff]/15 border border-[#2e89ff]/40 flex items-center justify-center text-[#2e89ff] font-bold text-base shrink-0">f</span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-white truncate" id="kpi-fb-page">Facebook Page</div>
                                            <div class="text-[11px] text-[#b0b3b8]" id="fb-creator-days">Last 28 days</div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="switchAnalyticsMode('facebook')" class="px-3 py-1.5 rounded-full bg-[#2e89ff]/15 hover:bg-[#2e89ff]/25 border border-[#2e89ff]/40 text-[#7bb8ff] text-[11px] font-medium shrink-0">Open Dashboard →</button>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    <div class="rounded-lg bg-[#1c1e21] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#b0b3b8]">Followers</div>
                                        <div id="kpi-fb-followers" class="text-xl font-bold text-white mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#1c1e21] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#b0b3b8]">Video views</div>
                                        <div id="ov-fb-views" class="text-xl font-bold text-[#7bb8ff] mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#1c1e21] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#b0b3b8]">Interactions</div>
                                        <div id="ov-fb-interactions" class="text-xl font-bold text-white mt-0.5">—</div>
                                    </div>
                                    <div class="rounded-lg bg-[#1c1e21] p-3 border border-white/5">
                                        <div class="text-[11px] text-[#b0b3b8]">Eng. rate</div>
                                        <div id="ov-fb-engrate" class="text-xl font-bold text-emerald-300 mt-0.5">—</div>
                                    </div>
                                </div>
                                <div id="ov-fb-note" class="text-[11px] text-amber-200/80 hidden"></div>
                            </div>
                        </div>

                        <!-- Combined Growth Chart -->
                        <div class="yt-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-semibold text-white">Cross-Platform Growth Trend</h3>
                                    <p class="text-[11px] text-[#aaaaaa]">Saved daily history across YouTube &amp; Facebook</p>
                                </div>
                                <div class="flex items-center gap-4 text-[11px]">
                                    <span class="flex items-center gap-1.5 text-[#7bb8ff]"><span class="w-2.5 h-2.5 rounded-full bg-[#2e89ff]"></span> Facebook Views</span>
                                    <span class="flex items-center gap-1.5 text-[#ff8a84]"><span class="w-2.5 h-2.5 rounded-full bg-[#ff4e45]"></span> YouTube Views</span>
                                    <span id="history-meta" class="text-white/50"></span>
                                </div>
                            </div>
                            <div id="analytics-trend-chart" class="w-full min-h-[180px] flex items-center justify-center text-xs text-white/50">
                                Loading daily history...
                            </div>
                        </div>

                        <!-- Research Insights Strip -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="yt-card p-4">
                                <div class="text-[11px] text-[#aaaaaa]">🏆 Top Performing Content</div>
                                <div id="ins-top-video" class="text-sm font-semibold text-white truncate mt-1">—</div>
                                <div id="ins-top-meta" class="text-[11px] text-[#3ea6ff] mt-0.5">—</div>
                            </div>
                            <div class="yt-card p-4">
                                <div class="text-[11px] text-[#aaaaaa]">⏰ Best Posting Hour (BD)</div>
                                <div id="ins-best-hour" class="text-xl font-bold text-emerald-300 mt-1">—</div>
                                <div id="ins-best-hour-meta" class="text-[11px] text-[#aaaaaa] mt-0.5">—</div>
                            </div>
                            <div class="yt-card p-4">
                                <div class="text-[11px] text-[#aaaaaa]">📅 Best Posting Day</div>
                                <div id="ins-best-day" class="text-xl font-bold text-[#7bb8ff] mt-1">—</div>
                                <div id="ins-best-day-meta" class="text-[11px] text-[#aaaaaa] mt-0.5">—</div>
                            </div>
                            <div class="yt-card p-4">
                                <div class="text-[11px] text-[#aaaaaa]">🗄 Saved Archive</div>
                                <div id="kpi-fb-count" class="text-xl font-bold text-[#ffe28a] mt-1">0</div>
                                <div id="kpi-fb-engagement" class="text-[11px] text-[#aaaaaa] mt-0.5">0 saved day(s)</div>
                            </div>
                        </div>

                        <!-- Quick Latest Uploads Split -->
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                            <div class="yt-card p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold text-white">Recent YouTube Videos</h3>
                                    <button type="button" onclick="switchAnalyticsMode('youtube')" class="text-[11px] text-[#3ea6ff] hover:underline">See all</button>
                                </div>
                                <div id="analytics-yt-list" class="space-y-2">
                                    <div class="p-6 text-center text-xs text-white/50">Syncing YouTube videos...</div>
                                </div>
                            </div>
                            <div class="fb-card p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold text-white">Recent Facebook Reels &amp; Videos</h3>
                                    <button type="button" onclick="switchAnalyticsMode('facebook')" class="text-[11px] text-[#7bb8ff] hover:underline">See all</button>
                                </div>
                                <div id="analytics-fb-list" class="space-y-2">
                                    <div class="p-6 text-center text-xs text-white/50">Syncing Facebook reels...</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========== VIEW 2: AUTHENTIC YOUTUBE STUDIO ANALYTICS ========== -->
                    <div id="view-youtube" class="hidden yt-surface min-h-full">
                        <div class="px-6 pt-5 border-b border-white/10">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-2xl font-bold text-white tracking-tight">Channel analytics</h2>
                                <span id="yt-studio-channel-badge" class="text-xs text-[#aaaaaa]">Deshi Buzz BD</span>
                            </div>
                            <div class="flex items-center gap-6 mt-3">
                                <button type="button" data-yt-sub="overview" onclick="switchYtSubtab('overview')" class="yt-subtab active">Overview</button>
                                <button type="button" data-yt-sub="content" onclick="switchYtSubtab('content')" class="yt-subtab">Content</button>
                                <button type="button" data-yt-sub="audience" onclick="switchYtSubtab('audience')" class="yt-subtab">Audience</button>
                            </div>
                        </div>

                        <div class="p-6 grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
                            <!-- Main 2/3 Column -->
                            <div class="xl:col-span-2 space-y-5 min-w-0">
                                <div id="yt-studio-warn" class="hidden p-3 rounded-lg border border-amber-400/35 bg-amber-950/25 text-xs text-amber-200"></div>

                                <div class="text-center py-1">
                                    <h3 id="yt-studio-headline" class="text-xl sm:text-2xl font-bold text-white">Your channel overview</h3>
                                    <p id="yt-studio-subhead" class="text-xs text-[#aaaaaa] mt-1">Real metrics synced from YouTube Data &amp; Analytics APIs</p>
                                </div>

                                <!-- 4 Classic Clickable YouTube Studio Metric Tabs -->
                                <div class="yt-card overflow-hidden">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-2.5 bg-[#181818]">
                                        <button type="button" data-yt-metric="views" onclick="selectYtMetric('views')" class="yt-metric-card active">
                                            <div class="text-xs text-[#aaaaaa]">Views</div>
                                            <div id="yt-tab-views" class="text-2xl font-bold text-white mt-1">—</div>
                                            <div id="yt-tab-views-sub" class="text-[11px] text-[#3ea6ff] mt-0.5">—</div>
                                        </button>
                                        <button type="button" data-yt-metric="watch_hours" onclick="selectYtMetric('watch_hours')" class="yt-metric-card">
                                            <div class="text-xs text-[#aaaaaa]">Watch time (hours)</div>
                                            <div id="yt-tab-watch" class="text-2xl font-bold text-white mt-1">—</div>
                                            <div id="yt-tab-watch-sub" class="text-[11px] text-[#aaaaaa] mt-0.5">—</div>
                                        </button>
                                        <button type="button" data-yt-metric="subscribers" onclick="selectYtMetric('subscribers')" class="yt-metric-card">
                                            <div class="text-xs text-[#aaaaaa]">Subscribers</div>
                                            <div id="yt-tab-subs" class="text-2xl font-bold text-white mt-1">—</div>
                                            <div id="yt-tab-subs-sub" class="text-[11px] text-emerald-400 mt-0.5">—</div>
                                        </button>
                                        <button type="button" data-yt-metric="avg_view" onclick="selectYtMetric('avg_view')" class="yt-metric-card">
                                            <div class="text-xs text-[#aaaaaa]">Avg. view duration</div>
                                            <div id="yt-tab-avg" class="text-2xl font-bold text-white mt-1">—</div>
                                            <div id="yt-tab-avg-sub" class="text-[11px] text-[#aaaaaa] mt-0.5">—</div>
                                        </button>
                                    </div>
                                    <div id="yt-studio-chart" class="p-4 min-h-[220px] flex items-center justify-center text-xs text-[#aaaaaa]">
                                        Loading YouTube chart...
                                    </div>
                                </div>

                                <!-- Sub-tab content areas -->
                                <div id="yt-sub-overview" class="space-y-4">
                                    <div class="yt-card p-5 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <h4 class="text-base font-semibold text-white">Your top content in this period</h4>
                                                <p class="text-[11px] text-[#aaaaaa]">Click Analytics on any video to open its Retention Curve</p>
                                            </div>
                                        </div>
                                        <div id="yt-top-content-table" class="overflow-x-auto"></div>
                                    </div>
                                </div>

                                <div id="yt-sub-content" class="hidden space-y-4">
                                    <div class="yt-card p-5 space-y-3">
                                        <h4 class="text-base font-semibold text-white">All uploaded videos &amp; Shorts</h4>
                                        <div id="yt-all-content-table" class="overflow-x-auto"></div>
                                    </div>
                                    <div class="yt-card p-5 space-y-3">
                                        <h4 class="text-base font-semibold text-white">How viewers find your videos</h4>
                                        <div id="yt-traffic-bars" class="space-y-2.5 text-xs text-[#aaaaaa]"></div>
                                    </div>
                                </div>

                                <div id="yt-sub-audience" class="hidden space-y-4">
                                    <div class="yt-card p-5 space-y-4">
                                        <h4 class="text-base font-semibold text-white">Audience &amp; Engagement Summary</h4>
                                        <div id="yt-audience-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right 1/3 Iconic YouTube Studio Realtime Sidebar -->
                            <div class="space-y-4 min-w-0">
                                <div class="yt-card p-5 space-y-4">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="text-base font-semibold text-white">Realtime</h4>
                                            <div class="flex items-center gap-1.5 text-[11px] text-[#aaaaaa] mt-0.5">
                                                <span class="rt-dot w-2 h-2 rounded-full bg-[#3ea6ff]"></span> Updating live
                                            </div>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-t border-white/10">
                                        <div id="yt-rt-subs" class="text-3xl font-bold text-white">—</div>
                                        <div class="text-xs text-[#aaaaaa] mt-0.5">Subscribers</div>
                                    </div>
                                    <div class="pt-3 border-t border-white/10 space-y-2">
                                        <div class="flex items-baseline justify-between">
                                            <div>
                                                <div id="yt-rt-views" class="text-2xl font-bold text-white">—</div>
                                                <div class="text-xs text-[#aaaaaa]">Views • <span id="yt-rt-period">Lifetime</span></div>
                                            </div>
                                            <span id="yt-rt-vcount" class="text-xs text-[#aaaaaa]">0 videos</span>
                                        </div>
                                        <div id="yt-rt-bars" class="h-16 flex items-end gap-1 pt-2"></div>
                                    </div>
                                    <div class="pt-3 border-t border-white/10 space-y-2.5">
                                        <div class="flex justify-between text-[11px] text-[#aaaaaa]">
                                            <span>Top content</span>
                                            <span>Views</span>
                                        </div>
                                        <div id="yt-rt-top" class="space-y-2.5"></div>
                                    </div>
                                </div>

                                <div class="yt-card p-5 space-y-3">
                                    <h4 class="text-sm font-semibold text-white">Engagement</h4>
                                    <div id="yt-eng-summary" class="space-y-2 text-xs text-[#aaaaaa]"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========== VIEW 3: AUTHENTIC META PROFESSIONAL / BUSINESS SUITE ========== -->
                    <div id="view-facebook" class="hidden fb-surface min-h-full p-5 sm:p-6 space-y-5">
                        <!-- Meta Page Header Card -->
                        <div class="fb-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div id="fb-page-avatar-wrap" class="w-14 h-14 rounded-full bg-[#2e89ff]/20 border-2 border-[#2e89ff] overflow-hidden flex items-center justify-center text-xl font-bold text-[#7bb8ff] shrink-0">f</div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 id="fb-prof-name" class="text-xl font-bold text-white truncate">Deshi Buzz BD</h2>
                                        <span class="px-2 py-0.5 rounded-full bg-[#2e89ff]/15 border border-[#2e89ff]/40 text-[10px] font-semibold text-[#7bb8ff]">Professional Dashboard</span>
                                    </div>
                                    <div id="fb-prof-meta" class="text-xs text-[#b0b3b8] mt-0.5">— followers • — page likes</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-[#b0b3b8]">Reporting period</div>
                                <div id="fb-prof-period" class="text-sm font-semibold text-white">Last 28 days</div>
                            </div>
                        </div>

                        <div id="fb-prof-warn" class="hidden p-3 rounded-lg border border-amber-400/35 bg-amber-950/25 text-xs text-amber-200"></div>

                        <!-- 4 Meta Professional KPI Cards -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <div class="fb-kpi space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-[#b0b3b8]">
                                    <span id="fb-kpi1-lbl">Total views</span>
                                    <span class="w-7 h-7 rounded-lg bg-[#2e89ff]/15 text-[#7bb8ff] flex items-center justify-center">👁</span>
                                </div>
                                <div id="fb-kpi1-val" class="text-2xl sm:text-3xl font-bold text-white">—</div>
                                <div id="fb-kpi1-sub" class="text-[11px] text-[#7bb8ff]">—</div>
                            </div>
                            <div class="fb-kpi space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-[#b0b3b8]">
                                    <span id="fb-kpi2-lbl">Views (Last 28d)</span>
                                    <span class="w-7 h-7 rounded-lg bg-purple-500/15 text-purple-300 flex items-center justify-center">▶</span>
                                </div>
                                <div id="fb-kpi2-val" class="text-2xl sm:text-3xl font-bold text-white">—</div>
                                <div id="fb-kpi2-sub" class="text-[11px] text-[#b0b3b8]">—</div>
                            </div>
                            <div class="fb-kpi space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-[#b0b3b8]">
                                    <span id="fb-kpi3-lbl">Interactions</span>
                                    <span class="w-7 h-7 rounded-lg bg-pink-500/15 text-pink-300 flex items-center justify-center">❤</span>
                                </div>
                                <div id="fb-kpi3-val" class="text-2xl sm:text-3xl font-bold text-white">—</div>
                                <div id="fb-kpi3-sub" class="text-[11px] text-emerald-400">—</div>
                            </div>
                            <div class="fb-kpi space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-[#b0b3b8]">
                                    <span id="fb-kpi4-lbl">Avg views / Reel</span>
                                    <span class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-300 flex items-center justify-center">📈</span>
                                </div>
                                <div id="fb-kpi4-val" class="text-2xl sm:text-3xl font-bold text-white">—</div>
                                <div id="fb-kpi4-sub" class="text-[11px] text-[#b0b3b8]">—</div>
                            </div>
                        </div>

                        <!-- Performance Chart + Audience Summary Grid -->
                        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                            <div class="xl:col-span-2 fb-card p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 id="fb-chart-title" class="text-base font-semibold text-white">Performance overview</h3>
                                        <p id="fb-chart-sub" class="text-xs text-[#b0b3b8]">Real engagement and reach performance across your reels</p>
                                    </div>
                                </div>
                                <div id="fb-prof-chart" class="min-h-[210px] flex items-center justify-center text-xs text-[#b0b3b8]">Loading performance chart...</div>
                            </div>
                            <div class="fb-card p-5 space-y-4">
                                <h3 class="text-base font-semibold text-white">Page &amp; Content Insights</h3>
                                <div id="fb-side-insights" class="space-y-3 text-xs"></div>
                            </div>
                        </div>

                        <!-- Meta Business Suite Published Content Table -->
                        <div class="fb-card p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-semibold text-white">Content performance</h3>
                                    <p class="text-xs text-[#b0b3b8]">Published Reels &amp; Videos — click Insights for Watch Time &amp; Drop-off</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input id="fb-search" type="text" oninput="renderFbContentTable()" placeholder="Search reels..." class="px-3 py-1.5 rounded-lg bg-[#3a3b3c] border border-white/10 text-xs text-white placeholder:text-white/40 focus:outline-none focus:border-[#2e89ff]">
                                    <select id="fb-sort" onchange="renderFbContentTable()" class="px-3 py-1.5 rounded-lg bg-[#3a3b3c] border border-white/10 text-xs text-white focus:outline-none focus:border-[#2e89ff]">
                                        <option value="views">Most views</option>
                                        <option value="likes">Most likes</option>
                                        <option value="comments">Most comments</option>
                                        <option value="newest">Newest first</option>
                                    </select>
                                </div>
                            </div>
                            <div id="fb-content-table" class="overflow-x-auto"></div>
                        </div>
                    </div>

                    <!-- ========== VIEW 4: FULL A-TO-Z ARCHIVE TABLE ========== -->
                    <div id="view-archive" class="hidden p-5 space-y-4">
                        <div class="yt-card p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-semibold text-white">Permanent A-to-Z Analytics Archive</h3>
                                    <p class="text-xs text-[#aaaaaa]">Every saved daily snapshot across YouTube &amp; Facebook</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input id="archive-search" type="text" oninput="renderArchiveTable()" placeholder="Search title or ID..." class="px-3 py-1.5 rounded-lg bg-[#161616] border border-white/15 text-xs text-white placeholder:text-white/40">
                                    <select id="archive-platform" onchange="renderArchiveTable()" class="px-3 py-1.5 rounded-lg bg-[#161616] border border-white/15 text-xs text-white">
                                        <option value="all">All platforms</option>
                                        <option value="facebook">Facebook only</option>
                                        <option value="youtube">YouTube only</option>
                                    </select>
                                    <a href="/api/social/analytics/export" class="px-3 py-1.5 rounded-lg bg-emerald-600/20 hover:bg-emerald-600/30 border border-emerald-500/40 text-emerald-300 text-xs font-medium">⬇ Export CSV</a>
                                </div>
                            </div>
                            <div id="archive-table-wrap" class="overflow-x-auto"></div>
                        </div>
                    </div>
                </div>

                <!-- Deep Video Research Modal (YouTube Studio / Meta Reel Insights styled) -->
                <div id="deep-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm items-center justify-center p-4">
                    <div class="fm-modal-box w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl border border-[#cbd5e1] bg-white p-5 sm:p-6 space-y-4 shadow-2xl">
                        <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-3.5">
                            <div class="min-w-0">
                                <div id="deep-badge" class="text-[11px] font-semibold text-[#3ea6ff] uppercase tracking-wider">INSIGHTS</div>
                                <h3 id="deep-title" class="text-base font-bold text-white mt-0.5 leading-snug">Loading...</h3>
                            </div>
                            <button type="button" onclick="closeDeepModal()" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-medium shrink-0">✕ Close</button>
                        </div>
                        <div id="deep-content" class="space-y-4 text-xs">
                            <div class="p-8 text-center text-white/60">⏳ Fetching watch-time &amp; retention curve...</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 4B: AUTHENTIC GOOGLE CALENDAR & DAILY BRIEFING UI -->
            <section id="tab-calendar" class="tab-panel native-app app-gcal flex-1 flex-col min-h-0 overflow-hidden">
                <!-- Authentic Google Calendar Header -->
                <div class="px-5 py-2.5 bg-white border-b border-[#dadce0] flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-[#1a73e8] text-white font-bold text-xs inline-flex flex-col items-center justify-center shadow-sm">
                                <span id="gcal-icon-day" class="text-sm leading-none">{{ now()->format('d') }}</span>
                            </span>
                            <span class="text-xl font-normal text-[#3c4043] tracking-tight">Calendar</span>
                        </div>
                        <button type="button" onclick="loadCalendarEvents()" class="px-3.5 py-1.5 rounded-md border border-[#dadce0] hover:bg-[#f1f3f4] text-xs font-medium text-[#3c4043]">Today</button>
                        <span id="gcal-month-title" class="text-base font-medium text-[#3c4043] hidden sm:inline">{{ now()->format('F Y') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button onclick="loadCalendarEvents()" class="text-xs px-3 py-1.5 rounded-full border border-[#dadce0] bg-white hover:bg-[#f1f3f4] text-[#3c4043] font-medium">↻ Sync</button>
                        <button onclick="previewBriefing()" class="text-xs px-3 py-1.5 rounded-full border border-[#dadce0] bg-white hover:bg-[#fef7e0] text-[#b06000] font-medium">☀ Morning Briefing</button>
                        <button onclick="sendBriefingNow()" class="text-xs px-4 py-1.5 rounded-full bg-[#1a73e8] hover:bg-[#1557b0] text-white font-medium shadow-sm">📨 Send to Telegram</button>
                    </div>
                </div>

                <!-- Google Calendar 2-Column Layout: Left Mini Month Grid + Right Schedule & Event Composer -->
                <div class="flex-1 flex min-h-0 overflow-hidden bg-white">
                    <!-- Left Mini Calendar Rail -->
                    <div class="hidden lg:flex w-64 border-r border-[#dadce0] p-4 flex-col gap-4 shrink-0 overflow-y-auto bg-white">
                        <button type="button" onclick="document.querySelector('#calendar-event-form input[name=summary]')?.focus()" class="gcal-create-btn px-5 py-2.5 text-sm inline-flex items-center gap-2.5 w-fit">
                            <span class="text-lg font-bold text-[#1a73e8]">+</span> Create Event
                        </button>
                        <div class="space-y-2">
                            <div class="text-xs font-semibold text-[#3c4043] px-1 flex items-center justify-between">
                                <span id="gcal-mini-month">{{ now()->format('F Y') }}</span>
                                <span class="text-[10px] text-[#70757a]">Local Time</span>
                            </div>
                            <div class="grid grid-cols-7 gap-0.5 text-center text-[10px] font-medium text-[#70757a]">
                                <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
                            </div>
                            <div id="gcal-mini-grid" class="grid grid-cols-7 gap-0.5 text-center text-[#3c4043]"></div>
                        </div>
                        <div class="pt-3 border-t border-[#eceff1] space-y-2 text-xs text-[#3c4043]">
                            <div class="font-semibold text-[11px] text-[#5f6368] uppercase tracking-wider">My Calendars</div>
                            <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-sm bg-[#1a73e8]"></span> Primary Meetings</div>
                            <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-sm bg-[#0b8043]"></span> Telegram 20m Alerts</div>
                            <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-sm bg-[#f4b400]"></span> Daily Morning Briefing</div>
                        </div>
                    </div>

                    <!-- Main Calendar Schedule Area -->
                    <div class="flex-1 overflow-y-auto p-5 space-y-5 bg-[#f8f9fa]">
                        <div id="briefing-preview-box" class="hidden rounded-xl bg-[#fef7e0] border border-[#f9ab00]/50 p-4 space-y-2 shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#b06000] uppercase tracking-wide">☀ Today's Daily Briefing</span>
                                <button type="button" onclick="document.getElementById('briefing-preview-box').classList.add('hidden')" class="text-xs text-[#5f6368] hover:text-black">✕</button>
                            </div>
                            <pre id="briefing-preview-text" class="text-xs text-[#202124] whitespace-pre-wrap font-sans leading-relaxed"></pre>
                        </div>

                        <form id="calendar-event-form" class="bg-white rounded-xl border border-[#dadce0] p-4 shadow-sm grid grid-cols-1 md:grid-cols-6 gap-3">
                            <input name="summary" required placeholder="Add title (e.g. Client Strategy Call)..." class="md:col-span-2 px-3 py-2 native-input text-sm font-medium">
                            <input name="start_time" type="datetime-local" required class="px-3 py-2 native-input text-xs">
                            <input name="end_time" type="datetime-local" class="px-3 py-2 native-input text-xs">
                            <input name="location" placeholder="Location or Google Meet" class="px-3 py-2 native-input text-sm">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-[#1a73e8] hover:bg-[#1557b0] text-white text-xs font-semibold shadow-sm">+ Save Event</button>
                            <input name="description" placeholder="Add description or meeting notes (optional)..." class="md:col-span-6 px-3 py-2 native-input text-xs">
                        </form>

                        <div id="calendar-events-list" class="space-y-3">
                            <div class="p-8 text-center text-xs text-[#5f6368] bg-white rounded-xl border border-dashed border-[#dadce0]">Click <strong>↻ Sync</strong> above to load your upcoming Google Calendar events</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 4C: AUTHENTIC NOTION / APPLE NOTES LIGHT UI (MEMORY VAULT) -->
            <section id="tab-memory" class="tab-panel native-app app-notion flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-6 py-3.5 bg-white border-b border-[#e9e9e7] flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#37352f] text-white inline-flex items-center justify-center font-bold text-sm">N</span>
                        <div>
                            <h2 class="text-base font-bold text-[#37352f] leading-tight">Notes &amp; Memory Vault</h2>
                            <p class="text-[11px] text-[#787774]">Pinned &amp; saved notes stay permanently active in Q.U.B.I.T.'s memory even after clearing chat.</p>
                        </div>
                    </div>
                    <input id="memory-search" type="search" oninput="renderMemories()" placeholder="🔍 Search notes &amp; memories..." class="px-3.5 py-1.5 native-input text-xs w-60 bg-[#f7f6f3]">
                </div>

                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5 bg-[#fbfbfa]">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                        <div class="lg:col-span-8">
                            <form id="memory-form" class="fm-card h-full bg-white rounded-xl border border-[#cbd5e1] shadow-sm p-4 space-y-3">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <input name="title" required placeholder="Untitled note (e.g. Fast IT Deploy Server)" class="md:col-span-2 px-3 py-2 native-input text-sm font-medium">
                                    <select name="category" class="px-3 py-2 native-input text-sm">
                                        <option value="general">General Note</option>
                                        <option value="preference">Personal Preference</option>
                                        <option value="project">Project Info</option>
                                        <option value="client">Client Detail</option>
                                        <option value="credential_note">Non-Secret Config Note</option>
                                    </select>
                                    <label class="flex items-center gap-2 text-xs font-medium text-[#37352f] px-2 cursor-pointer">
                                        <input type="checkbox" name="is_pinned" value="1" class="accent-[#d97706]">
                                        📌 Pin to top
                                    </label>
                                </div>
                                <div class="flex flex-col md:flex-row gap-3">
                                    <textarea name="content" rows="2" required placeholder="Write anything Q.U.B.I.T. should permanently remember..." class="flex-1 px-3 py-2 native-input text-sm"></textarea>
                                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#37352f] hover:bg-[#1f1e1b] text-white text-xs font-semibold shrink-0">+ Save Note</button>
                                </div>
                            </form>
                        </div>
                        <div class="lg:col-span-4 q-chart-card fm-card">
                            <div class="flex items-center justify-between mb-1.5">
                                <h3 class="text-xs font-bold text-[#37352f] uppercase tracking-wider">Notes by Category</h3>
                                <span id="memory-total-badge" class="text-[10px] font-semibold text-[#64748b]">0 notes</span>
                            </div>
                            <div class="relative h-32"><canvas id="chart-memory-cat"></canvas></div>
                        </div>
                    </div>

                    <div id="memories-list" class="w-full min-w-0"></div>
                </div>
            </section>

            @include('partials.brain-tab')
            @include('partials.vision-tab')

            <!-- TAB 5: CLEAN APPLE NOTIFICATION CENTER LIGHT UI (ALERT FEED) -->
            <section id="tab-notifications" class="tab-panel native-app app-settings flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-6 py-3.5 bg-white border-b border-[#e5e5ea] flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#ff3b30] text-white inline-flex items-center justify-center font-bold text-sm shadow-sm">🔔</span>
                        <div>
                            <h2 class="text-base font-bold text-[#1d1d1f] leading-tight">Notification Center</h2>
                            <p class="text-[11px] text-[#6e6e73]">All live system events &amp; approval alerts mirrored to your Telegram.</p>
                        </div>
                    </div>
                    <button onclick="markAllRead()" class="text-xs px-3.5 py-1.5 rounded-full bg-[#f2f2f7] hover:bg-[#e5e5ea] text-[#0071e3] font-semibold">Mark all as read</button>
                </div>
                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-4">
                    <div id="notifications-kpis" class="grid grid-cols-3 gap-3.5"></div>
                    <div id="notifications-list" class="w-full min-w-0"></div>
                </div>
            </section>

            <!-- TAB 6: CLEAN MACOS / GOOGLE LIGHT SETTINGS UI (SYSTEM CONFIG) -->
            <section id="tab-settings" class="tab-panel native-app app-settings flex-1 flex-col min-h-0 overflow-hidden">
                <div class="px-6 py-3.5 bg-white border-b border-[#e5e5ea] flex items-center gap-2.5 shrink-0">
                    <span class="w-8 h-8 rounded-lg bg-[#6366f1] text-white inline-flex items-center justify-center font-bold text-sm shadow-sm">⚙</span>
                    <div>
                        <h2 class="text-base font-bold text-[#1d1d1f] leading-tight">System Settings &amp; Connected Apps</h2>
                        <p class="text-[11px] text-[#6e6e73]">Configure Q.U.B.I.T. AI Engine, Google OAuth, Facebook Page, Google Maps, Telegram &amp; 24/7 Cron.</p>
                    </div>
                </div>

                <div class="flex-1 w-full min-w-0 overflow-y-auto p-5 space-y-5">
                    <!-- Biometric-Only Lock (Fingerprint & Face ID) -->
                    <div class="settings-card p-5 space-y-4 border-indigo-200 bg-gradient-to-br from-white to-indigo-50/40">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ececf2] pb-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-[#1d1d1f]">🔐 Biometric-Only Lock (Fingerprint &amp; Face ID)</div>
                                <p class="text-[11px] text-[#5f6368] mt-0.5">একবার Fingerprint / Face ID এনরোল করলেই Password Login অটোমেটিক বন্ধ হয়ে যাবে — শুধু আপনার ফিঙ্গারপ্রিন্ট বা ফেস দিয়েই আনলক হবে।</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span id="bio-lock-badge" class="text-[10px] font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                    CHECKING...
                                </span>
                                <button type="button" id="bio-toggle-btn" onclick="toggleBiometricOnlyMode()" class="hidden text-xs px-3 py-1.5 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] font-semibold">
                                    Toggle Lock
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <!-- Hardware Fingerprint / iPhone Face ID / Windows Hello -->
                            <div class="p-3.5 rounded-xl bg-white border border-[#e5e5ea] space-y-2.5">
                                <div class="text-xs font-bold text-[#1d1d1f]">👆 Device Fingerprint / Face ID (WebAuthn)</div>
                                <p class="text-[11px] text-[#6e6e73] leading-relaxed">
                                    Android Fingerprint, iPhone Face ID / Touch ID অথবা PC Windows Hello দিয়ে ১-ট্যাপ সিকিউর আনলক।
                                </p>
                                <input id="bio-device-name" type="text" placeholder="Device name (optional, e.g. My Phone)" class="w-full px-3 py-1.5 native-input text-xs">
                                <button type="button" id="bio-reg-passkey-btn" onclick="registerThisDevicePasskey()" class="w-full px-3.5 py-2 settings-btn-primary text-xs">
                                    👆 Register This Device Fingerprint / Face ID
                                </button>
                            </div>

                            <!-- Camera Face ID -->
                            <div class="p-3.5 rounded-xl bg-white border border-[#e5e5ea] space-y-2.5">
                                <div class="text-xs font-bold text-[#1d1d1f]">📸 Camera Face ID (Live Webcam / Photo)</div>
                                <p class="text-[11px] text-[#6e6e73] leading-relaxed">
                                    যেকোনো ক্যামেরা-যুক্ত ফোন বা ল্যাপটপ থেকে আপনার মুখ স্ক্যান করে আনলক করুন।
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" id="bio-start-cam-btn" onclick="startOwnerFaceWebcam()" class="flex-1 px-3 py-2 rounded-lg bg-[#1d1d1f] hover:bg-[#333336] text-white text-xs font-semibold">
                                        📸 Live Webcam Enroll
                                    </button>
                                    <label class="px-3 py-2 rounded-lg border border-[#dadce0] bg-[#f8f9fa] hover:bg-[#eceef1] text-[#1d1d1f] text-xs font-semibold cursor-pointer text-center">
                                        📁 From Photo
                                        <input id="bio-face-file-input" type="file" accept="image/*" class="hidden" onchange="enrollOwnerFaceFromPhoto(this)">
                                    </label>
                                </div>
                                <div id="bio-enroll-status" class="text-[11px] text-[#5f6368] min-h-[16px]"></div>
                            </div>
                        </div>

                        <!-- Inline Live Webcam Capture Area -->
                        <div id="bio-cam-wrap" class="hidden p-3.5 rounded-xl bg-[#111214] border border-[#2c2c2e] space-y-2.5">
                            <div class="relative w-full max-w-sm mx-auto aspect-video rounded-lg overflow-hidden bg-black border border-indigo-400/40">
                                <video id="bio-cam-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                            </div>
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" id="bio-capture-btn" onclick="captureOwnerFaceWebcam()" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold">
                                    ✓ Capture &amp; Save My Face ID
                                </button>
                                <button type="button" onclick="stopOwnerFaceWebcam()" class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-medium">
                                    Cancel
                                </button>
                            </div>
                        </div>

                        <!-- Enrolled Credentials Lists -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-1">
                            <div>
                                <div class="text-[11px] font-bold text-[#6e6e73] uppercase tracking-wider mb-1.5">Registered Fingerprints / Devices</div>
                                <div id="bio-passkeys-list" class="space-y-1.5 text-xs text-[#6e6e73]">Loading...</div>
                            </div>
                            <div>
                                <div class="text-[11px] font-bold text-[#6e6e73] uppercase tracking-wider mb-1.5">Registered Owner Camera Face IDs</div>
                                <div id="bio-faces-list" class="space-y-1.5 text-xs text-[#6e6e73]">Loading...</div>
                            </div>
                        </div>
                    </div>

                    <form id="settings-form" class="space-y-5">
                        <div class="settings-card p-5 space-y-4">
                            <div class="text-sm font-bold text-[#1d1d1f] border-b border-[#f0f0f5] pb-2">🤖 Q.U.B.I.T. AI Core &amp; Persona</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Operator Name</label>
                                    <input name="owner_name" value="{{ $ownerName }}" class="w-full px-3 py-2 native-input text-sm">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">AI Core Engine</label>
                                    <select name="gemini_model" class="w-full px-3 py-2 native-input text-sm">
                                        @foreach ($availableModels as $modelId => $label)
                                            <option value="{{ $modelId }}" @selected($currentModel === $modelId)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Female Voice</label>
                                    <div class="flex gap-1.5">
                                        <select id="voice-select" name="gemini_tts_voice" class="flex-1 px-2.5 py-2 native-input text-sm">
                                            @foreach ($availableVoices as $voiceId => $voiceLabel)
                                                <option value="{{ $voiceId }}" @selected($currentVoice === $voiceId)>{{ $voiceLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" onclick="previewSelectedVoice()" title="Test Voice" class="px-3 py-2 rounded-lg border border-[#dadce0] bg-[#f8f9fa] hover:bg-[#e8eaed] text-[#1d1d1f] text-xs font-bold">▶</button>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Turbo API Key (Groq)</label>
                                    <input name="groq_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Studio HD Voice Key (ElevenLabs)</label>
                                    <input name="elevenlabs_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Optional: elevenlabs.io free key" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Backup Neural Key (Gemini)</label>
                                    <input name="gemini_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Local Ollama URL (Offline Model)</label>
                                    <input name="ollama_url" value="{{ $ollamaUrl }}" placeholder="http://127.0.0.1:11434" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div class="text-[11px] font-mono text-[#5f6368] bg-[#f8f9fa] border border-[#e5e5ea] rounded-lg px-3 py-2">
                                    Offline command: <code class="text-[#0071e3]">ollama create qubit-bangla -f "ml/Modelfile"</code>
                                </div>
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Custom Directives / Personality Rules</label>
                                <textarea name="custom_instructions" rows="3" placeholder="e.g., Speak casually in Dhaka Bangla, draft concise client replies..." class="w-full px-3 py-2 native-input text-sm">{{ $customInstructions }}</textarea>
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f5] pb-2">
                                <div class="text-sm font-bold text-[#1d1d1f]">🔵 Google OAuth (Gmail + Calendar + YouTube + Drive)</div>
                                <div class="flex gap-2">
                                    @if ($googleConnected)
                                        <button type="button" onclick="disconnectGoogle()" class="text-xs px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-600 font-medium hover:bg-rose-100">Disconnect</button>
                                    @endif
                                    <a href="{{ route('google.connect') }}" class="text-xs px-4 py-1.5 rounded-lg bg-[#1a73e8] hover:bg-[#1557b0] text-white font-semibold">
                                        {{ $googleConnected ? 'Reconnect Google' : 'Connect Google' }}
                                    </a>
                                </div>
                            </div>
                            <div class="text-xs text-[#5f6368]">
                                Authorised Redirect URI:
                                <code class="block mt-1 p-2 rounded-lg bg-[#f8f9fa] border border-[#e5e5ea] text-[#1a73e8] font-mono select-all">{{ $googleRedirectUri }}</code>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Google Client ID</label>
                                    <input name="google_client_id" value="{{ $googleClientId }}" placeholder="xxxx.apps.googleusercontent.com" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Google Client Secret</label>
                                    <input name="google_client_secret" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Click only to update secret" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f5] pb-2">
                                <div class="text-sm font-bold text-[#1d1d1f]">📘 Facebook Page Auto-Upload (Graph API v21.0)</div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full {{ $facebookConfigured ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $facebookConfigured ? 'PAGE LINKED' : 'NOT CONFIGURED' }}
                                    </span>
                                    <button type="button" onclick="testFacebook()" class="text-xs px-3.5 py-1.5 rounded-lg bg-[#1877f2] hover:bg-[#166fe5] text-white font-semibold">Test Page</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Facebook Page ID</label>
                                    <input name="facebook_page_id" value="{{ $facebookPageId }}" placeholder="e.g. 123456789012345" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Page Access Token (Long-Lived)</label>
                                    <input name="facebook_page_access_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ $facebookConfigured ? 'Configured — click only to replace' : 'Paste EAA... Page Access Token' }}" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                            <div class="text-[11px] text-[#5f6368]">
                                Required Meta permissions: <code class="text-[#1877f2]">pages_manage_posts</code>, <code class="text-[#1877f2]">pages_read_engagement</code>, <code class="text-[#1877f2]">publish_video</code>.
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f5] pb-2">
                                <div class="text-sm font-bold text-[#1d1d1f]">🗺️ Google Maps API (Places, Live Traffic &amp; Directions)</div>
                                <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full {{ $googleMapsConfigured ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $googleMapsConfigured ? 'GOOGLE MAPS LINKED' : 'FREE OSM MODE (ADD KEY FOR LIVE TRAFFIC)' }}
                                </span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Google Maps API Key (AIza...)</label>
                                    <input name="google_maps_api_key" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ $googleMapsConfigured ? 'Configured — click only to replace' : 'Paste AIza... key from Google Cloud Console' }}" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div class="text-[11px] text-[#5f6368] bg-[#f8f9fa] border border-[#e5e5ea] rounded-lg px-3 py-2">
                                    Enable <strong class="text-[#1d1d1f]">Places API (New)</strong> + <strong class="text-[#1d1d1f]">Directions API</strong> in Google Cloud Console. Without a key, free OpenStreetMap/OSRM fallback still works!
                                </div>
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f5] pb-2">
                                <div class="text-sm font-bold text-[#1d1d1f]">✈️ Telegram Remote Relay</div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="detectTelegramChat()" class="text-xs px-3 py-1.5 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] font-medium">Auto-Detect ID</button>
                                    <button type="button" onclick="testTelegram()" class="text-xs px-3.5 py-1.5 rounded-lg bg-[#229ed9] hover:bg-[#1c89be] text-white font-semibold">Ping Test</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Bot Token</label>
                                    <input name="telegram_bot_token" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to replace" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Operator Chat ID</label>
                                    <input name="telegram_chat_id" value="{{ $telegramChatId }}" placeholder="e.g. 8537645733" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                            <div class="text-xs text-[#5f6368]">
                                Webhook URL: <code class="px-1.5 py-0.5 rounded bg-[#f8f9fa] border border-[#e5e5ea] text-[#0071e3] font-mono select-all">{{ $telegramWebhookUrl }}</code>
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="text-sm font-bold text-[#1d1d1f] border-b border-[#f0f0f5] pb-2">⌘ DevTask Portal Bridge (devtask.fastit.com.bd)</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Portal URL</label>
                                    <input name="devtask_url" value="{{ $devtaskUrl }}" placeholder="https://devtask.fastit.com.bd" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Login Email</label>
                                    <input name="devtask_email" value="{{ $devtaskEmail }}" placeholder="your@email.com" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Login Password</label>
                                    <input name="devtask_password" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Configured — click only to change" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                        </div>

                        <div class="settings-card p-5 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f5] pb-2">
                                <div class="text-sm font-bold text-[#1d1d1f]">☀ Automated Daily Morning Briefing</div>
                                <button type="button" onclick="sendBriefingNow()" class="text-xs px-3 py-1.5 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] font-medium">Send Briefing Now</button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                                <label class="flex items-center gap-2.5 text-sm text-[#1d1d1f] cursor-pointer">
                                    <input type="checkbox" name="briefing_enabled" value="1" @checked($briefingEnabled) class="w-4 h-4 accent-[#0071e3]">
                                    <span>Enable automatic daily briefing via Cron &amp; Telegram</span>
                                </label>
                                <div>
                                    <label class="text-[11px] font-semibold text-[#6e6e73] block mb-1">Daily Dispatch Time (Local)</label>
                                    <input name="briefing_time" type="time" value="{{ $briefingTime }}" class="w-full px-3 py-2 native-input text-sm font-mono">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="px-6 py-2.5 settings-btn-primary text-xs tracking-wide uppercase shadow-sm">
                            Save System Settings
                        </button>
                    </form>

                    <!-- Mobile Phone App (PWA & Android APK Guide) -->
                    <div class="settings-card p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-sm font-bold text-[#1d1d1f]">📱 Mobile Phone App (Android &amp; iPhone)</div>
                            <button type="button" onclick="installQubitApp()" class="text-xs px-4 py-1.5 settings-btn-primary">
                                📲 Install on This Device
                            </button>
                        </div>
                        <p class="text-xs text-[#5f6368] leading-relaxed">
                            Q.U.B.I.T. এখন একটি সম্পূর্ণ <strong>Installable Mobile App (PWA)</strong> — ফোনে Chrome (Android) বা Safari (iPhone) দিয়ে আপনার লাইভ HTTPS লিংকে ঢুকে <strong>INSTALL APP</strong> বা <strong>Add to Home Screen</strong> চাপলেই ফোনের হোম স্ক্রিনে ফুল-স্ক্রিন অ্যাপ হিসেবে ইনস্টল হয়ে যাবে।
                        </p>
                        <div class="text-xs text-[#5f6368] space-y-1">
                            <div>App URL: <code class="px-1.5 py-0.5 rounded bg-[#f8f9fa] border border-[#e5e5ea] text-[#0071e3] font-mono select-all">{{ url('/') }}</code></div>
                            <div class="text-[11px] text-[#6e6e73]">APK ফাইল চাইলে লাইভ HTTPS ডোমেইনে হোস্ট করার পর <code>pwabuilder.com</code>-এ এই URL দিয়ে ১ মিনিটেই Android <code>.apk</code> ডাউনলোড করতে পারবেন।</div>
                        </div>
                    </div>

                    <!-- 24/7 Cron Heartbeat -->
                    <div class="settings-card p-5 space-y-2 border-emerald-200 bg-emerald-50/40">
                        <div class="text-sm font-bold text-emerald-800">☁ 24/7 Cloud Heartbeat URL</div>
                        <p class="text-xs text-emerald-900/75">Ping this endpoint every minute (or via cPanel Cron) to keep Q.U.B.I.T. executing tasks while your PC is offline:</p>
                        <code class="block p-2.5 rounded-lg bg-white border border-emerald-200 text-emerald-700 text-xs font-mono select-all break-all">{{ $cronUrl }}</code>
                    </div>

                    <!-- Security Credentials -->
                    <form id="account-form" class="settings-card p-5 space-y-3">
                        <div class="text-sm font-bold text-[#1d1d1f]">🔐 Account Credentials</div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input name="name" value="{{ auth()->user()->name }}" required placeholder="Operator Name" class="px-3 py-2 native-input text-sm">
                            <input name="email" type="email" value="{{ auth()->user()->email }}" required placeholder="Operator Email" class="px-3 py-2 native-input text-sm font-mono">
                            <input name="password" type="password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="New Passcode (optional)" class="px-3 py-2 native-input text-sm font-mono">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f2f4f7] text-[#1d1d1f] text-xs font-semibold">
                            Update Credentials
                        </button>
                    </form>
                </div>
            </section>

            <!-- DAILY AUTO MORNING BRIEFING MODAL (Auto-starts once per day / on every login) -->
            <div id="morning-briefing-modal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-sm items-center justify-center p-4">
                <div class="fm-modal-box w-full max-w-3xl max-h-[88vh] overflow-y-auto rounded-2xl bg-white border border-[#cbd5e1] shadow-2xl p-5 sm:p-6 space-y-4 text-[#1d1d1f]">
                    <div class="flex items-start justify-between gap-3 border-b border-[#eceff1] pb-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 inline-flex items-center justify-center text-xl shrink-0">☀️</span>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-[#111827] leading-tight">Good Morning — Daily Q.U.B.I.T. Briefing</h3>
                                <p id="mb-date-label" class="text-xs text-[#6b7280] mt-0.5">{{ now()->format('l, d M Y') }}</p>
                            </div>
                        </div>
                        <button type="button" onclick="closeMorningBriefingModal()" class="px-2.5 py-1 rounded-lg bg-[#f3f4f6] hover:bg-[#e5e7eb] text-[#374151] text-xs font-semibold shrink-0">✕</button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="p-3 rounded-xl bg-blue-50 border border-blue-200">
                            <div class="text-[10px] font-semibold uppercase text-blue-700">Calendar</div>
                            <div id="mb-cnt-cal" class="text-xl font-bold text-blue-900 mt-0.5">0</div>
                        </div>
                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200">
                            <div class="text-[10px] font-semibold uppercase text-indigo-700">DevTasks</div>
                            <div id="mb-cnt-dev" class="text-xl font-bold text-indigo-900 mt-0.5">0</div>
                        </div>
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200">
                            <div class="text-[10px] font-semibold uppercase text-rose-700">Unread Mail</div>
                            <div id="mb-cnt-mail" class="text-xl font-bold text-rose-900 mt-0.5">0</div>
                        </div>
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                            <div class="text-[10px] font-semibold uppercase text-amber-700">Pending Tasks</div>
                            <div id="mb-cnt-task" class="text-xl font-bold text-amber-900 mt-0.5">0</div>
                        </div>
                    </div>

                    <div id="mb-calendar-wrap" class="space-y-2">
                        <div class="text-xs font-bold text-[#1a73e8] uppercase tracking-wider">📅 Today &amp; Upcoming Calendar Events</div>
                        <div id="mb-calendar-events" class="space-y-1.5 text-xs"></div>
                    </div>

                    <div class="rounded-xl bg-[#f8f9fa] border border-[#e5e7eb] p-3.5">
                        <pre id="mb-summary-text" class="text-xs text-[#374151] whitespace-pre-wrap font-sans leading-relaxed"></pre>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="speakMorningBriefingNow()" class="px-4 py-2 rounded-lg bg-[#0071e3] hover:bg-[#005bb5] text-white text-xs font-semibold">🔊 Listen Briefing</button>
                            <button type="button" onclick="closeMorningBriefingModal(); document.querySelector('.nav-btn[data-tab=calendar]')?.click();" class="px-3.5 py-2 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f3f4f6] text-[#1f2937] text-xs font-semibold">📅 Open Calendar</button>
                            <button type="button" onclick="triggerAutoMorningBriefing(true)" class="px-3 py-2 rounded-lg border border-[#dadce0] bg-white hover:bg-[#f3f4f6] text-[#4b5563] text-xs font-medium">↻ Refresh</button>
                        </div>
                        <button type="button" onclick="closeMorningBriefingModal()" class="px-4 py-2 rounded-lg bg-[#111827] hover:bg-[#1f2937] text-white text-xs font-semibold">Start My Day</button>
                    </div>
                </div>
            </div>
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

        // Crisp Lucide-style SVG icons for header controls (no emoji icons)
        const SVG_ICONS = {
            volOn: `<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>`,
            volOff: `<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" x2="16" y1="9" y2="15"/><line x1="16" x2="22" y1="9" y2="15"/></svg>`,
            sun: `<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>`,
            moon: `<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>`,
        };

        // Sync initial voice toggle button state
        (function initVoiceBtn() {
            const ic = document.getElementById('voice-toggle-icon');
            const lb = document.getElementById('voice-toggle-label');
            if (ic) ic.innerHTML = voiceReplyEnabled ? SVG_ICONS.volOn : SVG_ICONS.volOff;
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
            document.getElementById('voice-toggle-icon').innerHTML = voiceReplyEnabled ? SVG_ICONS.volOn : SVG_ICONS.volOff;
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
            let safe = esc(raw ?? '');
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

        // Navigation Tabs (Neural Command = Gold HUD + Right AI Panel | All Other Tabs = Full-Width Native Light Shell)
        const HEADER_TAB_LABELS = {
            chat: 'Neural Command',
            devtasks: 'DevTasks Board',
            tasks: 'Tasks & Automations',
            emails: 'Gmail',
            calendar: 'Google Calendar',
            memory: 'Notes & Memory',
            brain: 'Brain Knowledge Base',
            vision: 'QUBIT Vision',
            'yt-analytics': 'YouTube Studio',
            'fb-analytics': 'Facebook Meta',
            youtube: 'Upload Studio',
            analytics: 'Social Analytics',
            notifications: 'Notifications',
            settings: 'System Settings',
        };

        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tab = btn.dataset.tab;
                const isChat = (tab === 'chat');
                const targetPanelId = (tab === 'yt-analytics' || tab === 'fb-analytics') ? 'tab-analytics' : ('tab-' + tab);
                const targetPanel = document.getElementById(targetPanelId);

                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                if (targetPanel) targetPanel.classList.add('active');

                // Switch Header, Sidebar & Right AI Panel cleanly between Gold HUD and Full-Width Native App Shell
                document.body.classList.toggle('native-shell', !isChat);
                document.body.setAttribute('data-active-tab', tab);
                const hdrLbl = document.getElementById('header-active-app-label');
                if (hdrLbl) hdrLbl.textContent = HEADER_TAB_LABELS[tab] || '// QUANTUM HUD';

                const sidePanel = document.getElementById('qubit-side-panel');
                if (sidePanel) {
                    sidePanel.style.display = isChat ? '' : 'none';
                }

                // Always make sure data-backed tabs load/refresh smoothly if empty or stale
                if (['devtasks', 'tasks', 'emails', 'memory', 'notifications', 'youtube'].includes(tab)) {
                    const isStale = !window._lastStateLoadedAt || (Date.now() - window._lastStateLoadedAt > 15000);
                    if (!state || isStale) {
                        loadState();
                    }
                }
                if (tab === 'calendar' && !window._calendarLoaded) {
                    loadCalendarEvents();
                }
                if (tab === 'vision' && typeof loadKnownFaces === 'function') {
                    loadKnownFaces();
                }
                if (tab === 'brain' && typeof loadBrain === 'function') {
                    loadBrain();
                }
                if (tab === 'yt-analytics') {
                    if (typeof switchAnalyticsMode === 'function') switchAnalyticsMode('youtube');
                    if (!window._analyticsLoaded) loadSocialAnalytics();
                }
                if (tab === 'fb-analytics') {
                    if (typeof switchAnalyticsMode === 'function') switchAnalyticsMode('facebook');
                    if (!window._analyticsLoaded) loadSocialAnalytics();
                }
                if (tab === 'analytics' && !window._analyticsLoaded) {
                    loadSocialAnalytics();
                }
                if (tab === 'settings' && typeof loadBiometricStatus === 'function') {
                    loadBiometricStatus();
                }
            });
        });

        function renderStateErrorBanner(msg) {
            const safeMsg = esc(msg || 'Could not load data from server.');
            const html = `<div class="p-6 text-center text-xs text-rose-700 bg-rose-50 rounded-xl border border-rose-200 space-y-2">
                <div class="font-semibold">⚠ ${safeMsg}</div>
                <button type="button" onclick="loadState()" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">↻ Retry Loading</button>
            </div>`;
            ['devtasks-list', 'tasks-list', 'emails-list', 'memories-list', 'notifications-list', 'youtube-list'].forEach(id => {
                const el = document.getElementById(id);
                if (el && !el.innerHTML.trim()) el.innerHTML = html;
            });
        }

        function safeRender(name, fn) {
            try {
                fn();
            } catch (err) {
                console.error(`[QUBIT render error] ${name}:`, err);
            }
        }

        async function loadState() {
            const data = await api('/api/state');
            if (!data || !data.ok) {
                renderStateErrorBanner(data?.error || 'Server error while loading Q.U.B.I.T. data.');
                return;
            }
            window._lastStateLoadedAt = Date.now();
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
            const st = state.status || {};
            const stats = state.stats || {};
            const sbModel = document.getElementById('sidebar-model');
            if (sbModel) sbModel.textContent = st.model_label || 'QUBIT-v3.5 TURBO';
            if (typeof updateAgyRunnerButton === 'function') updateAgyRunnerButton(!!st.antigravity_runner_enabled);
            setBadge('badge-devtasks', stats.devtask_active || 0);
            setBadge('badge-tasks', (stats.pending_tasks || 0) + (stats.awaiting_approval || 0));
            setBadge('badge-emails', stats.unread_emails || 0);
            setBadge('badge-memories', stats.memories_count || 0);
            setBadge('badge-brain', stats.brain_sources_count || 0);
            setBadge('badge-youtube', stats.youtube_queue || 0);
            setBadge('badge-notifs', stats.unread_notifications || 0);

            const setTxt = (id, val) => { const e = document.getElementById(id); if (e) e.textContent = val; };
            setTxt('stat-approvals', stats.awaiting_approval || 0);
            setTxt('stat-completed', stats.completed_tasks || 0);
            setTxt('hud-stat-pending', stats.pending_tasks || 0);
            setTxt('hud-stat-approval', stats.awaiting_approval || 0);
            setTxt('hud-stat-emails', stats.unread_emails || 0);
            setTxt('hud-stat-yt', stats.youtube_queue || 0);

            safeRender('chat', renderChat);
            safeRender('devtasks', renderDevTasks);
            safeRender('tasks', renderTasks);
            safeRender('emails', renderEmails);
            safeRender('memories', renderMemories);
            safeRender('youtube', renderYoutube);
            safeRender('notifications', renderNotifications);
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
                btn.className = 'dt-filter-btn px-3 py-1 rounded-full border transition ' + (active
                    ? 'border-[#0052cc] bg-[#deebff] text-[#0052cc] font-semibold'
                    : 'border-[#dfe1e6] bg-white text-[#42526e] hover:bg-[#f4f5f7]');
            });
            renderDevTasks();
        }

        // ============================================================
        // CHART.JS HELPER + FRAMER-MOTION EXPANDABLE TABLE STATE
        // ============================================================
        window._qubitCharts = window._qubitCharts || {};
        window._openDevTaskRows = window._openDevTaskRows || new Set();
        window._openEmailRows = window._openEmailRows || new Set();

        function renderQubitChart(canvasId, config) {
            if (!window.Chart) return;
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const isDark = document.body.classList.contains('qubit-dark');
            Chart.defaults.color = isDark ? '#94a3b8' : '#475569';
            Chart.defaults.borderColor = isDark ? '#1e293b' : '#e2e8f0';
            if (config?.data?.datasets && config.type === 'doughnut') {
                config.data.datasets.forEach(ds => {
                    ds.borderColor = isDark ? '#111827' : '#ffffff';
                });
            }
            if (config?.options?.scales) {
                Object.values(config.options.scales).forEach(s => {
                    if (s.grid && s.grid.display !== false) {
                        s.grid.color = isDark ? '#1e293b' : '#e2e8f0';
                    }
                    s.ticks = { ...(s.ticks || {}), color: isDark ? '#94a3b8' : '#475569' };
                });
            }
            if (config?.options?.plugins?.legend) {
                config.options.plugins.legend.labels = {
                    ...(config.options.plugins.legend.labels || {}),
                    color: isDark ? '#cbd5e1' : '#334155',
                };
            }
            if (window._qubitCharts[canvasId]) {
                try { window._qubitCharts[canvasId].destroy(); } catch (_) {}
            }
            window._qubitCharts[canvasId] = new Chart(canvas.getContext('2d'), config);
        }

        function toggleDevTaskRow(id) {
            const key = String(id);
            if (window._openDevTaskRows.has(key)) window._openDevTaskRows.delete(key);
            else window._openDevTaskRows.add(key);
            renderDevTasks();
        }

        function toggleEmailRow(id) {
            const key = String(id);
            if (window._openEmailRows.has(key)) window._openEmailRows.delete(key);
            else window._openEmailRows.add(key);
            renderEmails();
        }

        function renderDevTasks() {
            const el = document.getElementById('devtasks-list');
            const kpiEl = document.getElementById('devtasks-kpis');
            if (!el || !state) return;

            const counts = state.devtask_counts || {};
            ['pending', 'in_progress', 'on_hold', 'under_review', 'completed'].forEach(k => {
                const sp = document.getElementById('dt-cnt-' + k);
                if (sp) sp.textContent = counts[k] !== undefined ? `(${counts[k]})` : '';
            });

            const all = state.dev_tasks || [];
            const cPending = all.filter(t => t.status === 'pending').length;
            const cProg = all.filter(t => t.status === 'in_progress').length;
            const cHold = all.filter(t => t.status === 'on_hold').length;
            const cRev = all.filter(t => t.status === 'under_review').length;
            const cDone = all.filter(t => t.status === 'completed').length;
            const cActive = cPending + cProg + cHold + cRev;

            if (kpiEl) {
                kpiEl.innerHTML = [
                    ['Active Tasks', cActive, '#0052cc', 'In pipeline'],
                    ['Pending', cPending, '#f59e0b', 'Waiting start'],
                    ['In Progress / Review', cProg + cRev, '#6366f1', `${cProg} working • ${cRev} review`],
                    ['Completed', cDone, '#10b981', 'Synced total'],
                ].map(([label, val, color, sub], i) => `
                    <div class="q-kpi-card fm-card" style="--kpi-accent:${color}; animation-delay:${i * 45}ms;">
                        <div class="text-[11px] font-semibold text-[#64748b] uppercase tracking-wider">${label}</div>
                        <div class="text-2xl font-bold text-[#0f172a] mt-1">${val}</div>
                        <div class="text-[11px] text-[#64748b] mt-0.5">${sub}</div>
                    </div>
                `).join('');
            }

            // Status Doughnut Chart
            renderQubitChart('chart-devtasks-status', {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'In Progress', 'On Hold', 'Under Review', 'Completed'],
                    datasets: [{
                        data: [cPending, cProg, cHold, cRev, cDone],
                        backgroundColor: ['#f59e0b', '#3b82f6', '#94a3b8', '#8b5cf6', '#10b981'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    animation: { duration: 750, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } },
                    },
                },
            });

            // Type / Category Bar Chart
            const typeMap = {};
            all.forEach(t => {
                const k = (t.task_type || t.priority || 'General').toString().trim() || 'General';
                typeMap[k] = (typeMap[k] || 0) + 1;
            });
            const typeLabels = Object.keys(typeMap).slice(0, 8);
            renderQubitChart('chart-devtasks-type', {
                type: 'bar',
                data: {
                    labels: typeLabels.length ? typeLabels : ['No Data'],
                    datasets: [{
                        label: 'Tasks',
                        data: typeLabels.length ? typeLabels.map(k => typeMap[k]) : [0],
                        backgroundColor: 'rgba(0, 82, 204, 0.82)',
                        borderRadius: 6,
                        maxBarThickness: 38,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 750, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } }, grid: { color: '#e2e8f0' } },
                        x: { ticks: { font: { size: 11 } }, grid: { display: false } },
                    },
                },
            });

            const filtered = all.filter(t => {
                if (devTaskFilter === 'active') return ['pending', 'in_progress', 'on_hold', 'under_review'].includes(t.status);
                return t.status === devTaskFilter;
            });

            if (!filtered.length) {
                const completedCount = all.filter(t => t.status === 'completed').length;
                const hint = (devTaskFilter === 'active' && completedCount > 0)
                    ? `No active DevTasks — <button type="button" onclick="setDevTaskFilter('completed')" class="text-[#0052cc] font-semibold underline">View ${completedCount} Completed</button>`
                    : `No tasks in this view — click <strong>↻ Sync Active Tasks</strong> above.`;
                el.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#5e6c84]">${hint}</div>`;
                return;
            }

            const statusOpts = [
                ['pending', 'Pending'],
                ['in_progress', 'In Progress'],
                ['on_hold', 'On Hold'],
                ['under_review', 'Under Review'],
                ['completed', 'Completed'],
            ];

            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th class="w-24">ID</th>
                                <th>Task &amp; Client</th>
                                <th class="w-28">Type</th>
                                <th class="w-24">Priority</th>
                                <th class="w-36">Status</th>
                                <th class="w-36">Deadline</th>
                                <th class="w-52">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filtered.map((t, idx) => {
                                const isOpen = window._openDevTaskRows.has(String(t.external_id)) || !!t.ai_solution_plan;
                                const pColor = /high|urgent|critical/i.test(t.priority || '')
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : 'bg-amber-50 text-amber-700 border-amber-200';
                                return `
                                <tr class="q-row-data fm-row" style="--row-i:${idx};">
                                    <td class="whitespace-nowrap">
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#deebff] text-[#0052cc]">DEV-${esc(t.external_id)}</span>
                                    </td>
                                    <td class="min-w-[230px]">
                                        <a href="${esc(t.portal_url || '#')}" target="_blank" class="font-semibold text-[13px] text-[#0f172a] hover:text-[#0052cc] hover:underline block leading-snug">${esc(t.title)}</a>
                                        <div class="text-[11px] text-[#64748b] mt-0.5 flex flex-wrap gap-2">
                                            ${t.client_name ? `<span class="font-medium text-[#334155]">🏢 ${esc(t.client_name)}</span>` : ''}
                                            ${t.client_url ? `<a href="${esc(t.client_url)}" target="_blank" class="text-[#0052cc] hover:underline">Link ↗</a>` : ''}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        ${t.task_type ? `<span class="q-pill bg-slate-100 text-slate-700 border-slate-200">${esc(t.task_type)}</span>` : '<span class="text-[#94a3b8]">—</span>'}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        ${t.priority ? `<span class="q-pill ${pColor}">${esc(t.priority)}</span>` : '<span class="text-[#94a3b8]">Normal</span>'}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <select onchange="changeDevTaskStatus(${t.external_id}, this.value)" class="px-2 py-1 native-input text-[11.5px] font-semibold text-[#172b4d] bg-[#f8fafc] w-full">
                                            ${statusOpts.map(([val, lbl]) => `<option value="${val}" ${t.status === val ? 'selected' : ''}>${lbl}</option>`).join('')}
                                        </select>
                                    </td>
                                    <td class="whitespace-nowrap text-[11.5px]">
                                        ${t.deadline_text
                                            ? `<div class="font-semibold text-rose-600">${esc(t.deadline_text)}</div>${t.deadline_relative ? `<div class="text-[10.5px] text-[#64748b]">${esc(t.deadline_relative)}</div>` : ''}`
                                            : '<span class="text-[#94a3b8]">—</span>'}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" onclick="toggleDevTaskRow(${t.external_id})" class="text-[11px] px-2 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#334155] font-medium">${isOpen ? '▲ Hide' : '▼ Scope'}</button>
                                            <button type="button" onclick="inspectDevTask(${t.external_id})" title="Fetch full details" class="text-[11px] px-2 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#334155] font-medium">🔍</button>
                                            <button type="button" onclick="analyzeDevTask(${t.external_id})" class="text-[11px] px-2.5 py-1 jira-btn-primary">✨ AI Plan</button>
                                        </div>
                                    </td>
                                </tr>
                                ${isOpen ? `
                                <tr class="q-row-expand">
                                    <td colspan="7" class="space-y-2.5">
                                        ${t.description ? `<div class="text-xs text-[#1e293b] bg-white border border-[#cbd5e1] rounded-lg p-3 whitespace-pre-wrap"><div class="text-[10px] font-bold text-[#64748b] uppercase tracking-wider mb-1">Description &amp; Problem Scope</div>${esc(t.description)}</div>` : ''}
                                        ${t.ai_solution_plan ? `<div class="text-xs text-[#1e293b] bg-[#eff6ff] border border-[#bfdbfe] border-l-4 border-l-[#0052cc] rounded-lg p-3 whitespace-pre-wrap"><div class="text-[10px] font-bold text-[#0052cc] uppercase tracking-wider mb-1">✨ Q.U.B.I.T. AI Execution Plan</div>${esc(t.ai_solution_plan)}</div>` : ''}
                                        <div class="flex gap-2">
                                            <input id="dt-comment-${t.external_id}" type="text" placeholder="Add a comment on #${esc(t.external_id)}..." class="flex-1 px-3 py-1.5 native-input text-xs bg-white">
                                            <button type="button" onclick="postDevTaskComment(${t.external_id})" class="text-xs px-3.5 py-1.5 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#0f172a] font-semibold">💬 Post</button>
                                        </div>
                                    </td>
                                </tr>
                                ` : ''}
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>`;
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
            const kpiEl = document.getElementById('tasks-kpis');
            if (!el || !state) return;
            const list = state.tasks || [];

            const cPending = list.filter(t => ['pending', 'scheduled'].includes(t.status)).length;
            const cAppr = list.filter(t => t.status === 'awaiting_approval').length;
            const cDone = list.filter(t => t.status === 'completed').length;
            const cFail = list.filter(t => t.status === 'failed').length;

            if (kpiEl) {
                kpiEl.innerHTML = [
                    ['Total Protocols', list.length, '#475569', 'All tasks'],
                    ['Pending / Scheduled', cPending, '#dc4c3e', 'Queued auto-run'],
                    ['Awaiting Approval', cAppr, '#f59e0b', 'Needs review'],
                    ['Completed', cDone, '#10b981', `${cFail} failed`],
                ].map(([lbl, val, col, sub], i) => `
                    <div class="q-kpi-card fm-card" style="--kpi-accent:${col}; animation-delay:${i * 45}ms;">
                        <div class="text-[11px] font-semibold text-[#64748b] uppercase tracking-wider">${lbl}</div>
                        <div class="text-2xl font-bold text-[#0f172a] mt-1">${val}</div>
                        <div class="text-[11px] text-[#64748b] mt-0.5">${sub}</div>
                    </div>
                `).join('');
            }

            renderQubitChart('chart-tasks-status', {
                type: 'bar',
                data: {
                    labels: ['Pending', 'Approval', 'Completed', 'Failed'],
                    datasets: [{
                        label: 'Tasks',
                        data: [cPending, cAppr, cDone, cFail],
                        backgroundColor: ['#f97316', '#f59e0b', '#10b981', '#ef4444'],
                        borderRadius: 6,
                        maxBarThickness: 42,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 700, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: '#e2e8f0' } },
                        x: { ticks: { font: { size: 11 } }, grid: { display: false } },
                    },
                },
            });

            if (!list.length) {
                el.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#666666]">All caught up! Add a task or reminder above.</div>`;
                return;
            }
            const colors = {
                awaiting_approval: 'bg-amber-50 text-amber-700 border-amber-300',
                scheduled: 'bg-blue-50 text-blue-700 border-blue-200',
                pending: 'bg-orange-50 text-orange-700 border-orange-200',
                completed: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                failed: 'bg-rose-50 text-rose-700 border-rose-200',
                cancelled: 'bg-slate-100 text-slate-600 border-slate-200',
            };
            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th class="w-12 text-center">#</th>
                                <th>Task Title</th>
                                <th class="w-32">Type</th>
                                <th class="w-40">Scheduled</th>
                                <th class="w-36">Status</th>
                                <th>Notes / Log</th>
                                <th class="w-40">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map((t, idx) => `
                            <tr class="q-row-data fm-row" style="--row-i:${idx};">
                                <td class="text-center font-mono text-[11px] text-[#64748b]">${idx + 1}</td>
                                <td class="min-w-[180px] font-semibold text-[#0f172a] ${t.status === 'completed' ? 'line-through text-slate-400' : ''}">${esc(t.title)}</td>
                                <td class="whitespace-nowrap"><span class="q-pill bg-slate-100 text-slate-700 border-slate-200 uppercase">${esc(t.type)}</span></td>
                                <td class="whitespace-nowrap text-[11.5px] text-[#475569]">${t.scheduled_at ? new Date(t.scheduled_at).toLocaleString() : '<span class="text-[#94a3b8]">—</span>'}</td>
                                <td class="whitespace-nowrap"><span class="q-pill uppercase ${colors[t.status] || 'bg-slate-50 border-slate-200 text-slate-600'}">${esc(t.status)}</span></td>
                                <td class="text-[11.5px] text-[#475569] min-w-[160px] whitespace-pre-wrap">${t.description ? esc(t.description) : ''}${t.result_log ? `<div class="text-emerald-700 font-medium mt-0.5">✓ ${esc(t.result_log)}</div>` : (!t.description ? '<span class="text-[#94a3b8]">—</span>' : '')}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex flex-wrap gap-1.5">
                                        ${t.status === 'awaiting_approval' ? `
                                            <button onclick="approveTask(${t.id})" class="text-[11px] font-semibold px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white">✓ Approve</button>
                                            <button onclick="rejectTask(${t.id})" class="text-[11px] font-medium px-2 py-1 rounded-md bg-rose-50 border border-rose-200 text-rose-600 hover:bg-rose-100">Decline</button>
                                        ` : ''}
                                        ${['pending','scheduled','failed'].includes(t.status) ? `
                                            <button onclick="runTaskNow(${t.id})" class="text-[11px] font-medium px-2.5 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#0f172a]">▶ Run</button>
                                        ` : ''}
                                        <button onclick="deleteTask(${t.id})" class="text-[11px] px-2 py-1 rounded-md border border-transparent hover:bg-rose-50 text-slate-400 hover:text-rose-600">✕</button>
                                    </div>
                                </td>
                            </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>`;
        }

        function renderEmails() {
            const el = document.getElementById('emails-list');
            const kpiEl = document.getElementById('emails-kpis');
            const cntEl = document.getElementById('gmail-inbox-count');
            const q = (document.getElementById('gmail-search-input')?.value || '').trim().toLowerCase();
            const all = state.emails || [];
            if (cntEl) cntEl.textContent = all.length;

            const cUnread = all.filter(e => e.status === 'unread').length;
            const cDraft = all.filter(e => e.status === 'draft_ready' || e.status === 'summarized').length;
            const cReplied = all.filter(e => e.status === 'replied').length;

            if (kpiEl) {
                kpiEl.innerHTML = [
                    ['Total Inbox', all.length, '#1a73e8'],
                    ['Unread', cUnread, '#ea4335'],
                    ['AI Drafts Ready', cDraft, '#f59e0b'],
                    ['Replied', cReplied, '#10b981'],
                ].map(([lbl, val, col], i) => `
                    <div class="q-kpi-card fm-card" style="--kpi-accent:${col}; animation-delay:${i * 40}ms;">
                        <div class="text-[10.5px] font-semibold text-[#64748b] uppercase tracking-wider">${lbl}</div>
                        <div class="text-xl font-bold text-[#0f172a] mt-0.5">${val}</div>
                    </div>
                `).join('');
            }

            const filtered = all.filter(e => {
                if (!q) return true;
                return (e.subject || '').toLowerCase().includes(q)
                    || (e.from_name || '').toLowerCase().includes(q)
                    || (e.from_email || '').toLowerCase().includes(q)
                    || (e.body || e.snippet || '').toLowerCase().includes(q);
            });

            if (!filtered.length) {
                el.innerHTML = `<div class="q-table-wrap p-12 text-center text-xs text-[#5f6368]">Your Primary inbox is empty — click <strong>↻ Sync Inbox</strong> or <strong>+ Test Email</strong> above.</div>`;
                return;
            }
            const avatarColors = ['#1a73e8', '#ea4335', '#34a853', '#f59e0b', '#9334e6', '#00897b'];
            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th class="w-12 text-center">#</th>
                                <th class="w-56">Sender</th>
                                <th>Subject &amp; Preview</th>
                                <th class="w-28">Status</th>
                                <th class="w-52">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filtered.map((e, idx) => {
                                const senderLabel = (e.from_name || e.from_email || 'G').trim();
                                const initial = senderLabel.charAt(0).toUpperCase();
                                const bg = avatarColors[idx % avatarColors.length];
                                const isReplied = e.status === 'replied';
                                const isOpen = window._openEmailRows.has(String(e.id));
                                return `
                                <tr class="q-row-data fm-row" style="--row-i:${idx};">
                                    <td class="text-center font-mono text-[11px] text-[#64748b]">${idx + 1}</td>
                                    <td>
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-full text-white font-semibold text-xs flex items-center justify-center shrink-0" style="background:${bg};">${esc(initial)}</div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-[12.5px] text-[#0f172a] truncate">${esc(e.from_name || 'Sender')}</div>
                                                <div class="text-[11px] text-[#64748b] truncate">${esc(e.from_email)}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="min-w-[240px]">
                                        <div class="font-semibold text-[13px] text-[#0f172a]">${esc(e.subject)}</div>
                                        <div class="text-[11.5px] text-[#64748b] line-clamp-1 mt-0.5">${esc(e.ai_summary || e.snippet || e.body || '')}</div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <span class="q-pill uppercase ${isReplied ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-[#e8f0fe] text-[#1967d2] border-[#bfdbfe]'}">${esc(e.status)}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" onclick="toggleEmailRow(${e.id})" class="text-[11px] px-2.5 py-1 rounded-full border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#334155] font-medium">${isOpen ? '▲ Close' : '▼ Read & Reply'}</button>
                                            <button type="button" onclick="analyzeEmail(${e.id}); window._openEmailRows.add('${e.id}');" class="text-[11px] px-2.5 py-1 gmail-btn-ghost">✨ AI Draft</button>
                                        </div>
                                    </td>
                                </tr>
                                ${isOpen ? `
                                <tr class="q-row-expand">
                                    <td colspan="5" class="space-y-3">
                                        <div class="text-[12.5px] text-[#1e293b] bg-white border border-[#cbd5e1] rounded-lg p-3.5 whitespace-pre-wrap leading-relaxed">${esc(e.body || e.snippet)}</div>
                                        ${e.ai_summary ? `<div class="text-xs p-3 rounded-lg bg-[#e8f0fe] border border-[#bfdbfe] text-[#174ea6]"><strong>✨ Q.U.B.I.T. Summary:</strong> ${esc(e.ai_summary)}</div>` : ''}
                                        ${!isReplied ? `
                                            <div class="space-y-2">
                                                <textarea id="reply-box-${e.id}" rows="3" placeholder="Write a reply or click ✨ AI Draft..." class="w-full px-3 py-2 native-input text-xs bg-white">${esc(e.ai_draft_reply || '')}</textarea>
                                                <button type="button" onclick="sendEmailReply(${e.id})" class="text-xs px-5 py-2 gmail-btn-primary inline-flex items-center gap-1.5">📨 Send Reply</button>
                                            </div>
                                        ` : `<div class="text-xs font-semibold text-emerald-700">✓ Replied via Gmail</div>`}
                                    </td>
                                </tr>
                                ` : ''}
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>`;
        }

        let uploadQueueFilter = 'all';

        function setUploadQueueFilter(filter) {
            uploadQueueFilter = filter;
            document.querySelectorAll('.uq-filter-btn').forEach(btn => {
                const f = btn.dataset.uqFilter;
                const active = f === filter;
                if (active) {
                    btn.className = 'uq-filter-btn px-2.5 py-1 rounded-full text-[11px] font-semibold border ' + (
                        f === 'youtube' ? 'border-[#cc0000] bg-[#cc0000] text-white' :
                        f === 'facebook' ? 'border-[#1877f2] bg-[#1877f2] text-white' :
                        'border-[#0f0f0f] bg-[#0f0f0f] text-white'
                    );
                } else {
                    btn.className = 'uq-filter-btn px-2.5 py-1 rounded-full text-[11px] font-semibold border border-[#e5e5e5] bg-white hover:bg-gray-50 ' + (
                        f === 'youtube' ? 'text-[#cc0000]' :
                        f === 'facebook' ? 'text-[#1877f2]' :
                        'text-[#0f0f0f]'
                    );
                }
            });
            renderYoutube();
        }

        function renderYoutube() {
            const el = document.getElementById('youtube-list');
            if (!el || !state) return;
            const list = (state.youtube_uploads || []).filter(u => {
                if (uploadQueueFilter === 'all') return true;
                const plats = Array.isArray(u.platforms) && u.platforms.length ? u.platforms : ['youtube'];
                return plats.includes(uploadQueueFilter);
            });
            if (!list.length) {
                const lbl = uploadQueueFilter === 'all' ? 'videos' : (uploadQueueFilter === 'youtube' ? 'YouTube videos' : 'Facebook videos');
                el.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#606060]">No ${lbl} queued yet. Use the Studio form on the left to queue your next upload!</div>`;
                return;
            }
            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th>Video Title</th>
                                <th class="w-28">YT Status</th>
                                <th class="w-28">FB Status</th>
                                <th class="w-36">Schedule</th>
                                <th class="w-36">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map((u, idx) => {
                                const plats = Array.isArray(u.platforms) && u.platforms.length ? u.platforms : ['youtube'];
                                const needsLaunch = (plats.includes('youtube') && u.status !== 'uploaded') || (plats.includes('facebook') && u.facebook_status !== 'uploaded');
                                return `
                                <tr class="q-row-data fm-row" style="--row-i:${idx};">
                                    <td class="min-w-[200px]">
                                        <div class="font-semibold text-[#0f172a]">${esc(u.title)}</div>
                                        ${u.tags && u.tags.length ? `<div class="text-[11px] text-[#065fd4] mt-0.5 truncate">${u.tags.slice(0, 4).map(tag => '#' + esc(tag)).join(' ')}</div>` : ''}
                                        <div class="flex flex-wrap gap-2 mt-1">
                                            ${u.youtube_video_id ? `<a href="https://youtu.be/${esc(u.youtube_video_id)}" target="_blank" class="text-[11px] font-semibold text-[#cc0000] hover:underline">▶ YouTube ↗</a>` : ''}
                                            ${u.facebook_video_id ? `<a href="https://www.facebook.com/watch/?v=${esc(u.facebook_video_id)}" target="_blank" class="text-[11px] font-semibold text-[#1877f2] hover:underline">📘 Facebook ↗</a>` : ''}
                                        </div>
                                        ${u.error_message ? `<div class="text-[11px] text-rose-600 mt-1">YT Error: ${esc(u.error_message)}</div>` : ''}
                                        ${u.facebook_error_message ? `<div class="text-[11px] text-rose-600 mt-1">FB Error: ${esc(u.facebook_error_message)}</div>` : ''}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        ${plats.includes('youtube') ? `<span class="q-pill bg-red-50 text-[#cc0000] border-red-200 uppercase">${esc((u.status || 'draft'))}</span>` : '<span class="text-[#94a3b8]">—</span>'}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        ${plats.includes('facebook') ? `<span class="q-pill bg-blue-50 text-[#1877f2] border-blue-200 uppercase">${esc((u.facebook_status || 'draft'))}</span>` : '<span class="text-[#94a3b8]">—</span>'}
                                    </td>
                                    <td class="whitespace-nowrap text-[11.5px] text-[#475569]">${u.scheduled_at ? new Date(u.scheduled_at).toLocaleString() : '<span class="text-[#94a3b8]">Instant</span>'}</td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex gap-1.5">
                                            ${needsLaunch ? `<button onclick="publishYoutube(${u.id})" class="text-[11px] px-2.5 py-1 yt-btn-red">⬆ Publish</button>` : ''}
                                            <button onclick="deleteYoutube(${u.id})" class="text-[11px] px-2 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-rose-50 text-slate-500 hover:text-rose-600">✕</button>
                                        </div>
                                    </td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>
                </div>`;
        }

        function renderNotifications() {
            const el = document.getElementById('notifications-list');
            const kpiEl = document.getElementById('notifications-kpis');
            if (!el || !state) return;
            const list = state.notifications || [];
            const cUnread = list.filter(n => !n.is_read).length;
            const cRead = list.length - cUnread;

            if (kpiEl) {
                kpiEl.innerHTML = [
                    ['Total Alerts', list.length, '#6366f1'],
                    ['Unread', cUnread, '#ff3b30'],
                    ['Read', cRead, '#10b981'],
                ].map(([lbl, val, col], i) => `
                    <div class="q-kpi-card fm-card" style="--kpi-accent:${col}; animation-delay:${i * 45}ms;">
                        <div class="text-[11px] font-semibold text-[#64748b] uppercase tracking-wider">${lbl}</div>
                        <div class="text-2xl font-bold text-[#0f172a] mt-0.5">${val}</div>
                    </div>
                `).join('');
            }

            if (!list.length) {
                el.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#6e6e73]">No notifications yet.</div>`;
                return;
            }
            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th class="w-24">Status</th>
                                <th class="w-60">Alert Title</th>
                                <th>Message Details</th>
                                <th class="w-44">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map((n, idx) => `
                            <tr class="q-row-data fm-row ${n.is_read ? '' : 'bg-blue-50/30'}" style="--row-i:${idx};">
                                <td class="whitespace-nowrap">
                                    <span class="q-pill ${n.is_read ? 'bg-slate-100 text-slate-600 border-slate-200' : 'bg-blue-50 text-[#0071e3] border-blue-200'}">${n.is_read ? 'Read' : '● New'}</span>
                                </td>
                                <td class="font-semibold text-[#0f172a]">${esc(n.title)}</td>
                                <td class="text-xs text-[#334155] whitespace-pre-wrap leading-relaxed min-w-[240px]">${esc(n.message)}</td>
                                <td class="whitespace-nowrap font-mono text-[11px] text-[#64748b]">${n.created_at ? new Date(n.created_at).toLocaleString() : '—'}</td>
                            </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>`;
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

        // === Social Analytics Studio State (YouTube Studio + Meta Professional Dashboard) ===
        window._saState = {
            mode: 'overview',
            ytSub: 'overview',
            ytMetric: 'views',
            analytics: null,
            creator: null,
            history: null,
        };

        function switchAnalyticsMode(mode) {
            window._saState.mode = mode;
            document.querySelectorAll('#tab-analytics .studio-pill').forEach(b => {
                b.classList.toggle('active', b.dataset.mode === mode);
            });
            ['overview', 'youtube', 'facebook', 'archive'].forEach(m => {
                const el = document.getElementById('view-' + m);
                if (el) el.classList.toggle('hidden', m !== mode);
            });
            if (mode === 'youtube') renderYouTubeStudioView();
            if (mode === 'facebook') renderFacebookDashboardView();
            if (mode === 'archive') renderArchiveTable();
        }

        function switchYtSubtab(sub) {
            window._saState.ytSub = sub;
            document.querySelectorAll('#tab-analytics .yt-subtab').forEach(b => {
                b.classList.toggle('active', b.dataset.ytSub === sub);
            });
            ['overview', 'content', 'audience'].forEach(s => {
                const el = document.getElementById('yt-sub-' + s);
                if (el) el.classList.toggle('hidden', s !== sub);
            });
        }

        function selectYtMetric(metric) {
            window._saState.ytMetric = metric;
            document.querySelectorAll('#tab-analytics .yt-metric-card').forEach(c => {
                c.classList.toggle('active', c.dataset.ytMetric === metric);
            });
            renderYtStudioChart();
        }

        function renderAreaChartSvg(points, color, labelFormatter, height = 210) {
            if (!points || !points.length) {
                return `<div class="py-10 text-center text-xs text-white/45">No daily points yet — save daily snapshots or enable platform Analytics API.</div>`;
            }
            const W = 740, H = height, PL = 50, PR = 20, PT = 18, PB = 28;
            const iw = W - PL - PR, ih = H - PT - PB;
            const maxV = Math.max(1, ...points.map(p => p.value || 0));
            const xAt = (i) => points.length === 1 ? PL + iw / 2 : PL + (i / (points.length - 1)) * iw;
            const yAt = (v) => PT + ih - ((v || 0) / maxV) * ih;
            const line = points.map((p, i) => `${xAt(i).toFixed(1)},${yAt(p.value).toFixed(1)}`).join(' ');
            const area = `${xAt(0).toFixed(1)},${PT + ih} ${line} ${xAt(points.length - 1).toFixed(1)},${PT + ih}`;
            const gid = 'grad_' + color.replace(/[^a-z0-9]/gi, '');

            let grid = '';
            for (let g = 0; g <= 3; g++) {
                const gv = (maxV * g) / 3;
                const gy = yAt(gv).toFixed(1);
                grid += `<line x1="${PL}" y1="${gy}" x2="${W - PR}" y2="${gy}" stroke="rgba(255,255,255,0.09)" stroke-dasharray="3 3"/>`;
                grid += `<text x="${PL - 8}" y="${Number(gy) + 4}" text-anchor="end" fill="#999" font-size="10">${esc(labelFormatter ? labelFormatter(gv) : fmtNum(Math.round(gv)))}</text>`;
            }
            const step = Math.max(1, Math.ceil(points.length / 7));
            let xl = '';
            for (let i = 0; i < points.length; i += step) {
                xl += `<text x="${xAt(i).toFixed(1)}" y="${H - 8}" text-anchor="middle" fill="#999" font-size="10">${esc(String(points[i].label || '').slice(5))}</text>`;
            }
            const dots = points.map((p, i) => `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(p.value).toFixed(1)}" r="3.5" fill="${color}"><title>${esc(p.label)}: ${esc(labelFormatter ? labelFormatter(p.value) : fmtNum(p.value))}</title></circle>`).join('');

            return `<svg viewBox="0 0 ${W} ${H}" class="w-full h-auto max-h-[${height + 20}px]">
                <defs><linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="${color}" stop-opacity="0.32"/><stop offset="100%" stop-color="${color}" stop-opacity="0.02"/></linearGradient></defs>
                ${grid}
                ${points.length > 1 ? `<polygon points="${area}" fill="url(#${gid})"/><polyline fill="none" stroke="${color}" stroke-width="2.5" points="${line}"/>` : ''}
                ${dots}${xl}
            </svg>`;
        }

        function renderTrendSvg(daily) {
            const el = document.getElementById('analytics-trend-chart');
            if (!el) return;
            if (!daily || !daily.length) {
                el.innerHTML = `<div class="py-8 text-center text-xs text-white/45">Save snapshots daily to build your cross-platform growth curve!</div>`;
                return;
            }
            const W = 760, H = 195, PL = 48, PR = 18, PT = 16, PB = 28;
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
                grid += `<line x1="${PL}" y1="${gy}" x2="${W - PR}" y2="${gy}" stroke="rgba(255,255,255,0.08)" stroke-dasharray="3 3"/>`;
                grid += `<text x="${PL - 6}" y="${Number(gy) + 3}" text-anchor="end" fill="#999" font-size="10">${fmtNum(gv)}</text>`;
            }
            const step = Math.max(1, Math.ceil(daily.length / 7));
            let xLabels = '';
            for (let i = 0; i < daily.length; i += step) {
                xLabels += `<text x="${xAt(i).toFixed(1)}" y="${H - 8}" text-anchor="middle" fill="#999" font-size="10">${daily[i].date.slice(5)}</text>`;
            }
            const fbDots = daily.map((d, i) => `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(d.fb_views || 0).toFixed(1)}" r="3.5" fill="#2e89ff"><title>${d.date}: FB ${fmtNum(d.fb_views)} views</title></circle>`).join('');
            const ytDots = daily.map((d, i) => `<circle cx="${xAt(i).toFixed(1)}" cy="${yAt(d.yt_views || 0).toFixed(1)}" r="3.5" fill="#ff4e45"><title>${d.date}: YT ${fmtNum(d.yt_views)} views</title></circle>`).join('');

            el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" class="w-full h-auto max-h-[215px]">
                ${grid}
                ${daily.length > 1 ? `<polyline fill="none" stroke="#2e89ff" stroke-width="2.5" points="${fbPts}"/>` : ''}
                ${daily.length > 1 ? `<polyline fill="none" stroke="#ff4e45" stroke-width="2.5" points="${ytPts}"/>` : ''}
                ${fbDots}${ytDots}${xLabels}
            </svg>`;
        }

        function renderRetentionSvg(curve, dropOff) {
            if (!curve || curve.length < 2) {
                return `<div class="p-6 text-center text-xs text-white/55 border border-dashed border-white/15 rounded-lg">Retention graph will appear once platform gathers watch data (24–48h after posting / requires Analytics or read_insights permission).</div>`;
            }
            const W = 680, H = 205, PL = 42, PR = 18, PT = 16, PB = 30;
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
                xl += `<text x="${xAt(i).toFixed(1)}" y="${H - 9}" text-anchor="middle" fill="#aaa" font-size="10">${lbl}</text>`;
            }
            let yl = '';
            for (const p of [0, 25, 50, 75, 100]) {
                const y = yAt(p).toFixed(1);
                yl += `<line x1="${PL}" y1="${y}" x2="${W - PR}" y2="${y}" stroke="rgba(255,255,255,0.09)" stroke-dasharray="2 3"/>`;
                yl += `<text x="${PL - 6}" y="${Number(y) + 3}" text-anchor="end" fill="#aaa" font-size="10">${p}%</text>`;
            }
            return `<svg viewBox="0 0 ${W} ${H}" class="w-full h-auto">
                ${yl}${dropHighlight}
                <polygon points="${area}" fill="rgba(62,166,255,0.18)"/>
                <polyline fill="none" stroke="#3ea6ff" stroke-width="2.8" points="${pts}"/>
                ${xl}
            </svg>`;
        }

        function renderYtStudioChart() {
            const box = document.getElementById('yt-studio-chart');
            if (!box) return;
            const yt = window._saState.creator?.youtube_studio || {};
            const metric = window._saState.ytMetric || 'views';
            const daily = yt.daily || [];
            if (daily.length) {
                const mapKey = { views: 'views', watch_hours: 'watch_minutes', subscribers: 'net_subs', avg_view: 'views' }[metric] || 'views';
                const color = { views: '#3ea6ff', watch_hours: '#a78bfa', subscribers: '#34d399', avg_view: '#fbbf24' }[metric] || '#3ea6ff';
                const pts = daily.map(d => ({ label: d.date, value: Number(d[mapKey] ?? 0) }));
                box.innerHTML = renderAreaChartSvg(pts, color, metric === 'watch_hours' ? v => (v / 60).toFixed(1) + 'h' : v => fmtNum(Math.round(v)), 215);
                return;
            }
            // Fallback to saved archive daily YT views when YouTube Analytics API isn't enabled yet
            const hist = (window._saState.history?.daily || []).map(d => ({ label: d.date, value: Number(d.yt_views || 0) }));
            if (hist.length) {
                box.innerHTML = `<div class="w-full space-y-2">
                    ${renderAreaChartSvg(hist, '#3ea6ff', v => fmtNum(Math.round(v)), 195)}
                    <div class="text-center text-[11px] text-[#aaaaaa]">Showing saved snapshot history (enable YouTube Analytics API for daily watch hours &amp; subs gained)</div>
                </div>`;
            } else {
                box.innerHTML = `<div class="py-10 text-center text-xs text-[#aaaaaa]">Enable "YouTube Analytics API" &amp; click RECONNECT GOOGLE in System Config to view daily Studio graphs.</div>`;
            }
        }

        function renderYouTubeStudioView() {
            const ytLive = window._saState.analytics?.youtube || {};
            const yt = window._saState.creator?.youtube_studio || {};
            const p = yt.period || {};
            const vids = ytLive.videos || [];
            const days = yt.days || 28;
            const totalViews = p.views !== null && p.views !== undefined ? p.views : (ytLive.channel?.total_views || vids.reduce((s, v) => s + (v.views || 0), 0));
            const subs = ytLive.channel?.subscribers ?? yt.lifetime?.subscribers ?? 0;

            document.getElementById('yt-studio-channel-badge').textContent = ytLive.channel?.title || yt.channel_title || 'Deshi Buzz BD';
            document.getElementById('yt-studio-headline').textContent = p.views !== null && p.views !== undefined
                ? `Your channel got ${fmtNum(p.views)} views in the last ${days} days`
                : `Your channel has ${fmtNum(totalViews)} total views`;
            document.getElementById('yt-studio-subhead').textContent = p.views !== null && p.views !== undefined
                ? `Live YouTube Analytics API data (${days}-day window)`
                : `Live YouTube Data API • Reconnect with YouTube Analytics API for 28-day watch hours & traffic sources`;

            const warnEl = document.getElementById('yt-studio-warn');
            if (yt.warnings && yt.warnings.length) {
                warnEl.classList.remove('hidden');
                warnEl.textContent = yt.warnings.join(' | ');
            } else {
                warnEl.classList.add('hidden');
            }

            document.getElementById('yt-tab-views').textContent = fmtNum(totalViews);
            document.getElementById('yt-tab-views-sub').textContent = p.views !== null ? `Last ${days}d` : 'Lifetime';
            document.getElementById('yt-tab-watch').textContent = p.watch_hours !== null && p.watch_hours !== undefined ? `${p.watch_hours}h` : '—';
            document.getElementById('yt-tab-watch-sub').textContent = p.watch_minutes ? `${fmtNum(Math.round(p.watch_minutes))} min` : 'Needs Analytics API';
            document.getElementById('yt-tab-subs').textContent = p.net_subs !== null && p.net_subs !== undefined ? `${p.net_subs >= 0 ? '+' : ''}${p.net_subs}` : fmtNum(subs);
            document.getElementById('yt-tab-subs-sub').textContent = p.subs_gained !== null && p.subs_gained !== undefined ? `+${p.subs_gained} / -${p.subs_lost || 0}` : `${fmtNum(subs)} total`;
            document.getElementById('yt-tab-avg').textContent = p.avg_view_seconds !== null && p.avg_view_seconds !== undefined ? fmtSec(p.avg_view_seconds) : '—';
            document.getElementById('yt-tab-avg-sub').textContent = p.avg_view_pct ? `${p.avg_view_pct}% avg watched` : 'Per view';

            renderYtStudioChart();

            // Realtime Sidebar
            document.getElementById('yt-rt-subs').textContent = fmtNum(subs);
            document.getElementById('yt-rt-views').textContent = fmtNum(totalViews);
            document.getElementById('yt-rt-period').textContent = p.views !== null ? `Last ${days} days` : 'Lifetime';
            document.getElementById('yt-rt-vcount').textContent = `${ytLive.channel?.video_count ?? vids.length} video(s)`;

            const maxRv = Math.max(1, ...vids.slice(0, 12).map(v => v.views || 0));
            document.getElementById('yt-rt-bars').innerHTML = vids.length
                ? vids.slice(0, 12).reverse().map(v => {
                    const h = Math.max(12, Math.round(((v.views || 0) / maxRv) * 100));
                    return `<div title="${esc(v.title)}: ${fmtNum(v.views)} views" class="flex-1 bg-[#3ea6ff] hover:bg-[#7cc4ff] rounded-t-sm transition-all" style="height:${h}%"></div>`;
                }).join('')
                : `<div class="w-full text-center text-[11px] text-[#777]">No uploads yet</div>`;

            document.getElementById('yt-rt-top').innerHTML = vids.slice(0, 4).map(v => `
                <div class="flex items-center gap-2.5">
                    ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" class="w-12 h-7 object-cover rounded shrink-0">` : `<div class="w-12 h-7 rounded bg-[#141414] shrink-0"></div>`}
                    <a href="${esc(v.url)}" target="_blank" class="text-xs text-white/90 hover:text-[#3ea6ff] line-clamp-1 flex-1">${esc(v.title)}</a>
                    <span class="text-xs font-medium text-white shrink-0">${fmtNum(v.views)}</span>
                </div>`).join('') || `<div class="text-xs text-[#777]">No videos yet</div>`;

            const totalLikes = vids.reduce((s, v) => s + (v.likes || 0), 0);
            const totalComments = vids.reduce((s, v) => s + (v.comments || 0), 0);
            document.getElementById('yt-eng-summary').innerHTML = `
                <div class="flex justify-between py-1 border-b border-white/5"><span>Likes</span><span class="text-white font-medium">${fmtNum(p.likes ?? totalLikes)}</span></div>
                <div class="flex justify-between py-1 border-b border-white/5"><span>Comments</span><span class="text-white font-medium">${fmtNum(p.comments ?? totalComments)}</span></div>
                <div class="flex justify-between py-1"><span>Shares</span><span class="text-white font-medium">${p.shares !== null && p.shares !== undefined ? fmtNum(p.shares) : '—'}</span></div>
            `;

            // Video Table HTML
            const buildYtTable = (items) => {
                if (!items.length) return `<div class="py-6 text-center text-xs text-[#aaaaaa]">No YouTube videos found.</div>`;
                return `<table class="w-full text-xs">
                    <thead class="text-[#aaaaaa] border-b border-white/10">
                        <tr><th class="py-2 text-left font-medium">Video</th><th class="py-2 text-right font-medium">Views</th><th class="py-2 text-right font-medium">Likes</th><th class="py-2 text-right font-medium">Comments</th><th class="py-2 text-right font-medium">Duration</th><th class="py-2 text-right font-medium"></th></tr>
                    </thead>
                    <tbody>${items.map(v => `
                        <tr class="border-b border-white/5 hover:bg-white/[0.03]">
                            <td class="py-2.5 pr-3">
                                <div class="flex items-center gap-3 min-w-[200px]">
                                    ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" class="w-20 h-11 object-cover rounded shrink-0">` : `<div class="w-20 h-11 rounded bg-[#141414] shrink-0"></div>`}
                                    <div class="min-w-0">
                                        <a href="${esc(v.url)}" target="_blank" class="text-white font-medium hover:text-[#3ea6ff] line-clamp-1">${esc(v.title)}</a>
                                        <div class="text-[11px] text-[#888]">${v.published_at ? new Date(v.published_at).toLocaleDateString() : ''}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2.5 text-right font-semibold text-white">${fmtNum(v.views)}</td>
                            <td class="py-2.5 text-right text-white/85">${fmtNum(v.likes)}</td>
                            <td class="py-2.5 text-right text-white/85">${fmtNum(v.comments)}</td>
                            <td class="py-2.5 text-right text-[#aaaaaa]">${fmtSec(v.duration_seconds)}</td>
                            <td class="py-2.5 pl-3 text-right"><button type="button" onclick="openDeepVideo('youtube','${esc(v.id)}','${encodeURIComponent(v.title || '')}')" class="px-2.5 py-1 rounded-full bg-[#3ea6ff]/15 hover:bg-[#3ea6ff]/25 text-[#3ea6ff] text-[11px] font-medium whitespace-nowrap">Analytics</button></td>
                        </tr>`).join('')}</tbody>
                </table>`;
            };
            document.getElementById('yt-top-content-table').innerHTML = buildYtTable(vids.slice(0, 5));
            document.getElementById('yt-all-content-table').innerHTML = buildYtTable(vids);

            // Traffic Sources
            const traffic = yt.traffic_sources || [];
            const maxT = Math.max(1, ...traffic.map(t => t.views || 0));
            document.getElementById('yt-traffic-bars').innerHTML = traffic.length
                ? traffic.map(t => `
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs"><span class="text-white/90">${esc((t.source || '').replace(/_/g, ' '))}</span><span class="text-[#3ea6ff] font-medium">${fmtNum(t.views)}</span></div>
                        <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden"><div class="h-full bg-[#3ea6ff] rounded-full" style="width:${Math.max(4, Math.round((t.views / maxT) * 100))}%"></div></div>
                    </div>`).join('')
                : `<div class="py-4 text-[#aaaaaa]">Traffic source breakdown will appear once YouTube Analytics API is enabled.</div>`;

            // Audience grid
            document.getElementById('yt-audience-grid').innerHTML = `
                <div class="rounded-lg bg-[#161616] p-3.5 border border-white/5"><div class="text-[11px] text-[#aaaaaa]">Total subscribers</div><div class="text-xl font-bold text-white mt-1">${fmtNum(subs)}</div></div>
                <div class="rounded-lg bg-[#161616] p-3.5 border border-white/5"><div class="text-[11px] text-[#aaaaaa]">Subs gained (${days}d)</div><div class="text-xl font-bold text-emerald-400 mt-1">${p.subs_gained !== null && p.subs_gained !== undefined ? '+' + p.subs_gained : '—'}</div></div>
                <div class="rounded-lg bg-[#161616] p-3.5 border border-white/5"><div class="text-[11px] text-[#aaaaaa]">Subs lost (${days}d)</div><div class="text-xl font-bold text-rose-400 mt-1">${p.subs_lost !== null && p.subs_lost !== undefined ? '-' + p.subs_lost : '—'}</div></div>
                <div class="rounded-lg bg-[#161616] p-3.5 border border-white/5"><div class="text-[11px] text-[#aaaaaa]">Avg view %</div><div class="text-xl font-bold text-[#3ea6ff] mt-1">${p.avg_view_pct ? p.avg_view_pct + '%' : '—'}</div></div>
            `;
        }

        function renderFacebookDashboardView() {
            const fbLive = window._saState.analytics?.facebook || {};
            const fb = window._saState.creator?.facebook_creator || {};
            const p = fb.period || {};
            const ct = fb.computed_totals || {};
            const pg = fbLive.page || {};
            const days = fb.days || 28;

            document.getElementById('fb-prof-name').textContent = pg.name || fb.page_name || 'Deshi Buzz BD';
            document.getElementById('fb-prof-meta').textContent = `${fmtNum(pg.followers || fb.followers || 0)} followers • ${fmtNum(pg.likes || fb.page_likes || 0)} page likes`;
            document.getElementById('fb-prof-period').textContent = `Last ${days} days`;
            if (pg.avatar) {
                document.getElementById('fb-page-avatar-wrap').innerHTML = `<img src="${esc(pg.avatar)}" class="w-full h-full object-cover">`;
            }

            const warnEl = document.getElementById('fb-prof-warn');
            if (fb.warnings && fb.warnings.length) {
                warnEl.classList.remove('hidden');
                warnEl.textContent = fb.warnings.join(' | ');
            } else {
                warnEl.classList.add('hidden');
            }

            document.getElementById('fb-kpi1-lbl').textContent = p.reach !== null && p.reach !== undefined ? 'Reach' : 'Total views (all reels)';
            document.getElementById('fb-kpi1-val').textContent = p.reach !== null && p.reach !== undefined ? fmtNum(p.reach) : fmtNum(ct.total_views || 0);
            document.getElementById('fb-kpi1-sub').textContent = p.reach !== null && p.reach !== undefined ? `Unique viewers (${days}d)` : `${ct.videos_analyzed || 0} reels analyzed`;

            document.getElementById('fb-kpi2-lbl').textContent = `Video views (${days}d)`;
            document.getElementById('fb-kpi2-val').textContent = fmtNum(p.video_views ?? ct.total_views ?? 0);
            document.getElementById('fb-kpi2-sub').textContent = `${p.recent_video_count || 0} recent uploads`;

            document.getElementById('fb-kpi3-lbl').textContent = 'Interactions';
            document.getElementById('fb-kpi3-val').textContent = fmtNum(p.engagement ?? ((ct.total_likes || 0) + (ct.total_comments || 0)));
            document.getElementById('fb-kpi3-sub').textContent = `${ct.engagement_rate ?? 0}% engagement rate`;

            document.getElementById('fb-kpi4-lbl').textContent = p.watch_hours !== null && p.watch_hours !== undefined ? 'Watch hours' : 'Avg views / reel';
            document.getElementById('fb-kpi4-val').textContent = p.watch_hours !== null && p.watch_hours !== undefined ? `${p.watch_hours}h` : fmtNum(ct.avg_views_per_video || 0);
            document.getElementById('fb-kpi4-sub').textContent = p.new_follows !== null && p.new_follows !== undefined ? `+${fmtNum(p.new_follows)} new follows` : `${fmtNum(ct.total_likes || 0)} total likes`;

            // Chart: daily insights area curve OR Top Reels horizontal bar chart
            const chartBox = document.getElementById('fb-prof-chart');
            const daily = fb.daily || [];
            if (daily.length > 0) {
                document.getElementById('fb-chart-title').textContent = `Views & Reach (${days} days)`;
                document.getElementById('fb-chart-sub').textContent = 'Daily Meta Page Insights';
                chartBox.innerHTML = renderAreaChartSvg(daily.map(d => ({ label: d.date, value: d.reach || d.video_views || 0 })), '#2e89ff', v => fmtNum(Math.round(v)), 215);
            } else {
                const topReels = [...(fbLive.videos || [])].sort((a, b) => (b.views || 0) - (a.views || 0)).slice(0, 7);
                document.getElementById('fb-chart-title').textContent = 'Top Performing Reels';
                document.getElementById('fb-chart-sub').textContent = 'Ranked by live views (exact daily curve unlocks once read_insights returns Page Insights)';
                if (topReels.length) {
                    const maxV = Math.max(1, ...topReels.map(r => r.views || 0));
                    chartBox.innerHTML = `<div class="w-full space-y-2.5">${topReels.map(r => {
                        const pct = Math.max(4, Math.round(((r.views || 0) / maxV) * 100));
                        const title = r.title || r.caption || 'Facebook Reel';
                        return `<div class="space-y-1 cursor-pointer group" onclick="openDeepVideo('facebook','${esc(r.id)}','${encodeURIComponent(title)}')">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-white/90 group-hover:text-[#7bb8ff] truncate max-w-[75%]">${esc(title)}</span>
                                <span class="text-[#7bb8ff] font-semibold shrink-0">${fmtNum(r.views)} views</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-white/10 overflow-hidden"><div class="h-full bg-gradient-to-r from-[#2e89ff] to-[#60a5fa] rounded-full" style="width:${pct}%"></div></div>
                        </div>`;
                    }).join('')}</div>`;
                } else {
                    chartBox.innerHTML = `<div class="py-10 text-center text-xs text-[#b0b3b8]">No Reels returned yet.</div>`;
                }
            }

            // Side insights card
            const ins = window._saState.history?.insights || {};
            document.getElementById('fb-side-insights').innerHTML = `
                <div class="p-3 rounded-lg bg-[#1c1e21] flex items-center justify-between">
                    <span class="text-[#b0b3b8]">Total Likes</span><span class="font-bold text-white">${fmtNum(ct.total_likes || 0)}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#1c1e21] flex items-center justify-between">
                    <span class="text-[#b0b3b8]">Total Comments</span><span class="font-bold text-white">${fmtNum(ct.total_comments || 0)}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#1c1e21] flex items-center justify-between">
                    <span class="text-[#b0b3b8]">Engagement Rate</span><span class="font-bold text-emerald-400">${ct.engagement_rate ?? 0}%</span>
                </div>
                <div class="p-3 rounded-lg bg-[#1c1e21] flex items-center justify-between">
                    <span class="text-[#b0b3b8]">Best Hour (BD)</span><span class="font-bold text-[#7bb8ff]">${esc(ins.best_hour || '—')}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#1c1e21] flex items-center justify-between">
                    <span class="text-[#b0b3b8]">Best Day</span><span class="font-bold text-[#7bb8ff]">${esc(ins.best_day || '—')}</span>
                </div>
            `;

            renderFbContentTable();
        }

        function renderFbContentTable() {
            const box = document.getElementById('fb-content-table');
            if (!box) return;
            const fbLive = window._saState.analytics?.facebook || {};
            let items = [...(fbLive.videos || [])];
            const q = (document.getElementById('fb-search')?.value || '').trim().toLowerCase();
            const sort = document.getElementById('fb-sort')?.value || 'views';

            if (q) items = items.filter(v => `${v.title || ''} ${v.caption || ''} ${v.id || ''}`.toLowerCase().includes(q));
            if (sort === 'views') items.sort((a, b) => (b.views || 0) - (a.views || 0));
            else if (sort === 'likes') items.sort((a, b) => (b.likes || 0) - (a.likes || 0));
            else if (sort === 'comments') items.sort((a, b) => (b.comments || 0) - (a.comments || 0));
            else if (sort === 'newest') items.sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0));

            if (!items.length) {
                box.innerHTML = `<div class="py-8 text-center text-xs text-[#b0b3b8]">No matching Reels found.</div>`;
                return;
            }
            box.innerHTML = `<table class="w-full text-xs">
                <thead class="text-[#b0b3b8] border-b border-white/10">
                    <tr>
                        <th class="py-2.5 text-left font-medium">Reel / Video</th>
                        <th class="py-2.5 text-right font-medium">Views</th>
                        <th class="py-2.5 text-right font-medium">Likes</th>
                        <th class="py-2.5 text-right font-medium">Comments</th>
                        <th class="py-2.5 text-right font-medium">Eng. %</th>
                        <th class="py-2.5 text-right font-medium">Duration</th>
                        <th class="py-2.5 text-right font-medium"></th>
                    </tr>
                </thead>
                <tbody>${items.map(v => {
                    const label = v.title || v.caption || 'Facebook Reel';
                    const eng = v.views > 0 ? (((v.likes || 0) + (v.comments || 0)) / v.views * 100).toFixed(2) + '%' : '—';
                    return `<tr class="border-b border-white/5 hover:bg-white/[0.03]">
                        <td class="py-2.5 pr-3">
                            <div class="flex items-center gap-3 min-w-[230px]">
                                ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" class="w-12 h-14 object-cover rounded-md shrink-0">` : `<div class="w-12 h-14 rounded-md bg-[#1c1e21] shrink-0"></div>`}
                                <div class="min-w-0">
                                    <a href="${esc(v.url)}" target="_blank" class="text-white font-medium hover:text-[#7bb8ff] line-clamp-2">${esc(label)}</a>
                                    <div class="text-[11px] text-[#8a8d91] mt-0.5">${v.created_at ? new Date(v.created_at).toLocaleDateString() : ''}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-2.5 text-right font-bold text-[#7bb8ff]">${fmtNum(v.views)}</td>
                        <td class="py-2.5 text-right text-white/90">${fmtNum(v.likes)}</td>
                        <td class="py-2.5 text-right text-white/90">${fmtNum(v.comments)}</td>
                        <td class="py-2.5 text-right text-emerald-400">${eng}</td>
                        <td class="py-2.5 text-right text-[#b0b3b8]">${fmtSec(v.duration_seconds)}</td>
                        <td class="py-2.5 pl-3 text-right"><button type="button" onclick="openDeepVideo('facebook','${esc(v.id)}','${encodeURIComponent(label)}')" class="px-3 py-1 rounded-full bg-[#2e89ff]/15 hover:bg-[#2e89ff]/25 text-[#7bb8ff] text-[11px] font-medium whitespace-nowrap">Insights</button></td>
                    </tr>`;
                }).join('')}</tbody>
            </table>`;
        }

        function renderArchiveTable() {
            const box = document.getElementById('archive-table-wrap');
            if (!box) return;
            let rows = [...(window._saState.history?.videos || [])];
            const q = (document.getElementById('archive-search')?.value || '').trim().toLowerCase();
            const plat = document.getElementById('archive-platform')?.value || 'all';
            if (plat !== 'all') rows = rows.filter(r => r.platform === plat);
            if (q) rows = rows.filter(r => `${r.title || ''} ${r.media_id || ''}`.toLowerCase().includes(q));

            if (!rows.length) {
                box.innerHTML = `<div class="py-8 text-center text-xs text-[#aaaaaa]">No archive rows yet. Click "Save Snapshot" to store all current YouTube &amp; Facebook records permanently.</div>`;
                return;
            }
            box.innerHTML = `<table class="w-full text-xs">
                <thead class="text-[#aaaaaa] border-b border-white/10">
                    <tr><th class="py-2 text-left">Date</th><th class="py-2 text-left">Platform</th><th class="py-2 text-left">Title</th><th class="py-2 text-right">Views</th><th class="py-2 text-right">Reach</th><th class="py-2 text-right">Likes</th><th class="py-2 text-right">Comments</th><th class="py-2 text-right">Avg Watch</th></tr>
                </thead>
                <tbody>${rows.map(r => `
                    <tr class="border-b border-white/5 hover:bg-white/[0.03]">
                        <td class="py-2 pr-2 whitespace-nowrap text-[#aaaaaa]">${esc(r.recorded_date || '')}</td>
                        <td class="py-2 pr-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-medium ${r.platform === 'youtube' ? 'bg-[#ff4e45]/15 text-[#ff8a84]' : 'bg-[#2e89ff]/15 text-[#7bb8ff]'}">${esc(r.platform)}</span></td>
                        <td class="py-2 pr-3 text-white max-w-[260px] truncate">${esc(r.title || r.media_id)}</td>
                        <td class="py-2 text-right font-semibold text-white">${fmtNum(r.views)}</td>
                        <td class="py-2 text-right text-[#7bb8ff]">${r.reach ? fmtNum(r.reach) : '—'}</td>
                        <td class="py-2 text-right text-emerald-300">${fmtNum(r.likes)}</td>
                        <td class="py-2 text-right text-white/80">${fmtNum(r.comments)}</td>
                        <td class="py-2 text-right text-[#aaaaaa]">${fmtSec(r.avg_watch_seconds)}</td>
                    </tr>`).join('')}</tbody>
            </table>`;
        }

        async function loadCreatorDashboard() {
            const rawDays = Number(document.getElementById('analytics-range')?.value ?? 28);
            const days = rawDays >= 7 && rawDays <= 90 ? rawDays : 28;
            const res = await api(`/api/social/creator-dashboard?days=${days}`);
            if (!res.ok) return;
            window._saState.creator = res;

            const ytDays = document.getElementById('yt-studio-days');
            const fbDays = document.getElementById('fb-creator-days');
            if (ytDays) ytDays.textContent = `Last ${days} days`;
            if (fbDays) fbDays.textContent = `Last ${days} days`;

            const yt = res.youtube_studio || {};
            if (yt.ok) {
                const p = yt.period || {};
                document.getElementById('ov-yt-watch').textContent = p.watch_hours !== null && p.watch_hours !== undefined ? `${p.watch_hours}h` : '—';
                const note = document.getElementById('ov-yt-note');
                if (note) {
                    if (yt.warnings && yt.warnings.length) { note.textContent = '⚠ ' + yt.warnings[0]; note.classList.remove('hidden'); }
                    else note.classList.add('hidden');
                }
            }

            const fb = res.facebook_creator || {};
            if (fb.ok) {
                const p = fb.period || {};
                const ct = fb.computed_totals || {};
                document.getElementById('ov-fb-views').textContent = fmtNum(p.video_views ?? ct.total_views ?? 0);
                document.getElementById('ov-fb-interactions').textContent = fmtNum(p.engagement ?? ((ct.total_likes || 0) + (ct.total_comments || 0)));
                document.getElementById('ov-fb-engrate').textContent = `${ct.engagement_rate ?? 0}%`;
                const note = document.getElementById('ov-fb-note');
                if (note) {
                    if (fb.warnings && fb.warnings.length) { note.textContent = '⚠ ' + fb.warnings[0]; note.classList.remove('hidden'); }
                    else note.classList.add('hidden');
                }
            }

            if (window._saState.mode === 'youtube') renderYouTubeStudioView();
            if (window._saState.mode === 'facebook') renderFacebookDashboardView();
        }

        async function loadSocialHistory() {
            const days = document.getElementById('analytics-range')?.value ?? '28';
            const res = await api(`/api/social/analytics/history?days=${encodeURIComponent(days)}`);
            if (!res.ok) return;
            window._saState.history = res;
            loadCreatorDashboard();
            renderTrendSvg(res.daily || []);
            document.getElementById('history-meta').textContent = `${res.tracked_dates || 0} day(s) tracked`;
            document.getElementById('kpi-fb-count').textContent = String(res.total_records || 0);
            document.getElementById('kpi-fb-engagement').textContent = `${res.tracked_dates || 0} saved day(s)`;

            const ins = res.insights || {};
            if (ins.top_video) {
                document.getElementById('ins-top-video').textContent = ins.top_video.title || '—';
                document.getElementById('ins-top-meta').textContent = `${ins.top_video.platform.toUpperCase()} • ${fmtNum(ins.top_video.views)} views • ${fmtNum(ins.top_video.likes)} likes`;
            }
            if (ins.best_hour) {
                document.getElementById('ins-best-hour').textContent = ins.best_hour;
                document.getElementById('ins-best-hour-meta').textContent = `avg ${fmtNum(ins.best_hour_avg_views)} views`;
            }
            if (ins.best_day) {
                document.getElementById('ins-best-day').textContent = ins.best_day;
                document.getElementById('ins-best-day-meta').textContent = `avg ${fmtNum(ins.best_day_avg_views)} views`;
            }
            if (window._saState.mode === 'archive') renderArchiveTable();
            if (window._saState.mode === 'youtube') renderYtStudioChart();
            if (window._saState.mode === 'facebook') renderFacebookDashboardView();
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
            const badge = document.getElementById('deep-badge');
            badge.textContent = platform === 'youtube' ? `▶ YOUTUBE STUDIO INSIGHTS // ${videoId}` : `f META REEL INSIGHTS // ${videoId}`;
            badge.style.color = platform === 'youtube' ? '#cc0000' : '#1877f2';
            document.getElementById('deep-title').textContent = decodeURIComponent(titleEnc || videoId);
            content.innerHTML = `<div class="p-8 text-center text-[#64748b]">⏳ Fetching watch seconds, reach &amp; retention curve...</div>`;
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const res = await api(`/api/social/analytics/video-deep/${encodeURIComponent(platform)}/${encodeURIComponent(videoId)}`);
            if (!res.ok) {
                content.innerHTML = `<div class="p-4 rounded-lg text-rose-700 border border-rose-300 bg-rose-50">${esc(res.error || 'Could not load deep insights.')}</div>`;
                return;
            }

            const isDarkModal = document.body.classList.contains('qubit-dark');
            const reactHtml = res.reactions_breakdown ? `
                <div class="space-y-1.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Reactions breakdown</div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        ${Object.entries(res.reactions_breakdown).map(([k, v]) => {
                            const ico = { LIKE: '👍', LOVE: '❤️', HAHA: '😂', WOW: '😮', SAD: '😢', ANGRY: '😡' }[k.toUpperCase()] || '✨';
                            return `<span class="q-pill ${isDarkModal ? 'bg-slate-800 border-slate-700 text-slate-100' : 'bg-slate-100 border-slate-300 text-slate-800'}">${ico} ${esc(k)}: ${fmtNum(v)}</span>`;
                        }).join('')}
                    </div>
                </div>` : '';

            const dropHtml = res.drop_off
                ? `<div class="p-3.5 rounded-xl border ${isDarkModal ? 'border-rose-500/50 bg-rose-950/45 text-rose-200' : 'border-rose-300 bg-rose-50 text-rose-800'} text-xs font-semibold">⚠️ ${esc(res.drop_off.label)}</div>`
                : '';

            const warnHtml = (res.warnings && res.warnings.length)
                ? `<div class="p-3 rounded-xl text-xs font-medium border ${isDarkModal ? 'text-amber-200 border-amber-500/40 bg-amber-950/40' : 'text-amber-800 border-amber-300 bg-amber-50'}">${esc(res.warnings.join(' | '))}</div>`
                : '';

            const histRows = (res.history || []).map((h, i) => `
                <tr class="q-row-data fm-row" style="--row-i:${i};">
                    <td class="font-mono text-[11px]">${esc((h.recorded_date || '').slice(0, 10))}</td>
                    <td class="text-right font-bold">${fmtNum(h.views)}</td>
                    <td class="text-right font-semibold text-[#1877f2]">${h.reach ? fmtNum(h.reach) : '—'}</td>
                    <td class="text-right font-semibold text-emerald-600">${fmtNum(h.likes)}</td>
                    <td class="text-right">${fmtNum(h.comments)}</td>
                    <td class="text-right font-mono">${fmtSec(h.avg_watch_seconds)}</td>
                </tr>`).join('');

            const extraPills = [];
            if (res.replays) extraPills.push(`<span class="q-pill ${isDarkModal ? 'bg-blue-950/70 border-blue-700 text-blue-200' : 'bg-blue-50 border-blue-200 text-blue-700'}">🔁 Replays: ${fmtNum(res.replays)}</span>`);
            if (res.total_watch_seconds) extraPills.push(`<span class="q-pill ${isDarkModal ? 'bg-emerald-950/70 border-emerald-700 text-emerald-200' : 'bg-emerald-50 border-emerald-200 text-emerald-700'}">⏱ Watch time: ${(res.total_watch_seconds / 3600).toFixed(1)}h</span>`);
            if (res.followers_gained !== null && res.followers_gained !== undefined) extraPills.push(`<span class="q-pill ${isDarkModal ? 'bg-purple-950/70 border-purple-700 text-purple-200' : 'bg-purple-50 border-purple-200 text-purple-700'}">➕ Followers: +${fmtNum(res.followers_gained)}</span>`);
            if (res.social_actions && typeof res.social_actions === 'object') {
                if (res.social_actions.SHARE) extraPills.push(`<span class="q-pill ${isDarkModal ? 'bg-slate-800 border-slate-600 text-slate-100' : 'bg-slate-100 border-slate-300 text-slate-700'}">↗ Shares: ${fmtNum(res.social_actions.SHARE)}</span>`);
                if (res.social_actions.COMMENT) extraPills.push(`<span class="q-pill ${isDarkModal ? 'bg-slate-800 border-slate-600 text-slate-100' : 'bg-slate-100 border-slate-300 text-slate-700'}">💬 Comments: ${fmtNum(res.social_actions.COMMENT)}</span>`);
            }
            const extraHtml = extraPills.length ? `<div class="flex flex-wrap gap-2">${extraPills.join('')}</div>` : '';

            content.innerHTML = `
                ${warnHtml}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#1877f2;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Views</div><div class="text-xl font-bold text-[#0f172a] mt-0.5">${fmtNum(res.views)}</div></div>
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#2563eb;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Reach</div><div class="text-xl font-bold text-[#1877f2] mt-0.5">${res.reach ? fmtNum(res.reach) : '—'}</div></div>
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#e11d48;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Likes</div><div class="text-xl font-bold text-rose-600 mt-0.5">${fmtNum(res.likes)}</div></div>
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#0891b2;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Comments</div><div class="text-xl font-bold text-cyan-600 mt-0.5">${fmtNum(res.comments)}</div></div>
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#059669;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Avg watch</div><div class="text-xl font-bold text-emerald-600 mt-0.5">${fmtSec(res.avg_watch_seconds)}</div></div>
                    <div class="q-kpi-card fm-card" style="--kpi-accent:#6366f1;"><div class="text-[10.5px] font-semibold uppercase text-[#64748b]">Duration</div><div class="text-xl font-bold text-[#0f172a] mt-0.5">${fmtSec(res.duration_seconds)} ${res.completion_rate ? `<span class="text-xs text-emerald-600">(${res.completion_rate}%)</span>` : ''}</div></div>
                </div>
                ${extraHtml}
                ${dropHtml}
                <div class="q-chart-card fm-card space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#334155]">Audience retention curve</div>
                    ${renderRetentionSvg(res.retention_curve || [], res.drop_off)}
                </div>
                ${reactHtml}
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#334155]">Saved daily history (${(res.history || []).length} snapshot(s))</div>
                    <div class="q-table-wrap">
                        <table class="q-table">
                            <thead>
                                <tr><th class="text-left">Date</th><th class="text-right">Views</th><th class="text-right">Reach</th><th class="text-right">Likes</th><th class="text-right">Comments</th><th class="text-right">Avg Watch</th></tr>
                            </thead>
                            <tbody>${histRows || '<tr><td colspan="6" class="p-4 text-center text-[#64748b]">No daily rows yet</td></tr>'}</tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        async function loadSocialAnalytics(force = false) {
            const btn = document.getElementById('analytics-refresh-btn');
            const ytEl = document.getElementById('analytics-yt-list');
            const fbEl = document.getElementById('analytics-fb-list');
            if (btn) { btn.disabled = true; btn.textContent = '⏳ Syncing...'; }
            if (force || !window._analyticsLoaded) {
                ytEl.innerHTML = `<div class="p-6 text-center text-xs text-white/50">⏳ Fetching live YouTube stats...</div>`;
                fbEl.innerHTML = `<div class="p-6 text-center text-xs text-white/50">⏳ Fetching live Facebook stats...</div>`;
            }

            try {
                const res = await api('/api/social/analytics?limit=30');
                window._analyticsLoaded = true;
                window._saState.analytics = res;
                if (!res.ok) {
                    showToast(res.error || 'Analytics sync failed', 'error');
                    return;
                }
                const ts = document.getElementById('analytics-updated');
                if (ts) ts.textContent = 'Synced ' + new Date(res.fetched_at || Date.now()).toLocaleTimeString();

                const yt = res.youtube || {};
                if (yt.ok && yt.channel) {
                    document.getElementById('kpi-yt-subs').textContent = fmtNum(yt.channel.subscribers);
                    document.getElementById('kpi-yt-channel').textContent = yt.channel.title || 'YouTube Studio';
                    document.getElementById('kpi-yt-views').textContent = fmtNum(yt.channel.total_views);
                    document.getElementById('kpi-yt-videos').textContent = String(yt.channel.video_count || 0);
                    const vids = yt.videos || [];
                    ytEl.innerHTML = vids.length ? vids.slice(0, 6).map(v => `
                        <div class="p-2.5 rounded-lg bg-[#161616] border border-white/5 hover:border-white/15 flex gap-3 items-center">
                            ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" alt="" class="w-20 h-11 object-cover rounded shrink-0">` : `<div class="w-20 h-11 bg-[#111] rounded shrink-0 flex items-center justify-center text-[10px] text-white/40">YT</div>`}
                            <div class="min-w-0 flex-1">
                                <a href="${esc(v.url)}" target="_blank" class="text-xs font-medium text-white hover:text-[#3ea6ff] line-clamp-1">${esc(v.title)}</a>
                                <div class="flex flex-wrap gap-3 text-[11px] text-[#aaaaaa] mt-0.5">
                                    <span>👁 ${fmtNum(v.views)}</span><span>👍 ${fmtNum(v.likes)}</span><span>💬 ${fmtNum(v.comments)}</span>
                                    ${v.duration_seconds ? `<span>${fmtSec(v.duration_seconds)}</span>` : ''}
                                </div>
                            </div>
                            <button type="button" onclick="openDeepVideo('youtube','${esc(v.id)}','${encodeURIComponent(v.title || '')}')" class="px-2.5 py-1 rounded-full bg-[#3ea6ff]/15 hover:bg-[#3ea6ff]/25 text-[#3ea6ff] text-[10px] font-medium shrink-0">Analytics</button>
                        </div>`).join('') : `<div class="p-6 text-center text-xs text-white/45">No YouTube videos uploaded yet</div>`;
                } else {
                    ytEl.innerHTML = `<div class="p-4 rounded-lg text-xs text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(yt.error || 'YouTube not connected')}</div>`;
                }

                const fb = res.facebook || {};
                if (fb.ok && fb.page) {
                    const vids = fb.videos || [];
                    document.getElementById('kpi-fb-followers').textContent = fmtNum(fb.page.followers);
                    document.getElementById('kpi-fb-page').textContent = fb.page.name || 'Facebook Page';

                    fbEl.innerHTML = vids.length ? vids.slice(0, 6).map(v => {
                        const label = v.title || v.caption || 'Facebook Reel';
                        return `<div class="p-2.5 rounded-lg bg-[#1c1e21] border border-white/5 hover:border-[#2e89ff]/35 flex gap-3 items-center">
                            ${v.thumbnail ? `<img src="${esc(v.thumbnail)}" alt="" class="w-12 h-14 object-cover rounded shrink-0">` : `<div class="w-12 h-14 bg-[#111] rounded shrink-0 flex items-center justify-center text-[10px] text-[#7bb8ff]">REEL</div>`}
                            <div class="min-w-0 flex-1">
                                <a href="${esc(v.url)}" target="_blank" class="text-xs font-medium text-white hover:text-[#7bb8ff] line-clamp-1">${esc(label)}</a>
                                <div class="flex flex-wrap gap-3 text-[11px] text-[#b0b3b8] mt-0.5">
                                    <span class="text-[#7bb8ff] font-medium">👁 ${fmtNum(v.views)}</span><span>👍 ${fmtNum(v.likes)}</span><span>💬 ${fmtNum(v.comments)}</span>
                                    ${v.duration_seconds ? `<span>${fmtSec(v.duration_seconds)}</span>` : ''}
                                </div>
                            </div>
                            <button type="button" onclick="openDeepVideo('facebook','${esc(v.id)}','${encodeURIComponent(label)}')" class="px-2.5 py-1 rounded-full bg-[#2e89ff]/15 hover:bg-[#2e89ff]/25 text-[#7bb8ff] text-[10px] font-medium shrink-0">Insights</button>
                        </div>`;
                    }).join('') : `<div class="p-6 text-center text-xs text-white/45">No Facebook reels returned</div>`;
                } else {
                    fbEl.innerHTML = `<div class="p-4 rounded-lg text-xs text-rose-300 border border-rose-500/40 bg-rose-950/30">${esc(fb.error || 'Facebook not configured')}</div>`;
                }

                await loadSocialHistory();
                if (window._saState.mode === 'youtube') renderYouTubeStudioView();
                if (window._saState.mode === 'facebook') renderFacebookDashboardView();
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = '↻ Sync Live'; }
            }
        }
        async function deleteYoutube(id) {
            await api(`/api/youtube/${id}`, { method: 'DELETE' });
            loadState();
        }

        // Calendar & Daily Briefing Actions (Authentic Google Calendar Mini-Grid + Event Cards)
        function renderGcalMiniMonth(events = []) {
            const grid = document.getElementById('gcal-mini-grid');
            if (!grid) return;
            const now = new Date();
            const year = now.getFullYear();
            const month = now.getMonth();
            const today = now.getDate();
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            const eventDays = new Set();
            events.forEach(ev => {
                const raw = ev.start || ev.start_time;
                if (!raw) return;
                const d = new Date(raw);
                if (!isNaN(d) && d.getFullYear() === year && d.getMonth() === month) {
                    eventDays.add(d.getDate());
                }
            });

            let cells = '';
            for (let i = 0; i < firstDay; i++) {
                cells += `<div></div>`;
            }
            for (let day = 1; day <= daysInMonth; day++) {
                const isToday = day === today;
                const hasEv = eventDays.has(day);
                cells += `<div class="flex justify-center py-0.5"><span class="gcal-day-cell ${isToday ? 'gcal-day-today' : 'hover:bg-[#f1f3f4]'}">${day}${hasEv && !isToday ? '<span class="w-1 h-1 rounded-full bg-[#1a73e8] absolute bottom-0.5"></span>' : ''}</span></div>`;
            }
            grid.innerHTML = cells;
        }
        renderGcalMiniMonth([]);

        async function loadCalendarEvents() {
            const list = document.getElementById('calendar-events-list');
            if (!list) return;
            list.innerHTML = `<div class="p-6 text-center text-xs text-[#5f6368] bg-white rounded-xl border border-[#dadce0]">⏳ Syncing Google Calendar...</div>`;
            const res = await api('/api/calendar/events?days=14');
            window._calendarLoaded = true;
            if (!res.ok) {
                list.innerHTML = `<div class="p-6 text-center text-xs text-rose-700 rounded-xl border border-rose-200 bg-rose-50">${esc(res.error || 'Could not load calendar events')}</div>`;
                return;
            }
            const events = res.events || [];
            renderGcalMiniMonth(events);
            if (!events.length) {
                list.innerHTML = `<div class="p-10 text-center text-xs text-[#5f6368] bg-white rounded-xl border border-dashed border-[#dadce0]">No upcoming events in the next 14 days. Create one above!</div>`;
                return;
            }
            const eventAccentColors = ['#1a73e8', '#0b8043', '#8e24aa', '#e67c73', '#f4511e'];
            list.innerHTML = events.map((ev, idx) => {
                const barColor = eventAccentColors[idx % eventAccentColors.length];
                return `
                <div class="bg-white rounded-xl border border-[#dadce0] hover:shadow-sm p-4 flex flex-wrap items-start justify-between gap-3 transition" style="border-left: 4px solid ${barColor};">
                    <div class="space-y-1.5 min-w-0">
                        <div class="font-semibold text-[15px] text-[#202124]">${esc(ev.summary)}</div>
                        <div class="text-xs font-medium text-[#1a73e8]">📅 ${esc(ev.start_formatted || ev.start || '')}</div>
                        ${ev.location ? `<div class="text-xs text-[#5f6368]">📍 ${esc(ev.location)}</div>` : ''}
                        ${ev.description ? `<p class="text-xs text-[#3c4043] whitespace-pre-wrap">${esc(ev.description)}</p>` : ''}
                        <div class="flex flex-wrap gap-2 pt-1">
                            ${ev.hangout_link ? `<a href="${esc(ev.hangout_link)}" target="_blank" class="text-xs font-semibold px-3 py-1 rounded-full bg-[#e6f4ea] text-[#137333] hover:bg-[#ceead6]">🎥 Join Google Meet ↗</a>` : ''}
                            ${ev.html_link ? `<a href="${esc(ev.html_link)}" target="_blank" class="text-xs font-medium px-3 py-1 rounded-full bg-[#e8f0fe] text-[#1967d2] hover:bg-[#d2e3fc]">Open in Google Calendar ↗</a>` : ''}
                        </div>
                    </div>
                    <button onclick="deleteCalendarEvent('${esc(ev.id)}')" class="text-xs px-2.5 py-1.5 rounded-lg hover:bg-rose-50 text-gray-400 hover:text-rose-600">✕</button>
                </div>
            `;
            }).join('');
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

        // Long-Term Memory Vault Actions (Bordered Table + Category Chart)
        function renderMemories() {
            const el = document.getElementById('memories-list');
            const badge = document.getElementById('memory-total-badge');
            if (!el || !state) return;
            const allMems = state.memories || [];
            if (badge) badge.textContent = `${allMems.length} note${allMems.length === 1 ? '' : 's'}`;

            // Category Doughnut Chart
            const catMap = {};
            allMems.forEach(m => {
                const c = m.category || 'general';
                catMap[c] = (catMap[c] || 0) + 1;
            });
            const catKeys = Object.keys(catMap);
            renderQubitChart('chart-memory-cat', {
                type: 'doughnut',
                data: {
                    labels: catKeys.length ? catKeys : ['Empty'],
                    datasets: [{
                        data: catKeys.length ? catKeys.map(k => catMap[k]) : [1],
                        backgroundColor: catKeys.length ? ['#37352f', '#d97706', '#2563eb', '#059669', '#9333ea'] : ['#e2e8f0'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '58%',
                    animation: { duration: 700, easing: 'easeOutQuart' },
                    plugins: { legend: { position: 'right', labels: { boxWidth: 9, font: { size: 10.5 } } } },
                },
            });

            const q = (document.getElementById('memory-search')?.value || '').trim().toLowerCase();
            const items = allMems.filter(m => {
                if (!q) return true;
                return (m.title || '').toLowerCase().includes(q)
                    || (m.content || '').toLowerCase().includes(q)
                    || (m.category || '').toLowerCase().includes(q);
            });
            if (!items.length) {
                el.innerHTML = `<div class="q-table-wrap p-10 text-center text-xs text-[#787774]">No notes saved yet — add one above or tell Q.U.B.I.T. "Mone rakho..."</div>`;
                return;
            }
            el.innerHTML = `
                <div class="q-table-wrap fm-card">
                    <table class="q-table">
                        <thead>
                            <tr>
                                <th class="w-16 text-center">Pin</th>
                                <th class="w-56">Title</th>
                                <th class="w-32">Category</th>
                                <th>Memory Content</th>
                                <th class="w-32">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map((m, idx) => `
                            <tr class="q-row-data fm-row ${m.is_pinned ? 'bg-amber-50/40' : ''}" style="--row-i:${idx};">
                                <td class="text-center">${m.is_pinned ? '<span class="text-base" title="Pinned">📌</span>' : '<span class="text-slate-300">—</span>'}</td>
                                <td class="font-semibold text-[#0f172a]">${esc(m.title)}</td>
                                <td class="whitespace-nowrap"><span class="q-pill uppercase bg-[#f1f1ef] text-[#37352f] border-[#e5e5e3]">${esc(m.category)}</span></td>
                                <td class="text-xs text-[#334155] whitespace-pre-wrap leading-relaxed min-w-[240px]">${esc(m.content)}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex gap-1.5">
                                        <button onclick="toggleMemoryPin(${m.id})" class="text-[11px] font-medium px-2 py-1 rounded-md border border-[#cbd5e1] bg-white hover:bg-[#f1f5f9] text-[#37352f]">${m.is_pinned ? 'Unpin' : 'Pin'}</button>
                                        <button onclick="deleteMemory(${m.id})" class="text-[11px] px-2 py-1 rounded-md hover:bg-rose-50 text-slate-400 hover:text-rose-600">✕</button>
                                    </div>
                                </td>
                            </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>`;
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

        // ============================================================
        // BIOMETRIC-ONLY LOCK (WEBAUTHN FINGERPRINT + CAMERA FACE ID)
        // ============================================================
        let bioState = { biometric_only_login: false, has_biometrics: false, passkeys: [], owner_faces: [] };
        let bioCamStream = null;

        function bioBase64UrlToUint8Array(base64url) {
            const pad = '='.repeat((4 - (base64url.length % 4)) % 4);
            const base64 = (base64url + pad).replace(/-/g, '+').replace(/_/g, '/');
            const raw = atob(base64);
            const arr = new Uint8Array(raw.length);
            for (let i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
            return arr;
        }

        function bioArrayBufferToBase64Url(buf) {
            const bytes = new Uint8Array(buf);
            let bin = '';
            for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        async function loadBiometricStatus() {
            const res = await api('/api/biometric/status');
            if (!res.ok) return;
            bioState = res;
            renderBiometricStatus();
        }

        function renderBiometricStatus() {
            const badge = document.getElementById('bio-lock-badge');
            const toggleBtn = document.getElementById('bio-toggle-btn');
            const pkList = document.getElementById('bio-passkeys-list');
            const faceList = document.getElementById('bio-faces-list');

            if (badge) {
                if (bioState.biometric_only_login) {
                    badge.textContent = '🔒 BIOMETRIC-ONLY ACTIVE';
                    badge.className = 'text-[10px] font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200';
                } else if (bioState.has_biometrics) {
                    badge.textContent = '🔓 PASSWORD FALLBACK ON';
                    badge.className = 'text-[10px] font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200';
                } else {
                    badge.textContent = 'NOT ENROLLED YET';
                    badge.className = 'text-[10px] font-semibold px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 border border-gray-200';
                }
            }

            if (toggleBtn) {
                if (bioState.has_biometrics) {
                    toggleBtn.classList.remove('hidden');
                    toggleBtn.textContent = bioState.biometric_only_login ? 'Allow Password Fallback' : 'Lock to Biometric-Only';
                } else {
                    toggleBtn.classList.add('hidden');
                }
            }

            if (pkList) {
                const pks = bioState.passkeys || [];
                pkList.innerHTML = pks.length
                    ? pks.map(p => `
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white border border-[#e5e5ea]">
                            <div class="min-w-0">
                                <div class="font-semibold text-[#1d1d1f] truncate">👆 ${esc(p.device_name || 'Trusted Device')}</div>
                                <div class="text-[10px] text-[#86868b]">${p.last_used_at ? 'Last used: ' + esc(String(p.last_used_at).slice(0, 16).replace('T', ' ')) : 'Ready to unlock'}</div>
                            </div>
                            <button type="button" onclick="deleteBiometricPasskey(${p.id})" class="text-[11px] px-2 py-1 rounded-md hover:bg-rose-50 text-gray-400 hover:text-rose-600 shrink-0" title="Remove">✕</button>
                        </div>
                    `).join('')
                    : `<div class="px-3 py-2.5 rounded-lg border border-dashed border-[#d2d2d7] bg-white/60 text-[11px] text-[#86868b]">No device fingerprint registered yet.</div>`;
            }

            if (faceList) {
                const faces = bioState.owner_faces || [];
                faceList.innerHTML = faces.length
                    ? faces.map(f => `
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white border border-[#e5e5ea]">
                            <div class="flex items-center gap-2.5 min-w-0">
                                ${f.avatar_base64
                                    ? `<img src="${esc(f.avatar_base64)}" alt="${esc(f.name)}" class="w-8 h-8 rounded-full object-cover border border-indigo-400 shrink-0">`
                                    : `<span class="w-8 h-8 rounded-full bg-indigo-50 flex items-center justify-center text-sm shrink-0">👤</span>`}
                                <div class="min-w-0">
                                    <div class="font-semibold text-[#1d1d1f] truncate">${esc(f.name || 'Owner')}</div>
                                    <div class="text-[10px] text-[#86868b]">${f.last_seen_at ? 'Last unlocked: ' + esc(String(f.last_seen_at).slice(0, 16).replace('T', ' ')) : 'Owner Camera Face ID'}</div>
                                </div>
                            </div>
                            <button type="button" onclick="deleteBiometricOwnerFace(${f.id})" class="text-[11px] px-2 py-1 rounded-md hover:bg-rose-50 text-gray-400 hover:text-rose-600 shrink-0" title="Remove">✕</button>
                        </div>
                    `).join('')
                    : `<div class="px-3 py-2.5 rounded-lg border border-dashed border-[#d2d2d7] bg-white/60 text-[11px] text-[#86868b]">No Owner Camera Face ID enrolled yet.</div>`;
            }
        }

        async function registerThisDevicePasskey() {
            const btn = document.getElementById('bio-reg-passkey-btn');
            if (!window.PublicKeyCredential || !navigator.credentials?.create) {
                showToast('এই ব্রাউজারে WebAuthn সাপোর্ট নেই — HTTPS লিংকে (যেমন qubitai.smcloudit.top) Chrome/Safari ব্যবহার করুন।', 'error');
                return;
            }
            if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                showToast('ফোন থেকে Fingerprint রেজিস্টার করতে অবশ্যই HTTPS লিংক (https://qubitai.smcloudit.top) দিয়ে ঢুকতে হবে।', 'error');
                return;
            }
            const origText = btn?.textContent || '';
            if (btn) { btn.disabled = true; btn.textContent = '⏳ Waiting for Fingerprint / Face ID...'; }

            try {
                const optRes = await api('/api/biometric/passkey/register/options', { method: 'POST' });
                if (!optRes.ok || !optRes.publicKey) {
                    throw new Error(optRes.error || 'Could not start biometric registration');
                }
                const pk = optRes.publicKey;
                pk.challenge = bioBase64UrlToUint8Array(pk.challenge);
                pk.user.id = bioBase64UrlToUint8Array(pk.user.id);
                if (Array.isArray(pk.excludeCredentials)) {
                    pk.excludeCredentials = pk.excludeCredentials.map(c => ({ ...c, id: bioBase64UrlToUint8Array(c.id) }));
                }

                const cred = await navigator.credentials.create({ publicKey: pk });
                if (!cred) throw new Error('Registration cancelled');

                const spki = typeof cred.response.getPublicKey === 'function' ? cred.response.getPublicKey() : null;
                const deviceName = document.getElementById('bio-device-name')?.value?.trim() || '';

                const verifyRes = await api('/api/biometric/passkey/register/verify', {
                    method: 'POST',
                    body: {
                        device_name: deviceName,
                        credential_id: cred.id,
                        client_data_json: bioArrayBufferToBase64Url(cred.response.clientDataJSON),
                        attestation_object: bioArrayBufferToBase64Url(cred.response.attestationObject),
                        public_key_spki: spki ? bioArrayBufferToBase64Url(spki) : null,
                    },
                });

                if (!verifyRes.ok) {
                    throw new Error(verifyRes.error || 'Server could not verify biometric credential');
                }

                if (document.getElementById('bio-device-name')) document.getElementById('bio-device-name').value = '';
                showToast(verifyRes.message || 'Fingerprint / Face ID enrolled! Password login locked.', 'success');
                await loadBiometricStatus();
            } catch (err) {
                const msg = err?.name === 'NotAllowedError'
                    ? 'Biometric prompt cancelled or timed out.'
                    : (err?.name === 'InvalidStateError'
                        ? 'This device is already registered!'
                        : (err?.message || 'Biometric registration failed'));
                showToast(msg, 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = origText; }
            }
        }

        async function deleteBiometricPasskey(id) {
            const res = await api(`/api/biometric/passkey/${id}`, { method: 'DELETE' });
            showToast(res.message || (res.ok ? 'Device removed' : res.error), res.ok ? 'info' : 'error');
            if (res.ok) await loadBiometricStatus();
        }

        async function deleteBiometricOwnerFace(id) {
            const res = await api(`/api/biometric/face/${id}`, { method: 'DELETE' });
            showToast(res.message || (res.ok ? 'Camera Face ID removed' : res.error), res.ok ? 'info' : 'error');
            if (res.ok) await loadBiometricStatus();
        }

        async function toggleBiometricOnlyMode() {
            const nextEnabled = !bioState.biometric_only_login;
            const res = await api('/api/biometric/toggle-only', {
                method: 'POST',
                body: { enabled: nextEnabled },
            });
            showToast(res.message || res.error || 'Updated', res.ok ? 'success' : 'error');
            if (res.ok) await loadBiometricStatus();
        }

        function cropFaceAvatar(source, box) {
            try {
                const pad = Math.round(Math.max(box.width, box.height) * 0.25);
                const sx = Math.max(0, Math.round(box.x - pad));
                const sy = Math.max(0, Math.round(box.y - pad));
                const srcW = source.videoWidth || source.naturalWidth || source.width;
                const srcH = source.videoHeight || source.naturalHeight || source.height;
                const sw = Math.min(srcW - sx, Math.round(box.width + pad * 2));
                const sh = Math.min(srcH - sy, Math.round(box.height + pad * 2));
                const c = document.createElement('canvas');
                c.width = 160;
                c.height = 160;
                c.getContext('2d').drawImage(source, sx, sy, sw, sh, 0, 0, 160, 160);
                return c.toDataURL('image/jpeg', 0.8);
            } catch {
                return null;
            }
        }

        async function startOwnerFaceWebcam() {
            const wrap = document.getElementById('bio-cam-wrap');
            const video = document.getElementById('bio-cam-video');
            const statusEl = document.getElementById('bio-enroll-status');
            try {
                if (statusEl) statusEl.textContent = 'Opening camera & loading Face ID model...';
                bioCamStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false,
                });
                video.srcObject = bioCamStream;
                await video.play();
                wrap.classList.remove('hidden');
                const ok = await ensureFaceApiModels();
                if (statusEl) statusEl.textContent = ok ? 'Look straight at camera and click Capture & Save.' : 'Failed to load face models.';
            } catch (err) {
                if (statusEl) statusEl.textContent = 'Camera blocked or unavailable (HTTPS required on mobile).';
                showToast('Camera access denied or unavailable.', 'error');
            }
        }

        function stopOwnerFaceWebcam() {
            if (bioCamStream) {
                bioCamStream.getTracks().forEach(t => t.stop());
                bioCamStream = null;
            }
            const video = document.getElementById('bio-cam-video');
            if (video) video.srcObject = null;
            document.getElementById('bio-cam-wrap')?.classList.add('hidden');
        }

        async function captureOwnerFaceWebcam() {
            const video = document.getElementById('bio-cam-video');
            const statusEl = document.getElementById('bio-enroll-status');
            const btn = document.getElementById('bio-capture-btn');
            if (!video || !bioCamStream) return;

            if (btn) { btn.disabled = true; btn.textContent = '⏳ Scanning face...'; }
            try {
                const ok = await ensureFaceApiModels();
                if (!ok) throw new Error('Face recognition models could not load');
                const det = await faceapi
                    .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();
                if (!det) {
                    throw new Error('No clear face detected — look straight into good light and try again.');
                }
                const avatar = cropFaceAvatar(video, det.detection.box);
                const res = await api('/api/biometric/face/enroll', {
                    method: 'POST',
                    body: {
                        descriptor: Array.from(det.descriptor),
                        avatar_base64: avatar,
                    },
                });
                if (!res.ok) throw new Error(res.error || 'Could not save Face ID');
                stopOwnerFaceWebcam();
                if (statusEl) statusEl.textContent = '✓ Camera Face ID saved! Password login locked.';
                showToast(res.message || 'Camera Face ID enrolled!', 'success');
                await loadBiometricStatus();
            } catch (err) {
                if (statusEl) statusEl.textContent = err.message || 'Face capture failed';
                showToast(err.message || 'Face capture failed', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = '✓ Capture & Save My Face ID'; }
            }
        }

        async function enrollOwnerFaceFromPhoto(input) {
            const file = input?.files?.[0];
            if (!file) return;
            const statusEl = document.getElementById('bio-enroll-status');
            try {
                if (statusEl) statusEl.textContent = 'Loading Face ID engine & analyzing photo...';
                const ok = await ensureFaceApiModels();
                if (!ok) throw new Error('Face recognition models could not load');
                const img = await faceapi.bufferToImage(file);
                const det = await faceapi
                    .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.45 }))
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();
                if (!det) {
                    throw new Error('No clear face found in that photo. Use a clear front-facing photo.');
                }
                const avatar = cropFaceAvatar(img, det.detection.box);
                const res = await api('/api/biometric/face/enroll', {
                    method: 'POST',
                    body: {
                        descriptor: Array.from(det.descriptor),
                        avatar_base64: avatar,
                    },
                });
                if (!res.ok) throw new Error(res.error || 'Could not save Face ID');
                if (statusEl) statusEl.textContent = '✓ Photo Face ID saved! Password login locked.';
                showToast(res.message || 'Owner Face ID enrolled from photo!', 'success');
                await loadBiometricStatus();
            } catch (err) {
                if (statusEl) statusEl.textContent = err.message || 'Photo enrollment failed';
                showToast(err.message || 'Photo enrollment failed', 'error');
            } finally {
                input.value = '';
            }
        }

        loadState();
        setInterval(loadState, 20000);

        // ============================================================
        // DAILY AUTO MORNING BRIEFING (Runs on login & once every day)
        // ============================================================
        window._morningBriefingSpokenText = '';
        const AUTO_BRIEFING_DUE = @json($autoBriefingOnLogin ?? false);

        function closeMorningBriefingModal() {
            const m = document.getElementById('morning-briefing-modal');
            if (m) {
                m.classList.add('hidden');
                m.classList.remove('flex');
            }
        }

        function speakMorningBriefingNow() {
            const txt = window._morningBriefingSpokenText || document.getElementById('mb-summary-text')?.textContent || '';
            if (txt) {
                speakText(txt, true);
            }
        }

        async function triggerAutoMorningBriefing(force = false) {
            try {
                const res = await api('/api/briefing/daily-auto', {
                    method: 'POST',
                    body: { force: !!force },
                });
                if (!res || !res.ok || !res.should_show || !res.briefing) return;

                const b = res.briefing;
                const counts = b.counts || {};
                const events = b.calendar_events || [];
                window._morningBriefingSpokenText = res.spoken_text || b.summary_text || '';

                const setT = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v; };
                setT('mb-cnt-cal', counts.calendar_events || 0);
                setT('mb-cnt-dev', counts.active_devtasks || 0);
                setT('mb-cnt-mail', counts.unread_emails || 0);
                setT('mb-cnt-task', counts.pending_tasks || 0);
                setT('mb-summary-text', b.summary_text || '');

                // Also populate the Calendar tab briefing box so it's always synced there
                const calPre = document.getElementById('briefing-preview-text');
                const calBox = document.getElementById('briefing-preview-box');
                if (calPre && calBox) {
                    calPre.textContent = b.summary_text || '';
                    calBox.classList.remove('hidden');
                }

                const evWrap = document.getElementById('mb-calendar-events');
                if (evWrap) {
                    if (events.length) {
                        evWrap.innerHTML = `
                            <div class="q-table-wrap">
                                <table class="q-table">
                                    <thead>
                                        <tr>
                                            <th class="w-10 text-center">#</th>
                                            <th>Event Title</th>
                                            <th class="w-40">Date &amp; Time</th>
                                            <th class="w-36">Location</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${events.map((ev, i) => `
                                            <tr class="q-row-data fm-row" style="--row-i:${i};">
                                                <td class="text-center font-mono text-[11px] text-[#64748b]">${i + 1}</td>
                                                <td class="font-semibold text-[#1e3a8a]">${esc(ev.summary || 'Event')}</td>
                                                <td class="whitespace-nowrap font-mono text-[11px] text-[#1d4ed8]">${esc(ev.start_formatted || '—')}</td>
                                                <td class="text-[11.5px] text-[#475569]">${esc(ev.location || '—')}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>`;
                    } else {
                        evWrap.innerHTML = `<div class="q-table-wrap px-4 py-3 text-xs text-[#64748b]">No calendar events scheduled for the next 48 hours.</div>`;
                    }
                }

                const modal = document.getElementById('morning-briefing-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }

                pushTelemetry('Morning Briefing auto-started!');
                loadState();

                // Speak automatically when voice is enabled (browser may require 1st tap on strict mobile autoplay)
                if (voiceReplyEnabled && window._morningBriefingSpokenText) {
                    setTimeout(() => {
                        speakText(window._morningBriefingSpokenText, true);
                    }, 900);
                }
            } catch (err) {
                console.warn('Auto morning briefing skipped:', err);
            }
        }

        if (AUTO_BRIEFING_DUE) {
            setTimeout(() => triggerAutoMorningBriefing(false), 1200);
        }

        // ============================================================
        // DARK / LIGHT THEME TOGGLE (Persisted in localStorage)
        // ============================================================
        function setUiTheme(mode, notify = false) {
            const isDark = mode === 'dark';
            document.body.classList.toggle('qubit-dark', isDark);
            localStorage.setItem('qubit_ui_theme', isDark ? 'dark' : 'light');
            const ic = document.getElementById('theme-toggle-icon');
            const lb = document.getElementById('theme-toggle-label');
            if (ic) ic.innerHTML = isDark ? SVG_ICONS.sun : SVG_ICONS.moon;
            if (lb) lb.textContent = isDark ? 'LIGHT' : 'DARK';
            if (state) {
                safeRender('devtasks', renderDevTasks);
                safeRender('tasks', renderTasks);
                safeRender('memories', renderMemories);
            }
            if (notify) {
                showToast(isDark ? 'Dark Mode ON — eye-friendly workspace active!' : 'Light Mode ON!', 'info');
            }
        }

        function toggleUiTheme() {
            setUiTheme(document.body.classList.contains('qubit-dark') ? 'light' : 'dark', true);
        }

        // Apply saved theme immediately on load
        setUiTheme(localStorage.getItem('qubit_ui_theme') || 'light', false);

        // Clean Header System Status Popover
        function toggleSysStatusMenu(e) {
            e?.stopPropagation();
            document.getElementById('sys-status-menu')?.classList.toggle('hidden');
        }
        document.addEventListener('click', (e) => {
            const menu = document.getElementById('sys-status-menu');
            const btn = document.getElementById('sys-status-btn');
            if (menu && !menu.classList.contains('hidden') && !menu.contains(e.target) && !btn?.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });

        function updateAgyRunnerButton(enabled) {
            const btn = document.getElementById('agy-runner-btn');
            const lbl = document.getElementById('agy-runner-label');
            if (!btn || !lbl) return;
            lbl.textContent = enabled ? 'AGY: ON' : 'AGY: OFF';
            btn.className = 'header-ctrl-btn talk-hide h-8 text-[11.5px] font-medium px-2.5 border transition flex items-center gap-1.5 whitespace-nowrap ' + (enabled
                ? 'border-emerald-400/60 bg-emerald-950/50 text-emerald-300'
                : 'border-[#d4af37]/30 bg-[#0c0904]/80 text-amber-200/70');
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
