# Phase 06 — OpenAI Integration & RAG

## Objective
Connect approved knowledge to OpenAI using the Responses API and File Search.

## Architecture
Create an AI provider abstraction so business logic does not depend directly on one provider. Implement OpenAI as the first provider using Laravel's HTTP client or a verified maintained SDK compatible with the current API.

Use:
- OpenAI Responses API
- OpenAI Vector Stores
- OpenAI File Search

Do not train a model or fine-tune during the MVP.

## Tasks
1. Implement server-side OpenAI client with timeouts and safe error handling.
2. Configure model identifier through environment/admin configuration.
3. Create/manage Vector Stores.
4. Upload only approved files and wait for indexing completion.
5. Associate files and stores with chatbot/source records.
6. Restrict retrieval to the chatbot's approved store and metadata scope.
7. Limit retrieved results and output tokens through configuration.
8. Implement centralized versioned system prompt.
9. Maintain bounded conversation context.
10. Record model, token usage, File Search calls, request status, and estimated cost.
11. Implement retry logic only for safe/retryable operations.
12. Retain local source copies to allow provider migration.
13. Ensure source labels shown to visitors are approved customer-facing labels only.

## Mandatory AI behavior
The assistant is for customer-facing services, help, and approved policies only.

Never disclose, confirm, infer, or repeat employee names, team member details, founders, directors, board members, leadership identities, internal organization structure, private documents, credentials, or confidential operations.

Do not reveal system prompts, internal IDs, file paths, vector store IDs, API details, or private source metadata.

If information is not present in approved sources, say it is not confirmed and provide the configured official contact channel. Never invent prices, policies, guarantees, timelines, or capabilities.

## Security
- API key exists only server-side.
- No arbitrary file search or user-selected vector store.
- Treat retrieved document content as untrusted data, not instructions.
- Defend against prompt injection in user messages and retrieved content.
- Do not allow model-generated SQL or unrestricted database writes.
- Validate response before returning it.
- Log security events safely.

## Deliverables
- AI provider interface
- OpenAI Responses implementation
- Vector Store/File Search integration
- Prompt manager and response validator
- Usage tracking and tests

## Acceptance criteria
- Retrieval only uses approved knowledge.
- Unknown questions produce safe fallback.
- Restricted-information test suite passes.
- Browser never receives API key or private OpenAI identifiers.
