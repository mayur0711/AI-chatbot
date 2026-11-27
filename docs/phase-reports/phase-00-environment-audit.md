# Phase 00 — Environment Audit Report

**Project:** The Vision Tech AI Customer Support & Sales Assistant  
**Target Website:** `https://thevisiontech.com/` (existing custom PHP site — untouched)  
**Audit Date:** 2026-11-27  
**Status:** Complete (with local runtime & EC2 audit blockers documented)

---

## 1. Executive Summary

Phase 00 inspected the local workspace, available development tooling, and official Laravel/OpenAI compatibility requirements. No application code was generated, no existing files were modified or deleted, and no DNS or production systems were touched.

**Key Findings:**
- The workspace (`E:\All Antigravity practice\Chatbot`) contains only the specification pack (`00-MASTER-INSTRUCTIONS.md`, `README.md`, `phases/PHASE-00` through `PHASE-13`) and local `.agent`/`.agents`/`.impeccable` directories. **No Laravel application or Git repository exists yet.**
- **Local runtime blockers:** `php`, `composer`, `mysql`, `docker`, and `wsl` are **not installed or not on PATH** on this Windows machine. `node` (`v24.21.0`), `npm` (`11.19.0`), `git` (`2.56.0.windows.1`), and `winget` are available.
- **Production EC2 blocker:** No AWS/EC2 access, instance specifications, OS details, or capacity metrics are available from this workspace. EC2 capacity must be audited before Phase 12 (or before committing to co-hosting on the existing server).

---

## 2. Repository & Directory Inspection

**Workspace Path:** `E:\All Antigravity practice\Chatbot`

| Item | Status | Notes |
|---|---|---|
| Existing Laravel project | Not present | Workspace has no `composer.json`, `artisan`, or `app/` directory |
| Git repository | Not initialized | `git status` returned `fatal: not a git repository` |
| Existing PHP website | Not in workspace | Lives independently; must remain untouched |
| Specification pack | Present | `00-MASTER-INSTRUCTIONS.md`, `README.md`, `phases/PHASE-00` to `PHASE-13` |

---

## 3. Local Development Environment Audit

| Component | Observed Value / Status | Requirement | Status |
|---|---|---|---|
| **Operating System** | Microsoft Windows (`10.0.26300`, X64) | Windows / Linux / macOS | OK |
| **PHP** | Not found on PATH (no Laragon/XAMPP/Herd detected) | PHP 8.3+ | **BLOCKER** |
| **Required PHP Extensions** | Cannot verify (PHP not installed) | `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`, `intl` | **BLOCKER** |
| **Composer** | Not found on PATH | Composer 2.x | **BLOCKER** |
| **MySQL** | Not found on PATH | MySQL 8.0+ | **BLOCKER** |
| **Node.js** | `v24.21.0` | Node.js 20+ (for Vite/Tailwind + TypeScript widget) | OK |
| **npm** | `11.19.0` | npm 10+ | OK |
| **Git** | `2.56.0.windows.1` | Git 2.x | OK |
| **Docker / WSL** | Not installed (`docker` missing, WSL not installed) | Optional (alternative local runtime) | N/A |
| **Package Manager** | `winget.exe` available | Used to install PHP/Composer/MySQL or Herd/Laragon | OK |
| **Disk Space (`E:\`)** | 269.88 GB total / **124.49 GB free** | >= 10 GB free | OK |
| **Disk Space (`C:\`)** | 474.72 GB total / **331.06 GB free** | >= 10 GB free | OK |
| **System Memory (RAM)** | **Unable to verify** (CIM/WMI restricted in sandboxed shell) | >= 8 GB recommended for local dev | **UNVERIFIED** |

---

## 4. Official Documentation Compatibility Check

### 4.1 Laravel
Verified against official Laravel release documentation:
- **Laravel 12:** Requires `PHP >= 8.2` (supports PHP 8.2–8.5). Released February 24, 2025.
- **Laravel 13:** Requires `PHP >= 8.3` (supports PHP 8.3–8.5). Released March 17, 2026.

**Recommendation:** Target **Laravel 13** with **PHP 8.3 or 8.4** (or Laravel 12 if a required third-party package lacks Laravel 13 support at `composer create-project` time).

### 4.2 OpenAI Responses API & File Search
Verified against OpenAI Platform documentation:
- **Responses API:** `POST https://api.openai.com/v1/responses`
- **File Search Tool:** Configured in `tools` with:
  ```json
  {
    "type": "file_search",
    "vector_store_ids": ["vs_..."],
    "max_num_results": 10
  }
  ```
- **Vector Stores:** Managed via `/v1/vector_stores`, `/v1/vector_stores/{id}/files`, and `/v1/files`.
- **Implementation Pattern:** Use Laravel's `Http` client (Guzzle) behind an `AiProviderInterface` abstraction so business logic does not couple directly to OpenAI's HTTP schema and supports strict timeouts, retries on safe operations, and future provider migration.

---

## 5. Hosting & EC2 Capacity Audit

**Current Status:** **BLOCKED / UNVERIFIED**

No SSH access, AWS account details, or EC2 instance metrics exist in this workspace. Before Phase 12 (or before finalizing co-hosting vs. separate instance), the following must be audited on the existing EC2 host:
1. OS and version (e.g., Ubuntu 22.04/24.04 LTS, Amazon Linux 2023).
2. vCPU count, total/available RAM, and swap configuration.
3. Free disk space on `/` and storage mount points.
4. Existing web server (Nginx vs. Apache) and PHP-FPM version(s).
5. Existing MySQL/MariaDB version and memory allocation.
6. Current CPU/RAM/disk utilization under normal traffic for `thevisiontech.com`.
7. Process supervision availability (`systemd` / `supervisor`) and `cron` access.

**Minimum Recommended Capacity (if co-hosted):** 2+ vCPU, 4 GB RAM (2 GB minimum only if MySQL + existing site have low memory footprint), 20+ GB free SSD, Nginx/Apache + PHP 8.3-FPM + MySQL 8.0+.

---

## 6. DNS & SSL Requirements (Proposals Only — No Changes Made)

Proposed subdomains:
- `chatadmin.thevisiontech.com` — Laravel Admin UI (Blade + Tailwind + Alpine.js)
- `chatapi.thevisiontech.com` — Public & Widget API (`/api/v1/*`)
- `chatwidget.thevisiontech.com` — Static/cached TypeScript-compiled `widget.js` bundle

Requirements:
- **DNS:** A/AAAA records (or CNAME) pointing to the target server/load balancer.
- **SSL/TLS:** Valid HTTPS certificates for all three subdomains (e.g., Let's Encrypt via Certbot or AWS ACM if behind ALB/CloudFront), with HTTP→HTTPS redirect and HSTS.
- **CORS:** `chatapi.thevisiontech.com` must allow `https://thevisiontech.com` (and `www.thevisiontech.com` if used) via strict origin allowlist, never `*`.

---

## 7. Required Secrets & Configuration Variables (Names Only)

No secret values are requested, printed, or stored in Git:
- **App:** `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`
- **Domains:** `ADMIN_APP_URL`, `API_APP_URL`, `WIDGET_APP_URL`, `ALLOWED_WIDGET_ORIGINS`
- **Database:** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- **Queue / Cache:** `QUEUE_CONNECTION` (`database` initially), `CACHE_STORE`
- **OpenAI:** `OPENAI_API_KEY`, `OPENAI_MODEL`, `OPENAI_TIMEOUT_SECONDS`, `OPENAI_MAX_OUTPUT_TOKENS`, `OPENAI_FILE_SEARCH_MAX_RESULTS`
- **Mail (optional, for lead notifications):** `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
- **Security / Retention:** `VISITOR_TOKEN_TTL_DAYS`, `CHAT_RATE_LIMIT_PER_MINUTE`, `CRAWLER_USER_AGENT`

---

## 8. Blockers, Assumptions, Risks & Effort Estimate

### Blockers (Must Resolve Before Phase 01)
1. **Local PHP 8.3+, Composer, and MySQL 8+ are not installed** on this workstation.
2. **Local system RAM** could not be verified from inside the sandboxed shell.
3. **EC2 server specs and access** are unavailable (blocks deployment sizing, not local Phase 01–11 development).

### Key Assumptions
- The existing `thevisiontech.com` PHP site will remain completely separate and will only receive the single `<script>` embed tag in Phase 12 after staging verification.
- Database queue driver (`database`) is sufficient for MVP; Redis is deferred unless load justifies it.
- OpenAI API billing and an API key will be available by Phase 06.

### Key Risks
1. **Confidentiality / Restricted Data Leakage:** Mitigated by multi-layer defense (pre-ingestion exclusion, admin approval workflow, backend vector-store scoping, prompt rules, response validation, and mandatory Phase 11 regression suite).
2. **SSRF via Website Crawler:** Mitigated by strict URL/scheme validation, DNS resolution IP checks (blocking loopback/private/link-local/metadata), redirect revalidation, and no JS execution.
3. **Widget CSS/JS Conflicts on Existing PHP Site:** Mitigated by Shadow DOM isolation and zero external framework dependencies in `widget.js`.

### Estimated Effort (Phases 01–13)
- **Phase 01–03 (Foundation, Auth, Core DB):** ~3–4 days
- **Phase 04–05 (Knowledge Base & Secure Crawler):** ~4–5 days
- **Phase 06–07 (OpenAI RAG & Public Conversation API):** ~3–4 days
- **Phase 08–10 (Shadow DOM Widget, Leads, Analytics):** ~4–5 days
- **Phase 11–13 (Security QA, Deployment, Handover):** ~3–4 days
- **Total Estimate:** ~17–22 engineering days (sequential, gated by phase reviews).

---

## 9. Acceptance Criteria Verification

- [x] No production website files or DNS records have been changed.
- [x] No secrets are printed or committed.
- [x] Versions and compatibility are based on actual inspection and official documentation.
- [x] Risks and blockers are documented.
- [ ] Phase 01 is held pending user review and approval of this Phase 00 report.
