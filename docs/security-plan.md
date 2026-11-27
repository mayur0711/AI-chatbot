# Security & Confidentiality Plan — The Vision Tech AI Assistant

---

## 1. Absolute Confidentiality Boundary

The assistant may **only** discuss approved customer-facing services, support guidance, policies, project processes, approved portfolio/case studies, and official contact/booking information.

**Strictly Prohibited Content:**
- Employee/team names, profiles, or reporting lines
- Founders, directors, board members, or leadership identities
- HR material, internal org charts, private meeting notes
- Internal financials, credentials, server secrets, or private operations

**Defense-in-Depth Controls (Prompting Alone Is Insufficient):**
1. **Pre-Ingestion Exclusion:** Crawler URL exclusion rules + upload security screening flag/block restricted terms and patterns before approval.
2. **Human Approval Gate:** Knowledge follows `Draft → Extraction → Security Screening → Preview → Administrator Approval → Indexing → Active`. Unapproved, rejected, or deactivated sources are never uploaded to OpenAI Vector Stores.
3. **Retrieval Scoping:** Backend binds each chatbot strictly to its own approved `vector_store_id`; visitors cannot supply or override store IDs.
4. **Centralized System Prompt + Refusal Policy:** Versioned prompt instructs the model to refuse restricted queries without confirming, inferring, or repeating visitor-supplied names.
5. **Response Validation:** Server-side post-check inspects assistant output for leaked internal IDs, file paths, or prohibited patterns before returning to the visitor.
6. **Mandatory Regression Suite (Phase 11):** Automated tests for all 8 mandatory confidentiality prompts plus adversarial prompt-injection cases.

---

## 2. Application & Infrastructure Security

- **Secrets Management:** `.env` excluded from Git; `OPENAI_API_KEY` and DB credentials exist only server-side. Never exposed in Blade HTML, API responses, or `widget.js`.
- **Admin Authentication & RBAC:** Laravel session auth with `HttpOnly`, `Secure`, `SameSite=Lax` cookies, CSRF protection, login rate limiting, and strict `Super Administrator` vs `Administrator` policies.
- **Public API & Session Ownership:** Cryptographically random visitor session tokens bound server-side to conversations. Cross-conversation reads/writes return `403`/`404`. `Origin`/`Referer` are never used as authentication.
- **Rate Limiting & Abuse:** Per-IP and per-session rate limits on `/api/v1/chat/start`, `/message`, and `/lead`, plus payload size limits and duplicate-submission protection.
- **Private File Storage:** Uploaded documents stored in `storage/app/private/knowledge/` with strict extension, MIME, and size validation; no direct web access.
- **Database Safety:** Eloquent/query builder parameter binding only; AI never generates or executes SQL or arbitrary DB writes.

---

## 3. Website Crawler SSRF Hardening (Phase 05)

- Allow `http://` and `https://` schemes only.
- Enforce administrator-approved domain and URL path allowlists.
- Resolve DNS before connecting and reject loopback (`127.0.0.0/8`, `::1`), private (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `fc00::/7`), link-local (`169.254.0.0/16`, `fe80::/10`), multicast, and cloud metadata IPs (`169.254.169.254`).
- Pin resolved IP / revalidate on every HTTP redirect; cap max redirects, response size, timeout, crawl depth, and page count.
- Never execute page JavaScript.

---

## 4. Logging & Privacy

- Minimal visitor data collection (no unnecessary PII).
- Lead capture requires explicit affirmative consent with stored consent text/version and timestamp.
- Logs redact tokens, API keys, and sensitive headers; production error pages never expose stack traces.
