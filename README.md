# personalaimodel

Private 24/7 Personal AI Virtual Assistant built with **Laravel** and the **Gemini Interactions API**.

## Features
- **AI Command Center:** Chat in Banglish, Bangla, or English with autonomous function-calling tools.
- **Task & Schedule Runner:** Schedule tasks & reminders that execute automatically (`php artisan assistant:run-due` or `/cron/run?token=...`).
- **Gmail Assistant:** Sync unread emails, generate AI summaries & draft replies with 1-click Approval Queue.
- **YouTube Upload Manager:** AI SEO Title/Description/Tags generator + scheduled uploads from local file or Google Drive.
- **Telegram Bot Remote Control:** Mobile notifications & remote command execution via webhook (`/telegram/webhook`) or local polling (`php artisan telegram:listen`).

## Quick Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Default owner login (change anytime in Settings or via `OWNER_EMAIL` / `OWNER_PASSWORD` in `.env`):
- Email: `owner@myai.local`
- Password: `assistant123`
- Reset anytime: `php artisan assistant:reset-owner`
