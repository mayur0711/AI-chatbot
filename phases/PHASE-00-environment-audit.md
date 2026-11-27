# Phase 00 — Environment Audit & Technical Planning

## Objective
Inspect the development and deployment environment and produce a verified implementation plan. **Do not write application code in this phase.**

## Context
Project: The Vision Tech AI Customer Support & Sales Assistant  
Website: https://thevisiontech.com/  
Existing website: custom PHP; it must remain independent and must not be migrated to Laravel.  
Recommended application stack:
- PHP 8.3+ and a compatible stable Laravel release
- MySQL 8+
- Laravel Blade + Tailwind CSS + Alpine.js for the admin
- TypeScript compiled to a lightweight JavaScript widget, isolated with Shadow DOM
- OpenAI Responses API + File Search + Vector Stores
- Laravel Queues and Scheduler; database queue initially, Redis only if justified
- Existing AWS EC2, subject to capacity and configuration audit
- Nginx or Apache with PHP-FPM

## Tasks
1. Inspect current working directory and repository. Do not overwrite or delete existing files.
2. Record OS, PHP, Composer, Node.js/npm, MySQL, required PHP extensions, Git, available disk and memory.
3. Determine whether a Laravel project already exists.
4. Identify hosting constraints and whether the existing EC2 can safely host this application.
5. Identify DNS/SSL requirements for suggested subdomains:
   - chatadmin.thevisiontech.com
   - chatapi.thevisiontech.com
   - chatwidget.thevisiontech.com
   Treat these as proposals; do not change DNS.
6. Check current official Laravel and OpenAI documentation for compatible implementation patterns.
7. Identify required secrets and configuration variables without requesting or printing their values.
8. Propose the final application architecture, deployment topology, folder structure, queue strategy, storage strategy, backup strategy, and security boundaries.
9. Identify blockers, assumptions, risks, and estimated effort.
10. Produce a phase plan and a dependency checklist.

## Deliverables
- `docs/phase-reports/phase-00-environment-audit.md`
- `docs/architecture.md`
- `docs/deployment-plan.md`
- `docs/security-plan.md`
- `docs/implementation-checklist.md`

## Acceptance criteria
- No production website files or DNS records have been changed.
- No secrets are printed or committed.
- Versions and compatibility are based on actual inspection, not guesses.
- Risks and blockers are documented.
- Phase 1 is not started until the audit report is presented and approved.
