# Phase 03 — Database & Core Backend

## Objective
Implement the initial relational data model and backend foundations.

## Required tables
- admins
- chatbots
- chatbot_settings
- websites
- visitors
- conversations
- messages
- knowledge_sources
- knowledge_files
- knowledge_store_assignments
- leads
- chat_feedback
- api_usage
- admin_activity_logs
- admin_notes
- knowledge_prompt_versions

Adjust schema based on Phase 00 architecture. Use foreign keys, indexes, unique constraints, validation, UTC timestamps, and soft deletes only where appropriate.

## Important design rules
- Support one initial chatbot and The Vision Tech website, while avoiding schema assumptions that prevent multiple chatbots/websites later.
- Keep visitor identity minimal; do not collect unnecessary personal data.
- Keep admin notes separate from visitor-visible messages.
- Store OpenAI identifiers only as server-side metadata.
- Store cost estimates separately from actual provider invoices.
- Do not store API keys in ordinary database columns unless encrypted and justified; environment/secrets storage is preferred.

## Tasks
1. Create migrations, models, relationships, factories, and seeders.
2. Add request validation and authorization.
3. Add service classes for core business operations.
4. Add audit logging.
5. Add API route groups and consistent error response conventions.
6. Add database indexes for conversation lookup, timestamps, statuses, and source filtering.
7. Write unit and feature tests.

## Deliverables
- Migrations and models
- Database relationship documentation/ERD
- API foundation
- Tests and phase report

## Acceptance criteria
- Fresh database can migrate successfully.
- Relationships and constraints are tested.
- Authorization is enforced server-side.
- No secrets are stored in seeders or fixtures.
