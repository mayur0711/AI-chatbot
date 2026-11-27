# Public Widget & Conversation API (`v1`)

All endpoints return JSON in the standard envelope:
- Success: `{ "ok": true, "data": { ... } }`
- Error: `{ "ok": false, "error": { "code": "...", "message": "..." } }`

Protected chat endpoints require a valid session token via `X-Visitor-Token: vt_...` (or `Authorization: Bearer vt_...`). Rate-limited via `throttle:chat-public`.

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/health` | Public | Health check |
| `GET` | `/api/v1/widget/config?chatbot_id=...` | Public | Public widget theme, welcome message, suggested prompts |
| `POST` | `/api/v1/chat/start` | Public | Issues/renews visitor token & starts a conversation |
| `POST` | `/api/v1/chat/message` | `visitor.auth` | Submits visitor message (max 2000 chars, optional `client_message_id` dedup) |
| `GET` | `/api/v1/chat/history?conversation_id=...` | `visitor.auth` | Returns messages for the owning visitor's conversation |
| `POST` | `/api/v1/chat/feedback` | `visitor.auth` | Submits `positive` or `negative` rating on an assistant message |
| `POST` | `/api/v1/chat/lead` | `visitor.auth` | Submits a consent-verified project enquiry |
| `POST` | `/api/v1/chat/end` | `visitor.auth` | Marks the owning conversation `resolved` |
