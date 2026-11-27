# Deployment & Topology Plan — The Vision Tech AI Assistant

> **Note:** No production server changes, DNS updates, or deployments will be executed until Phase 00–11 are complete and explicit user approval is granted in Phase 12.

---

## 1. Deployment Topology

The existing custom PHP website (`https://thevisiontech.com/`) remains completely independent. The chatbot platform is deployed as a standalone Laravel application with three subdomain entry points:

| Subdomain (Proposed) | Purpose | Routing / Serving |
|---|---|---|
| `chatadmin.thevisiontech.com` | Admin Dashboard (Blade + Tailwind + Alpine) | Nginx/Apache → PHP-FPM (`public/index.php`) |
| `chatapi.thevisiontech.com` | Public Widget & Chat API (`/api/v1/*`) | Nginx/Apache → PHP-FPM (`public/index.php`) |
| `chatwidget.thevisiontech.com` | Compiled `widget.js` bundle | Nginx/Apache static file serving (with Gzip/Brotli + Cache-Control) |

---

## 2. Host & Capacity Requirements (EC2 Audit Pending)

Before deploying to the existing AWS EC2 instance, an environment audit must confirm:
- **OS:** Ubuntu 22.04/24.04 LTS or Amazon Linux 2023
- **Runtime:** PHP 8.3+ with `php-fpm` and required extensions
- **Database:** MySQL 8.0+ (separate logical database & dedicated least-privilege DB user)
- **Headroom:** Sufficient CPU, RAM (recommended >= 2–4 GB total if co-hosted), and disk (>= 20 GB free) so the existing `thevisiontech.com` site is never starved.

If the existing EC2 lacks headroom or runs an incompatible PHP/MySQL version that cannot be safely upgraded alongside the legacy PHP site, deploy the chatbot platform on a dedicated EC2 instance (e.g., `t3.small` or `t3.medium`).

---

## 3. Process Supervision & Cron

- **Queue Worker:** Managed by `supervisor` or `systemd` running `php artisan queue:work database --sleep=3 --tries=3 --max-time=3600` with automatic restart.
- **Scheduler:** Single cron entry running `* * * * * cd /var/www/chatbot && php artisan schedule:run >> /dev/null 2>&1`.

---

## 4. DNS, SSL/TLS & CORS

- **DNS:** A/AAAA/CNAME records for `chatadmin`, `chatapi`, and `chatwidget` (created only after explicit approval).
- **TLS:** Let's Encrypt (Certbot) or AWS ACM certificates with TLS 1.2+, HTTP→HTTPS redirect, and HSTS.
- **CORS:** `chatapi.thevisiontech.com` allows only `https://thevisiontech.com` (and `https://www.thevisiontech.com` if active).
- **CSP:** If `thevisiontech.com` uses a Content-Security-Policy header, allow `script-src https://chatwidget.thevisiontech.com` and `connect-src https://chatapi.thevisiontech.com`.

---

## 5. Website Integration (Phase 12)

Single async script tag placed before `</body>` on `thevisiontech.com` (tested on staging first):
```html
<script src="https://chatwidget.thevisiontech.com/widget.js" data-chatbot-id="PUBLIC_CHATBOT_ID" async></script>
```

---

## 6. Rollback Procedure

1. Remove the `<script>` embed tag from `thevisiontech.com` to immediately disable the widget on the live site without affecting the rest of the website.
2. Point Nginx symlink / release directory back to the previous known-good release, run `php artisan config:cache` & `php artisan queue:restart`, and restore DB snapshot if a migration caused issues.
