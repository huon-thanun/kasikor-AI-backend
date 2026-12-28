# Kasikor-AI Farming Assistant Chat API (Gemini)

Base URL: `http://127.0.0.1:8000`
Auth: `Authorization: Bearer <token>` (`auth:sanctum`) required on all endpoints.
Headers: `Accept: application/json`

---

## Privacy & Safety Notice

- **Free-tier Gemini Data Policy:** Google's free-tier Gemini API may use submitted prompts and responses to improve its models. Therefore, the backend **never sends PII** (user name, phone number, email, or uploaded leaf images) to Gemini.
- Only the chat message history (last `CHAT_HISTORY_LIMIT` messages) and optional anonymized scan metadata (`status`, `top_label_key`, `confidence`, `disease_name`) are sent.
- System prompt rules live in [`resources/prompts/agri_assistant_km.md`](../../resources/prompts/agri_assistant_km.md): Khmer-first, agriculture-only, no invented pesticide brands or dosages, always advises consulting a local agriculture officer.

---

## Environment Variables (`config/chat.php`)

```env
CHAT_PROVIDER=fake
GEMINI_API_KEY=
GEMINI_MODEL=
GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta
GEMINI_TIMEOUT=30
CHAT_HISTORY_LIMIT=10
CHAT_MAX_MESSAGE_CHARS=1000
CHAT_RATE_PER_MINUTE=10
CHAT_DAILY_LIMIT_PER_USER=50
CHAT_MAX_OUTPUT_TOKENS=800
```

- Default `CHAT_PROVIDER=fake` works locally and in CI with zero external calls.
- To enable Gemini: set `CHAT_PROVIDER=gemini`, `GEMINI_API_KEY=<your-key>`, and `GEMINI_MODEL=<model-id>` (e.g. `gemini-2.5-flash`), then run `php84 artisan config:clear`.
- The API key is sent strictly via the `x-goog-api-key` HTTP header (never in URLs or logs).

---

## Limits

- **Max message length:** `CHAT_MAX_MESSAGE_CHARS` (default `1000` characters)
- **Context window:** Last `CHAT_HISTORY_LIMIT` messages (default `10`)
- **Per-minute throttle:** `CHAT_RATE_PER_MINUTE` requests/minute per user (default `10`)
- **Daily cap:** `CHAT_DAILY_LIMIT_PER_USER` user messages/day (default `50`)

---

## 1. Create Conversation (`POST /api/chat/conversations`)

**Request JSON:**
```json
{
  "scan_id": 1
}
```
*(`scan_id` is optional; if provided, the scan must belong to the authenticated user.)*

**Success (`201 Created`):**
```json
{
  "success": true,
  "message": "Conversation created.",
  "data": {
    "id": 1,
    "title": null,
    "scan_id": 1,
    "created_at": "2026-12-25T03:30:00+00:00",
    "updated_at": "2026-12-25T03:30:00+00:00"
  }
}
```

---

## 2. List Conversations (`GET /api/chat/conversations?page=1`)

Returns the authenticated user's conversations, paginated (`15/page`), newest `updated_at` first.

---

## 3. View Conversation & Messages (`GET /api/chat/conversations/{id}`)

Owner only (`403` for other users, `404` if missing). Returns conversation details with ordered `messages`.

---

## 4. Send Message (`POST /api/chat/conversations/{id}/messages`)

- Sets conversation `title` automatically from the first user message (trimmed to 60 characters).
- If Gemini returns `429` or `5xx`/timeout, the user message remains saved, **no** fake assistant reply is stored, and the API returns `429` or `503` in Khmer.

**Request JSON:**
```json
{
  "message": "តើខ្ញុំគួរថែទាំស្លឹកប៉េងប៉ោះដូចម្តេច?"
}
```

**Success (`201 Created`):**
```json
{
  "success": true,
  "message": "Reply generated.",
  "data": {
    "conversation_id": 1,
    "title": "តើខ្ញុំគួរថែទាំស្លឹកប៉េងប៉ោះដូចម្តេច?",
    "user_message": {
      "id": 1,
      "conversation_id": 1,
      "role": "user",
      "content": "តើខ្ញុំគួរថែទាំស្លឹកប៉េងប៉ោះដូចម្តេច?",
      "model": null,
      "created_at": "2026-12-25T03:31:00+00:00"
    },
    "assistant_message": {
      "id": 2,
      "conversation_id": 1,
      "role": "assistant",
      "content": "...",
      "model": "gemini-2.5-flash",
      "created_at": "2026-12-25T03:31:01+00:00"
    }
  }
}
```

**Rate Limited (`429 Too Many Requests`):**
```json
{
  "success": false,
  "message": "AI រវល់ពេក សូមព្យាយាមម្តងទៀតបន្តិចទៀត"
}
```

**Service Unavailable (`503 Service Unavailable`):**
```json
{
  "success": false,
  "message": "ប្រព័ន្ធជជែក AI មិនទាន់ដំណើរការ សូមព្យាយាមម្តងទៀត"
}
```

---

## 5. Delete One (`DELETE /api/chat/conversations/{id}`) & Clear All (`DELETE /api/chat/conversations`)

Owner only; deleting conversation(s) cascades and removes all associated `chat_messages`.
