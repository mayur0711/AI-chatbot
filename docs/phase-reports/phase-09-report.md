# Phase 09 — Lead Generation & Enquiries Report

**Project:** The Vision Tech AI Customer Support & Sales Assistant  
**Date:** 2026-11-27  
**Status:** Complete & Verified (all acceptance criteria passed)

---

## 1. Objective & Scope

Implement a guided, consent-based project enquiry flow inside the Shadow DOM chat widget (`POST /api/v1/chat/lead`) paired with Admin Lead Management (filtering, status updates, internal notes, permissioned formula-safe CSV export, and optional queued email notifications).

---

## 2. Files Created & Modified

- **Widget Enquiry Flow:**
  - [api.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/api.ts), [styles.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/styles.ts), [widget.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/widget.ts), and rebuilt [widget.js](file:///e:/All%20Antigravity%20practice/Chatbot/public/widget/widget.js).
- **Backend & Notifications:**
  - [ChatController.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Http/Controllers/Api/V1/ChatController.php) — Returns official contact URL and dispatches [SendLeadNotificationJob.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Jobs/SendLeadNotificationJob.php) + [NewLeadNotificationMail.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Mail/NewLeadNotificationMail.php) only when mail is configured.
  - [LeadsController.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Http/Controllers/Admin/LeadsController.php) — Filterable list, detail view, status updates (`new`, `contacted`, `qualified`, `converted`, `not_interested`, `closed`), internal notes, and formula-safe CSV export.
  - [routes/web.php](file:///e:/All%20Antigravity%20practice/Chatbot/routes/web.php), [leads/index.blade.php](file:///e:/All%20Antigravity%20practice/Chatbot/resources/views/admin/leads/index.blade.php), [leads/show.blade.php](file:///e:/All%20Antigravity%20practice/Chatbot/resources/views/admin/leads/show.blade.php).
- **Tests:**
  - [LeadGenerationTest.php](file:///e:/All%20Antigravity%20practice/Chatbot/tests/Feature/LeadGenerationTest.php)

---

## 3. Verification & Test Results

- **TypeScript (`npx tsc -p widget/tsconfig.json`):** **PASSED**
- **Widget Build (`npm run build:widget`):** **PASSED**
- **Laravel Pint (`php vendor/bin/pint --test`):** **PASSED**
- **PHPUnit (`php artisan test`):** **PASSED** — `38` tests, `254` assertions.

---

## 4. Known Limitations & Notes

- Outbound lead notification emails remain disabled while `MAIL_MAILER=log`; configuring SMTP in `.env` activates `SendLeadNotificationJob`.
- Recommended Git commit message:
  `feat(phase-09): implement consent-based lead generation flow, admin CRM, and safe CSV export`

---

## 5. Acceptance Criteria Checklist

- [x] Invalid data and missing consent are rejected (`422`).
- [x] Consent text, version, and UTC timestamp are persisted.
- [x] Lead links to the owning conversation.
- [x] Success confirmation is shown only after backend `201` persistence.
- [x] Only authorized admins can view/update/export leads.
