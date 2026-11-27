# Phase 05 — Secure Website Crawler Report

**Project:** The Vision Tech AI Customer Support & Sales Assistant  
**Date:** 2026-11-27  
**Status:** Complete & Verified (all acceptance criteria passed)

---

## 1. Objective & Scope

Implement an SSRF-hardened website crawler that fetches only administrator-approved public URLs and XML sitemaps, respects `robots.txt` and restricted-path exclusions, strips navigation/footer/script noise, and stages extracted pages in `pending_review` without auto-indexing.

---

## 2. Files Created & Modified

- **Database & Models:**
  - [2026_11_27_000017_create_crawl_runs_table.php](file:///e:/All%20Antigravity%20practice/Chatbot/database/migrations/2026_11_27_000017_create_crawl_runs_table.php) — Crawl run history, counts, status, and safe error logs.
  - [CrawlRun.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Models/CrawlRun.php) & [Website.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Models/Website.php).
- **SSRF Guard & Crawler Pipeline:**
  - [SsrfGuard.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Services/Crawler/SsrfGuard.php) — Enforces HTTP/HTTPS only, approved host matching, port `80`/`443` restriction, DNS resolution validation against loopback/private/link-local/multicast/metadata IPs, and mandatory exclusions (`/team`, `/employees`, `/leadership`, `/board`, `/founder`, `/hr`, `/careers`, `/internal`, `/admin`).
  - [RobotsTxtParser.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Services/Crawler/RobotsTxtParser.php) — Parses `robots.txt` `Disallow` rules.
  - [SafeHttpFetcher.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Services/Crawler/SafeHttpFetcher.php) — Manual redirect loop (max 3 hops) revalidating `SsrfGuard` on every hop, `CURLOPT_RESOLVE` IP pinning for DNS rebinding defense, 15s timeout, 2 MB cap, and strict `Content-Type` allowlist.
  - [SecureCrawlerService.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Services/Crawler/SecureCrawlerService.php) — Stages new/changed pages as `pending_review` with `SecurityScreener` and deactivates 404/410 removed pages (`KnowledgeStoreAssignment.status = 'removed'`).
- **Queue, Scheduler & Admin UI:**
  - [CrawlWebsiteJob.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Jobs/CrawlWebsiteJob.php), [RecrawlDueWebsitesCommand.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Console/Commands/RecrawlDueWebsitesCommand.php), [routes/console.php](file:///e:/All%20Antigravity%20practice/Chatbot/routes/console.php).
  - [CrawlerController.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Http/Controllers/Admin/CrawlerController.php), [routes/web.php](file:///e:/All%20Antigravity%20practice/Chatbot/routes/web.php), [index.blade.php](file:///e:/All%20Antigravity%20practice/Chatbot/resources/views/admin/crawler/index.blade.php).
- **Tests:**
  - [SecureCrawlerTest.php](file:///e:/All%20Antigravity%20practice/Chatbot/tests/Feature/SecureCrawlerTest.php)

---

## 3. Verification & Test Results

- **MariaDB Migration (`php artisan migrate --force`):** **PASSED** (`2026_11_27_000017_create_crawl_runs_table`)
- **Laravel Pint (`php vendor/bin/pint --test`):** **PASSED**
- **PHPUnit (`php artisan test`):** **PASSED** — `26` tests, `166` assertions (including SSRF private/loopback/metadata/DNS-rebinding tests, redirect revalidation, `robots.txt` & `/team`/`/careers` exclusions, `pending_review` staging, 404 deactivation, and unapproved host rejection).

---

## 4. Known Limitations & Notes

- Pages requiring client-side JavaScript rendering are intentionally not executed by the crawler (`no JS execution` rule); static HTML and server-rendered pages are supported.
- Recommended Git commit message:
  `feat(phase-05): implement SSRF-hardened website crawler, scheduler, and admin UI`

---

## 5. Acceptance Criteria Checklist

- [x] Private IP, loopback, DNS rebinding, redirect, and cloud metadata SSRF cases are blocked.
- [x] Only administrator-approved domains/hosts are crawled.
- [x] No crawled page is indexed without manual administrator approval.
- [x] Removed (404/410) or rejected pages are deactivated and marked `removed` in store assignments.
