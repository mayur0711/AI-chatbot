# Phase 07 — Conversation Engine & Public API

## Objective
Implement secure visitor sessions, conversations, messages, and public endpoints.

## Public endpoints
- POST `/api/v1/chat/start`
- POST `/api/v1/chat/message`
- GET `/api/v1/chat/history`
- POST `/api/v1/chat/feedback`
- POST `/api/v1/chat/lead`
- POST `/api/v1/chat/end`
- GET `/api/v1/widget/config`

## Tasks
1. Create cryptographically secure visitor session tokens.
2. Bind sessions to conversations server-side.
3. Validate chatbot and allowed website configuration.
4. Implement message submission and AI orchestration.
5. Persist visitor and assistant messages with statuses.
6. Maintain bounded conversation context.
7. Implement safe history access limited to the owning visitor session.
8. Add feedback endpoint.
9. Add session expiration and renewal behavior.
10. Add rate limiting, message size limits, spam/abuse controls, and duplicate-submission protection.
11. Return consistent, user-safe errors.
12. Add API tests for cross-session access attempts.

## Security rules
Origin/Referer headers are not authentication. Browser-supplied visitor IDs and chatbot IDs must be validated. Do not expose admin APIs or OpenAI credentials publicly.

## Deliverables
- Working public API
- Conversation/session services
- API documentation
- Feature/security tests

## Acceptance criteria
- Visitors can create and continue their own conversations.
- One visitor cannot read another visitor's history.
- Context is maintained within configured limits.
- Rate limits and duplicate protection work.
