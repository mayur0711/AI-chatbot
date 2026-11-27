# The Vision Tech AI Assistant — Antigravity Phase Pack

This folder contains the implementation specification split into sequential phase files.

## How to use
1. Open the project folder/repository in Antigravity.
2. Give Antigravity `00-MASTER-INSTRUCTIONS.md` first.
3. Then provide only `PHASE-00-environment-audit.md`.
4. Review and approve the Phase 00 audit before asking it to proceed.
5. Provide one phase file at a time.
6. Require tests and a phase report before moving forward.
7. Keep all phase files in the repository under `docs/antigravity-spec/` for reference.

## Recommended order
- Phase 00 — Environment audit
- Phase 01 — Laravel foundation
- Phase 02 — Admin authentication/dashboard
- Phase 03 — Database/core backend
- Phase 04 — Knowledge base/document ingestion
- Phase 05 — Secure crawler
- Phase 06 — OpenAI/RAG
- Phase 07 — Conversation engine/public API
- Phase 08 — Website widget
- Phase 09 — Lead generation
- Phase 10 — Analytics
- Phase 11 — Security and QA
- Phase 12 — Production deployment
- Phase 13 — Handover

## Critical gate
Do not allow Antigravity to implement all phases in one pass. Phase 00 must be reviewed first. Do not deploy or modify DNS/production website without explicit approval.

---

## Local Development Setup (Windows + `F:\php83` + `F:\xampp` MariaDB)

1. Ensure `F:\php83` is on your `PATH` for the terminal session and **MySQL** is started in `F:\xampp\xampp-control.exe`.
2. Create the database `visiontech_chatbot` in MariaDB/MySQL (e.g., via phpMyAdmin or `mysql -u root -e "CREATE DATABASE IF NOT EXISTS visiontech_chatbot;"`).
3. Copy `.env.example` to `.env` and generate an app key if needed:
   ```powershell
   $env:PATH = "F:\php83;$env:PATH"
   php artisan key:generate
   php artisan migrate
   ```
4. Run quality checks and tests:
   ```powershell
   php vendor/bin/pint --test
   php artisan test
   ```
5. Run local queue worker and server:
   ```powershell
   php artisan queue:work database
   php artisan serve
   ```
