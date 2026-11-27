# Implementation Checklist & Phase Plan

## Pre-Phase 01 Dependency Checklist (Must Be Resolved First)

- [ ] **Install PHP 8.3+ (with required extensions)** on local dev machine and add to PATH.
- [ ] **Install Composer 2.x** on local dev machine.
- [ ] **Install MySQL 8.0+** locally (and create local dev database/user).
- [ ] **Verify local system RAM** (>= 8 GB recommended).
- [ ] **Initialize Git repository** (`git init`) at Phase 01 start with `.gitignore` excluding `.env`, `vendor/`, `node_modules/`.
- [ ] **Confirm EC2 audit access** (needed prior to Phase 12; does not block Phases 01–11).
- [ ] **Confirm OpenAI API key availability** (needed prior to Phase 06).

---

## Sequential Phase Plan

| Phase | Title | Key Dependencies | Gate / Deliverable |
|---|---|---|---|
| **00** | Environment Audit & Planning | None | `phase-00-environment-audit.md` + architecture/security/deployment docs (**Current**) |
| **01** | Laravel Foundation | PHP 8.3+, Composer, MySQL 8+ | Booting Laravel app, DB migrations, private storage, queue test job, initial Git commit |
| **02** | Admin Auth & Dashboard Shell | Phase 01 | Login/logout, Super Admin / Admin roles, responsive Blade/Tailwind/Alpine shell, audit log |
| **03** | Database & Core Backend | Phase 02 | Full schema migrations, models, factories, policies, API route conventions |
| **04** | Knowledge Base & Document Ingestion | Phase 03 | Private upload, PDF/DOCX/TXT/MD extraction, security screening, approval workflow |
| **05** | Secure Website Crawler | Phase 04 | SSRF-hardened crawler, domain allowlists, preview/approval, scheduled recrawl |
| **06** | OpenAI Integration & RAG | Phase 04–05, OpenAI Key | `AiProviderInterface`, Responses API + File Search + Vector Stores, prompt/response guardrails |
| **07** | Conversation Engine & Public API | Phase 06 | `/api/v1/chat/*` & `/widget/config`, visitor session tokens, rate limits, cross-session tests |
| **08** | Website Chat Widget | Phase 07, Node/npm | TypeScript + Shadow DOM `widget.js`, responsive UI, history restore, single `<script>` embed |
| **09** | Lead Generation & Enquiries | Phase 07–08 | Guided consent-based lead flow, admin lead management, permissioned CSV export |
| **10** | Analytics & Reporting | Phase 03, 07, 09 | Real aggregate metrics, date/service filters, CSV export, labelled cost estimates |
| **11** | Security, QA & Regression | Phase 01–10 | Full security test suite, 8 mandatory confidentiality prompts, zero critical/high defects |
| **12** | Production Deployment | Phase 11, EC2 Audit, DNS Approval | EC2 setup, subdomains + HTTPS, queue/cron, backups, staging then live embed |
| **13** | Handover & Documentation | Phase 12 | Full ops/admin/dev docs, training guide, known limitations |
