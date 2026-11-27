# Phase 08 — Website Chat Widget Report

**Project:** The Vision Tech AI Customer Support & Sales Assistant  
**Date:** 2026-11-27  
**Status:** Complete & Verified (all acceptance criteria passed)

---

## 1. Objective & Scope

Build a lightweight, framework-free TypeScript chat widget compiled to `public/widget/widget.js` with **Shadow DOM** CSS isolation, session persistence, history restoration, typing/retry states, feedback controls, and an Admin **Chatbot Settings** page with a single `<script>` embed snippet.

---

## 2. Files Created & Modified

- **TypeScript Widget (`widget/`):**
  - [tsconfig.json](file:///e:/All%20Antigravity%20practice/Chatbot/widget/tsconfig.json), [vite.config.mjs](file:///e:/All%20Antigravity%20practice/Chatbot/widget/vite.config.mjs), [package.json](file:///e:/All%20Antigravity%20practice/Chatbot/package.json) (`build:widget`).
  - [types.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/types.ts), [api.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/api.ts), [styles.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/styles.ts), [widget.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/widget.ts), [index.ts](file:///e:/All%20Antigravity%20practice/Chatbot/widget/src/index.ts).
  - Compiled production bundle: [public/widget/widget.js](file:///e:/All%20Antigravity%20practice/Chatbot/public/widget/widget.js).
- **CORS, Settings & Demo:**
  - [config/cors.php](file:///e:/All%20Antigravity%20practice/Chatbot/config/cors.php) — Origin allowlist via `ALLOWED_WIDGET_ORIGINS`.
  - [ChatbotSettingsController.php](file:///e:/All%20Antigravity%20practice/Chatbot/app/Http/Controllers/Admin/ChatbotSettingsController.php), [settings/edit.blade.php](file:///e:/All%20Antigravity%20practice/Chatbot/resources/views/admin/settings/edit.blade.php), [widget-demo.blade.php](file:///e:/All%20Antigravity%20practice/Chatbot/resources/views/widget-demo.blade.php), [routes/web.php](file:///e:/All%20Antigravity%20practice/Chatbot/routes/web.php).
- **Tests:**
  - [WidgetAndSettingsTest.php](file:///e:/All%20Antigravity%20practice/Chatbot/tests/Feature/WidgetAndSettingsTest.php)

---

## 3. Verification & Test Results

- **TypeScript Type-Check (`npx tsc -p widget/tsconfig.json`):** **PASSED**
- **Widget Bundle Build (`npm run build:widget`):** **PASSED** (`public/widget/widget.js`, `17.64 kB` / `4.93 kB` gzip)
- **Laravel Pint (`php vendor/bin/pint --test`):** **PASSED**
- **PHPUnit (`php artisan test`):** **PASSED** — `36` tests, `230` assertions.

---

## 4. Known Limitations & Notes

- Live integration testing on the actual `thevisiontech.com` custom PHP staging page happens in Phase 12 once deployed.
- Recommended Git commit message:
  `feat(phase-08): build TypeScript Shadow DOM chat widget, settings UI, and CORS config`

---

## 5. Acceptance Criteria Checklist

- [x] Widget works via a single async `<script>` tag without requiring React/Vue/Laravel on the host site.
- [x] Widget CSS is isolated inside Shadow DOM.
- [x] Responsive mobile layout, ARIA dialog/live labels, and Escape/keyboard navigation are implemented.
- [x] Visitor session (`visitor_token`, `conversation_id`) persists and restores history without storing secrets.
