# Customer Support & Sales Assistant

An embeddable, Shadow DOM AI customer support and lead-generation platform built with **Laravel**, **Tailwind CSS**, **Alpine.js**, **TypeScript**, and the **OpenAI Responses API + Vector Stores**.

Designed to embed cleanly into any independent website via a single async `<script>` tag while keeping all API keys, knowledge files, lead records, and admin controls isolated on the backend.

---

## Screenshots

### Embeddable Shadow DOM Chat Widget
![ AI Chat Widget Demo](docs/screenshots/widget-demo.png)

### Admin Portal Sign-In & Human Verification
![ Admin Login Screen](docs/screenshots/admin-login.png)

---

## Key Features

### Visitor Chat Widget (`widget/src/`)
- **CSS-Isolated Shadow DOM**: Zero style leakage between the host website and the chat widget (`attachShadow({ mode: 'open' })`).
- **Real-Time SSE Streaming**: Streams AI responses token-by-token via `POST /api/v1/chat/message/stream` with automatic fallback to standard JSON requests.
- **Proactive Greeting & Smart Triggers**: Configurable teaser bubble above the launcher triggered by time delay and/or scroll percentage, with per-session dismissal memory.
- **Per-Page Widget Rules**: Wildcard URL path rules (e.g., `/shopify*`) override welcome copy, proactive teaser text, and suggested prompts per page.
- **Rich Actions & Quick Replies**: Contextual CTA buttons (*Request a Quote*, *Contact Our Team*) and clickable follow-up quick-reply chips under assistant replies.
- **Inline Lead Capture**: Consent-verified project enquiry form directly inside the widget.

### AI, Knowledge Base & Secure Crawler
- **OpenAI Responses API + File Search**: Retrieval-augmented answers grounded in admin-approved documents synced to OpenAI Vector Stores (plus a local approved-knowledge provider for offline/dev testing).
- **SSRF-Hardened Crawler**: Respects `robots.txt` and blocks private IPs, metadata endpoints, unsafe redirects, and DNS rebinding.
- **Strict Confidentiality Guardrails**: Pre-ingestion security screening, prompt rules, and post-generation `ResponseValidator` checks prevent disclosure of internal personnel, credentials, or private documents.

### Admin Dashboard, Leads & Analytics
- **Lead Qualification Scoring**: Automatically scores captured leads (`0–100`) into **Hot**, **Warm**, or **General** tiers with transparent scoring signals, tier filtering, internal notes, and formula-safe CSV export.
- **Conversion Funnel & Analytics**: Tracks *Widget Opened → Prompt Clicked → First Message → Lead Form Opened → Lead Submitted*, top converting pages, visitor feedback distribution, response latency, and estimated token usage.
- **Live Widget Preview & Brand Reset**: Real-time Alpine.js widget preview on `/admin/settings` with synchronized color pickers and a 1-click **Reset to Brand Colors** (`#16232A` / `#FF5B04`) control.

### Multi-Layer Security
- **Admin Hardening**: Math human-verification challenge, honeypot field, email OTP two-step verification, IP & email rate limiting, RBAC policies, and immutable audit logs.
- **Public API Guard**: Visitor token authentication (`X-Visitor-Token`), origin/domain allowlists, payload inspection, strict security headers, and route-level throttling.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 12, MySQL 8 / MariaDB |
| Admin UI | Laravel Blade, Tailwind CSS v4, Alpine.js |
| Chat Widget | TypeScript, Vite (bundled to `public/widget/widget.js`) |
| AI & RAG | OpenAI Responses API, File Search, Vector Stores |
| Testing & Lint | PHPUnit, Laravel Pint |

---

## Quick Start (Local Development)

### 1. Prerequisites
- PHP 8.3+ with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`
- Composer
- Node.js 20+ & npm
- MySQL 8+ or MariaDB

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```
Update `.env` with your database credentials (`DB_DATABASE=visiontech_chatbot`) and OpenAI settings (`AI_DRIVER=openai` or `local`, `OPENAI_API_KEY=...`).

### 4. Migrate & Build Assets
```bash
php artisan migrate
npm run build
npm run build:widget
```

### 5. Run the Server & Queue Worker
```bash
php artisan queue:work database
php artisan serve --host=127.0.0.1 --port=8000
```

- Widget demo: `http://127.0.0.1:8000/widget-demo`
- Admin panel: `http://127.0.0.1:8000/admin/login`

---

## Embedding on an External Website

Add this single async script tag before `</body>` on your website (replace `data-chatbot-id` with your public chatbot ID from `/admin/settings`):

```html
<script src="https://your-domain.com/widget/widget.js" data-chatbot-id="YOUR_PUBLIC_CHATBOT_ID" async></script>
```

---

## Running Tests & Code Style Checks

```bash
php vendor/bin/pint --test
php artisan test
```

---

## Project Structure

```text
app/
├── Contracts/Ai/          # AI provider interface & response DTOs
├── Http/Controllers/
│   ├── Admin/             # Admin auth, dashboard, settings, leads, analytics, security
│   └── Api/V1/            # Public widget config, events, streaming chat, lead endpoints
├── Models/                # Chatbot, Conversation, Message, Lead, KnowledgeSource, WidgetEvent
└── Services/              # ChatOrchestrator, OpenAiResponsesProvider, LeadScoringService, AnalyticsService
database/migrations/       # Schema migrations for chat, leads, funnel events, knowledge, audit logs
docs/screenshots/          # Screenshots referenced by this README
resources/views/admin/     # Blade + Tailwind + Alpine.js admin views
widget/src/                # TypeScript Shadow DOM widget (api.ts, styles.ts, types.ts, widget.ts)
tests/Feature/             # Feature & security regression test suite
```
