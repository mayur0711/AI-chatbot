# Database Relationship Documentation & ERD

All timestamps are stored in **UTC**. Foreign keys enforce referential integrity, and operational lookup columns (`status`, `created_at`, `last_message_at`, `checksum`, `allowed_host`) are indexed.

```mermaid
erDiagram
    admins ||--o{ admin_activity_logs : "performs"
    admins ||--o{ admin_notes : "writes"
    admins ||--o{ knowledge_sources : "reviews"
    admins ||--o{ knowledge_prompt_versions : "authors"

    chatbots ||--|| chatbot_settings : "has"
    chatbots ||--o{ websites : "owns"
    chatbots ||--o{ visitors : "tracks"
    chatbots ||--o{ conversations : "handles"
    chatbots ||--o{ knowledge_sources : "uses"
    chatbots ||--o{ knowledge_store_assignments : "binds"
    chatbots ||--o{ leads : "captures"
    chatbots ||--o{ api_usage : "records"
    chatbots ||--o{ knowledge_prompt_versions : "versions"

    websites ||--o{ conversations : "originates"
    websites ||--o{ knowledge_sources : "crawls"

    visitors ||--o{ conversations : "starts"

    conversations ||--o{ messages : "contains"
    conversations ||--o{ leads : "converts"
    conversations ||--o{ chat_feedback : "receives"
    conversations ||--o{ api_usage : "incurs"

    messages ||--o| chat_feedback : "rated_by"

    knowledge_sources ||--o{ knowledge_files : "stores"
    knowledge_sources ||--o{ knowledge_store_assignments : "syncs"
```

## Table Summary (16 Core Tables)

1. `admins` — Admin users (`super_admin` / `admin`), active status, login tracking.
2. `admin_activity_logs` — Immutable audit trail of authentication and privileged actions.
3. `chatbots` — Logical chatbot entities (`public_id`, `is_default`, soft deletes).
4. `chatbot_settings` — Welcome copy, widget colors/position, allowed domains, model limits.
5. `websites` — Approved domains, crawl include/exclude patterns, schedule frequency.
6. `visitors` — Minimal pseudonymous visitor records (`visitor_token_hash`, TTL `expires_at`).
7. `conversations` — Visitor conversation threads (`public_id`, `status`, `last_message_at`).
8. `messages` — Visitor/assistant messages, response latency, approved `source_labels`.
9. `knowledge_sources` — Document/webpage metadata, screening flags, approval status.
10. `knowledge_files` — Private disk paths, checksums, and server-side `openai_file_id`.
11. `knowledge_store_assignments` — Server-side Vector Store and file sync mappings.
12. `leads` — Consent-verified project enquiries with `consent_text`, `consent_version`, `consented_at`.
13. `chat_feedback` — Per-message `positive`/`negative` feedback (unique per `message_id`).
14. `api_usage` — Token counts, File Search calls, and `estimated_cost_usd` (distinct from billing).
15. `admin_notes` — Polymorphic internal notes (`conversations` / `leads`), isolated from visitors.
16. `knowledge_prompt_versions` — Versioned system prompts per chatbot.
