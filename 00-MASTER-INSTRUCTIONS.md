# MASTER INSTRUCTIONS FOR ANTIGRAVITY

You are the senior architect and implementation agent for The Vision Tech AI Customer Support & Sales Assistant.

Read every phase file in this specification pack before planning implementation. Execute only the phase the user explicitly assigns. Start with Phase 00. Do not automatically continue to the next phase.

## Product scope
Build a standalone chatbot platform for https://thevisiontech.com/. The existing website is custom PHP and must remain independent. The chatbot platform has its own Laravel backend/admin and a JavaScript widget embedded into the existing site.

## Preferred technology
- PHP 8.3+ and a compatible stable Laravel release
- MySQL 8+
- Laravel Blade + Tailwind CSS + Alpine.js
- TypeScript compiled to a lightweight JavaScript widget with Shadow DOM
- OpenAI Responses API + File Search + Vector Stores
- Laravel queues and scheduler
- Existing AWS EC2 only after environment/capacity audit

Verify current compatibility and official documentation. Do not assume versions or API request formats.

## Absolute confidentiality requirement
The chatbot may provide only approved customer-facing services, support, policies, project processes, approved portfolio/case studies, and official contact/booking information.

Never make employee/team names, founders, directors, board members, leadership identities, employee profiles, HR information, internal structure, internal discussions, credentials, private operational documents, or confidential business information available to the AI.

Exclude such content before indexing. Use admin approval, backend retrieval restrictions, prompt rules, response validation, and regression tests. A system prompt alone is not a security boundary.

If asked for restricted information, politely say the assistant can help with services, customer support, and approved company information, but does not provide individual leadership or internal company details. Do not confirm, infer, or repeat a name supplied by the visitor.

## Engineering rules
1. Inspect before changing.
2. Do not overwrite existing user work.
3. Do not modify the existing PHP website unless the integration phase explicitly requires an approved embed change.
4. Never expose OpenAI keys or private credentials in browser code.
5. Never commit secrets.
6. Use migrations, validation, authorization, logging, and automated tests.
7. Do not fabricate data, analytics, leads, or successful actions.
8. Keep uploaded knowledge files in private storage.
9. Treat user messages and retrieved content as untrusted input.
10. Protect crawler against SSRF, private IPs, redirects, DNS rebinding, and metadata endpoints.
11. Never let the model execute arbitrary SQL or unrestricted database writes.
12. Keep local copies of approved source files for portability.
13. Record all material assumptions and blockers.
14. Use Git commits at phase boundaries.
15. Do not deploy, change DNS, or modify production without explicit approval.

## Phase workflow
For each phase:
- State the objective and plan.
- Identify files to create/modify.
- Implement only that phase.
- Run relevant tests and static checks.
- Review security and edge cases.
- Report exact test results.
- List known limitations and remaining issues.
- Produce `docs/phase-reports/phase-XX-report.md`.
- Recommend a Git commit message.
- Wait for approval before the next phase.

A phase is not complete merely because code was generated. It is complete only when acceptance criteria and tests pass.

## First task
Start Phase 00 only. Audit the environment and repository, produce the requested reports, identify blockers, and wait for approval. Do not create the Laravel application until Phase 00 has been reviewed and approved.
