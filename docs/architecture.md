# System Architecture — The Vision Tech AI Assistant

## 1. High-Level Architecture

The platform is a **standalone Laravel application** decoupled from the existing custom PHP website (`https://thevisiontech.com/`). The existing site embeds a lightweight, Shadow DOM-isolated JavaScript widget (`widget.js`) that communicates exclusively with the standalone public API (`chatapi.thevisiontech.com`).

```
+-----------------------------------+
| Existing Custom PHP Website       |
| https://thevisiontech.com/        |
| (Remains independent & untouched) |
|                                   |
|  <script src="chatwidget.../      |
|   widget.js" data-chatbot-id=...> |
+----------------+------------------+
                 | HTTPS + CORS + Visitor Token
                 v
+-----------------------------------------------------------+
| Standalone Laravel Platform                               |
|                                                           |
|  [chatwidget] Static/Cached TS->JS Bundle (Shadow DOM)    |
|  [chatapi]    Public Conversation, Lead, Feedback API     |
|  [chatadmin]  Blade + Tailwind + Alpine.js Admin Portal   |
|                                                           |
|  Services:                                                |
|   - ConversationService & VisitorSessionService           |
|   - KnowledgeIngestionService (Draft -> Approved)         |
|   - SecureCrawlerService (SSRF-hardened)                  |
|   - AiProviderInterface -> OpenAiResponsesProvider        |
|   - LeadService & AnalyticsService                        |
|                                                           |
|  Background: Laravel Queue Worker (database) & Scheduler  |
+--------------+----------------------------+---------------+
               |                            |
               v                            v
+------------------------------+  +-------------------------+
| MySQL 8+                     |  | Private Local Storage   |
| (Conversations, Messages,    |  | storage/app/private/    |
|  Leads, Sources, Audit Logs) |  | (Uploaded & Crawled     |
+------------------------------+  |  Knowledge Archives)    |
                                  +------------+------------+
                                               | Approved Only
                                               v
                                  +-------------------------+
                                  | OpenAI Platform         |
                                  | - Vector Stores         |
                                  | - File Search           |
                                  | - Responses API         |
                                  +-------------------------+
```

---

## 2. Proposed Repository & Folder Structure

```text
chatbot-platform/                  # Dedicated Laravel repository root
├── app/
│   ├── Contracts/Ai/              # AiProviderInterface, DTOs
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             # Blade admin controllers
│   │   │   └── Api/V1/            # Public widget & chat endpoints
│   │   ├── Middleware/            # Role, CORS, VisitorSession, RateLimit
│   │   └── Requests/              # FormRequest validation
│   ├── Jobs/                      # CrawlUrlJob, ExtractDocumentJob, IndexVectorStoreJob
│   ├── Models/                    # Eloquent models (UTC timestamps)
│   ├── Policies/                  # Super Admin / Admin authorization policies
│   └── Services/
│       ├── Ai/                    # OpenAiResponsesProvider, PromptManager, ResponseValidator
│       ├── Chat/                  # ConversationService, VisitorSessionService
│       ├── Crawler/               # SecureCrawlerService, SsrfGuard, ContentExtractor
│       ├── Knowledge/             # IngestionService, SecurityScreener, TextExtractor
│       ├── Leads/                 # LeadService, LeadExportService
│       └── Analytics/             # MetricsService
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/                          # Architecture, phase reports, specs
├── resources/
│   ├── js/                        # Admin Alpine.js/Vite assets
│   └── views/admin/               # Blade + Tailwind admin templates
├── routes/
│   ├── web.php                    # Admin routes (chatadmin)
│   ├── api.php                    # Public API routes (chatapi)
│   └── console.php                # Scheduler definitions
├── storage/
│   └── app/private/knowledge/     # Non-public original & extracted files
├── tests/
│   ├── Feature/
│   ├── Security/                  # SSRF, cross-session, confidentiality tests
│   └── Unit/
└── widget/                        # Standalone TypeScript widget workspace
    ├── src/                       # Shadow DOM UI, API client, state
    ├── package.json
    ├── tsconfig.json
    └── dist/widget.js             # Compiled production bundle
```

---

## 3. Queue & Scheduler Strategy

- **Queue Driver:** `database` initially (no Redis operational overhead until traffic justifies it).
- **Queued Workloads:**
  - Document text extraction & security screening (`ExtractDocumentJob`)
  - Approved URL crawling & diff detection (`CrawlUrlJob`)
  - OpenAI Vector Store file upload & indexing polling (`IndexVectorStoreJob`)
  - Optional lead notification emails (`SendLeadNotificationJob`)
- **Scheduler (`routes/console.php`):**
  - Scheduled recrawl checks for approved website sources
  - Stale visitor session cleanup / retention enforcement
  - Failed-job monitoring

---

## 4. Storage Strategy

- **Private Local Disk (`storage/app/private/`):** Stores uploaded PDF/DOCX/TXT/MD files, extracted normalized text, and crawled page snapshots. Never symlinked to `public/`.
- **Portability:** Local copies of all approved sources are retained so Vector Stores can be rebuilt or migrated to another AI provider without re-uploading from users.
- **Database:** MySQL 8+ with `utf8mb4_unicode_ci`, UTC timestamps (`APP_TIMEZONE=UTC` for storage, display formatted in admin), and explicit foreign keys + indexes.

---

## 5. Backup Strategy

- **Automated Daily Backups:**
  - MySQL logical dump (`mysqldump --single-transaction --routines --triggers`) encrypted and stored off-instance (e.g., private S3 bucket or secure backup volume).
  - Private knowledge archive (`storage/app/private/knowledge/`) synced daily.
- **Retention:** 7 daily, 4 weekly backups; restoration tested in Phase 12 before go-live.

---

## 6. Security Boundaries

1. **Public Browser (`widget.js`):** Holds only `PUBLIC_CHATBOT_ID` and an opaque visitor session token. Never receives `OPENAI_API_KEY`, vector store IDs, internal file paths, or admin endpoints.
2. **Public API (`chatapi`):** Enforces CORS origin allowlist, rate limiting, request validation, and server-side binding of visitor tokens to conversations.
3. **Admin Portal (`chatadmin`):** Separate subdomain/vhost, session + CSRF protection, login throttling, role-based policies (`Super Administrator` vs `Administrator`), and immutable `admin_activity_logs`.
4. **Knowledge & AI Boundary:** Only `Approved` sources are uploaded to the chatbot's Vector Store. System prompts, response validation, and pre-ingestion screening enforce the absolute confidentiality policy.
