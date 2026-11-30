@echo off
title Q.U.B.I.T. Bangla Offline LLM -> Cloudflare Tunnel
color 0E
echo ============================================================
echo   Q.U.B.I.T. BANGLA-3B LIVE CLOUDFLARE TUNNEL LAUNCHER
echo ============================================================
echo.

REM 1. Ensure Ollama background app is running
tasklist /FI "IMAGENAME eq ollama.exe" 2>NUL | find /I /N "ollama.exe">NUL
if "%ERRORLEVEL%"=="1" (
    echo [1/2] Starting Ollama background server...
    start "" "%LOCALAPPDATA%\Programs\Ollama\ollama app.exe"
    timeout /t 4 /nobreak >NUL
) else (
    echo [1/2] Ollama server is already running.
)

echo [2/2] Opening free HTTPS Cloudflare Tunnel to http://127.0.0.1:11434 ...
echo.
echo   Copy the https://xxxx.trycloudflare.com URL printed below
echo   and paste it into Q.U.B.I.T. -> SYSTEM CONFIG -> LOCAL OLLAMA URL
echo   (Keep this window open while using qubit-bangla from your phone!)
echo ============================================================
echo.

set "CF=%LOCALAPPDATA%\cloudflared\cloudflared.exe"
if not exist "%CF%" set "CF=C:\Program Files (x86)\cloudflared\cloudflared.exe"
if not exist "%CF%" set "CF=C:\Program Files\cloudflared\cloudflared.exe"
if not exist "%CF%" set "CF=cloudflared"

"%CF%" tunnel --url http://127.0.0.1:11434 --http-host-header="localhost:11434"
pause
