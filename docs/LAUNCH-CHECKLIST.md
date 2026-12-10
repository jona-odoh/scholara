# Scholara Production Launch Checklist

Complete all 10 checkpoints before onboarding live schools onto `https://app.scholara.ng`.

---

| # | Checkpoint | Verification Step | Owner | Status |
|---|---|---|---|---|
| 1 | **VPS & Runtime Provisioned** | Ubuntu 24.04 LTS (4GB RAM), PHP 8.4-FPM, Nginx, PostgreSQL 16, Redis, and Supervisor running (`systemctl status nginx php8.4-fpm postgresql redis-server supervisor`). | DevOps | [ ] |
| 2 | **SSL & Security Headers Active** | Certbot TLS certificate issued for `app.scholara.ng`, HTTPS redirect enforced, `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, and `storage/` + `bootstrap/cache/` owned by `www-data`. | DevOps | [ ] |
| 3 | **Live Payment Keys Configured** | Live `PAYSTACK_PUBLIC_KEY` / `PAYSTACK_SECRET_KEY` (and optional `FLUTTERWAVE_*` / `STRIPE_*`) set in `.env`, Paystack webhook URL `https://app.scholara.ng/api/v1/webhooks/paystack` registered in Paystack Dashboard. | Founder / DevOps | [ ] |
| 4 | **Live SMS & Mail Gateways Verified** | Live `TERMII_API_KEY`, approved `TERMII_SENDER_ID`, `BULKSMS_NG_API_TOKEN`, and SMTP/Resend `MAIL_*` keys configured; send 1 test SMS and 1 test email and confirm delivery in `sms_logs`. | DevOps | [ ] |
| 5 | **Queues & Cron Scheduler Running** | `supervisorctl status` shows `scholara-worker:*` `RUNNING`; `crontab -u www-data -l` contains `* * * * * php artisan schedule:run`; `CRON_TOKEN` (32+ random chars) set and `GET /cron/subscription_check?token=...` returns `200 OK`. | DevOps | [ ] |
| 6 | **Automated Backup & Restore Tested** | Run `php artisan backup:run`, confirm per-school SQL dump exists under `storage/app/uploads/school-{id}-{slug}/backups/`, verify offsite S3/Google Drive sync, and test restore into a staging database. | DevOps | [ ] |
| 7 | **Database Migrated & QA Suite Green** | `php artisan migrate --force` clean on PostgreSQL 16; `php artisan test` passes 100% in CI with zero failures or skipped critical checks. | Engineering | [ ] |
| 8 | **Pilot School Onboarded End-to-End** | Register 1 pilot school via `/register-school`, confirm isolated `/{school_slug}` portal loads, verify classes/sections/subjects/staff created, and import at least 10 students cleanly. | Onboarding | [ ] |
| 9 | **End-to-End Fee Payment Verified** | Generate 1 live student invoice, pay a small live test amount (e.g., ₦100) via Paystack from `/portal/fees`, confirm webhook marks payment `verified`, invoice balance updates accurately in kobo, and PDF receipt downloads. | Finance QA | [ ] |
| 10 | **End-to-End Report Card Printed** | Enter CA1 + CA2 + Exam scores for 1 pilot student, publish results, download the generated Report Card PDF (checking photo, breakdown, average, position, remarks, signatures) and Master Broadsheet PDF. | Academics QA | [ ] |

---

## Go-Live Sign-Off

- **Release Tag / Commit:** `________________________`
- **Launch Date (UTC):** `________________________`
- **Approved By:** `________________________`
