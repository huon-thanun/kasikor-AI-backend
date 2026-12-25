# Kasikor-AI Scan, History & Disease Knowledge API

Base URL: `http://127.0.0.1:8000`
Headers: `Accept: application/json`
Auth: `Authorization: Bearer <token>` on all `/api/scans*` endpoints. `/api/diseases*` endpoints are public and return only `is_published = true` records.

---

## Scope & Limitations

- **Supported crops (4):** Tomato (`Tomato`), Corn/Maize (`Corn_(maize)`), Potato (`Potato`), Bell Pepper (`Pepper,_bell`).
- **Input requirement:** **Leaf photos only** (clear, close-up, well-lit leaf). Out-of-scope photos (soil, fruit, non-supported crops) are flagged as `low_confidence`.
- **Unverified content protection:** `DiseaseResource` hides `name_km`, `description_km`, `symptoms_km`, and `care_guide_km` (returns `null`) until an agronomist verifies and publishes the record (`is_published = true`) via the Admin Dashboard.

---

## Environment Variables (`config/ai.php`)

```env
AI_PREDICTOR=fake
AI_PREDICTOR_URL=http://127.0.0.1:8001/predict
AI_PREDICTOR_API_KEY=
AI_PREDICTOR_TIMEOUT=15
AI_CONFIDENCE_THRESHOLD=0.60
AI_CROP_MIX_MAX_CONFIDENCE=0.85
AI_MAX_UPLOAD_KB=5120
```

### Running the External Python AI Service Locally

```bash
uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Then set `AI_PREDICTOR=http`, `AI_PREDICTOR_URL=http://127.0.0.1:8001/predict`, and your `AI_PREDICTOR_API_KEY` in `.env`, and run `php84 artisan config:clear`.

---

## Status Values & `low_confidence` Rules (`ScanDecision`)

- `status = "low_confidence"` when:
  1. `top_confidence < AI_CONFIDENCE_THRESHOLD` (`0.60`), **OR**
  2. Top-3 predictions contain **more than one distinct crop** (prefix before `___`) **AND** `top_confidence < AI_CROP_MIX_MAX_CONFIDENCE` (`0.85`).
- When `low_confidence`: `diagnosis` is `null` and `message_km` is `"មិនអាចកំណត់ជំងឺបានច្បាស់ សូមថតស្លឹកម្តងទៀតឲ្យជិត និងមានពន្លឺល្អ ឬសួរមន្ត្រីកសិកម្ម។"`.
- Otherwise `status = "ok"` and `diagnosis` contains the top prediction + `DiseaseResource`.

---

## 1. Upload & Scan Leaf (`POST /api/scans`)

- **Auth:** `auth:sanctum` · **Throttle:** `20/min` per user
- **Body (`multipart/form-data`):** `image` (required, `jpg/jpeg/png/webp`, max `AI_MAX_UPLOAD_KB` KB). Stored on the **private** disk (`storage/app/private/scans/{user_id}/{uuid}.{ext}`).

**Success (`201 Created`):**

```json
{
  "success": true,
  "message": "Scan completed.",
  "data": {
    "id": 1,
    "status": "ok",
    "message_km": null,
    "image_url": "http://127.0.0.1:8000/api/scans/1/image",
    "diagnosis": {
      "label_key": "Tomato___Bacterial_spot",
      "confidence": 0.91,
      "disease": {
        "id": 10,
        "label_key": "Tomato___Bacterial_spot",
        "crop_key": "Tomato",
        "crop_name_en": "Tomato",
        "name_en": "Bacterial spot",
        "name_km": null,
        "is_healthy": false,
        "is_published": false,
        "description_km": null,
        "symptoms_km": null,
        "care_guide_km": null
      }
    },
    "predictions": [
      {
        "label_key": "Tomato___Bacterial_spot",
        "confidence": 0.91,
        "disease": { "...": "DiseaseResource|null" }
      }
    ],
    "model_version": "mnv2-pv-20261223-v1",
    "latency_ms": 30,
    "feedback": null,
    "created_at": "2026-12-23T08:00:00+00:00"
  }
}
```

**AI Service Unavailable (`503 Service Unavailable`):**

```json
{
  "success": false,
  "message": "ប្រព័ន្ធវិភាគមិនទាន់ដំណើរការ សូមព្យាយាមម្តងទៀត"
}
```

---

## 2. Scan History (`GET /api/scans?page=1`)

Returns the authenticated user's scans, paginated (`15/page`), newest first.

## 3. Single Scan (`GET /api/scans/{id}`) & Private Image (`GET /api/scans/{id}/image`)

Owner only (`403` for other users, `404` if missing). `GET /api/scans/{id}/image` streams the private image file directly.

## 4. Scan Feedback (`POST /api/scans/{id}/feedback`)

**Request JSON:**

```json
{
  "correct": false,
  "correct_label_key": "Tomato___Early_blight",
  "note": "Leaves show concentric rings"
}
```

## 5. Delete One (`DELETE /api/scans/{id}`) & Clear All (`DELETE /api/scans`)

Owner only; deletes both database row(s) and stored private image file(s).

## 6. Public Knowledge Base (`GET /api/diseases` & `GET /api/diseases/{label_key}`)

Public endpoints (no auth required) returning only published (`is_published = true`) diseases. Supports optional `?crop_key=Tomato` filter on `GET /api/diseases`.
