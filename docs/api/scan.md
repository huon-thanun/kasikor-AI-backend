# Kasikor-AI Scan & History API

Base URL: `http://127.0.0.1:8000`
Authentication: Required on all endpoints (`Authorization: Bearer <token>`)
Headers: `Accept: application/json`

---

## Environment Variables (`config/ai.php`)

```env
AI_PREDICTOR=fake
AI_PREDICTOR_URL=
AI_CONFIDENCE_THRESHOLD=0.60
```

- Set `AI_PREDICTOR=fake` for local demo/testing without a Python model server.
- Set `AI_PREDICTOR=http` and `AI_PREDICTOR_URL=http://127.0.0.1:8001/predict` to connect to the Python inference service (`POST` multipart `image`, timeout `10s`, expected JSON `{ "top3": [{ "label_key": "...", "confidence": 0.91 }], "model_version": "..." }`).

---

## 1. Upload & Diagnose Leaf (`POST /api/scans`)

- **Rate Limit:** `20` requests/minute per user (`429` when exceeded)
- **Body (`multipart/form-data`):**
    - `image`: required image (`jpg`, `jpeg`, `png`, `webp`, max `5MB`)
    - `crop`: optional string (e.g. `Rice`, `Mango`)

**Success (`201 Created`):**

```json
{
    "success": true,
    "message": "Diagnosis completed.",
    "data": {
        "id": 1,
        "image_url": "http://127.0.0.1:8000/storage/scans/abc123.jpg",
        "crop": "Rice",
        "status": "completed",
        "best_label": "rice_blast",
        "confidence": 0.91,
        "model_version": "fake-v1.0.0",
        "top3": [
            {
                "label_key": "rice_blast",
                "confidence": 0.91,
                "disease": {
                    "name_km": "ជំងឺប្លាសលើស្រូវ",
                    "latin_name": "Magnaporthe oryzae",
                    "symptoms": "ស្នាមអុជរាងពេជ្រមានពណ៌ប្រផេះនៅកណ្តាល និងគែមពណ៌ត្នោតលើស្លឹកស្រូវ។",
                    "prevention": "ជ្រើសរើសពូជធន់ និងប្រើជីមានតុល្យភាព (កុំដាក់អាសូតច្រើនពេក)។",
                    "treatment": "ពិគ្រោះមន្ត្រីកសិកម្ម មុននឹងប្រើប្រាស់ថ្នាំការពារផ្សិតណាមួយ។",
                    "care_guide": [
                        {
                            "step_number": 1,
                            "title": "ពិនិត្យស្រែជាប្រចាំ",
                            "instruction": "ពិនិត្យស្លឹកស្រូវរកស្នាមអុជរាងពេជ្រ ជាពិសេសនៅដំណាក់កាលលូតលាស់។"
                        }
                    ]
                }
            }
        ],
        "disclaimer": "លទ្ធផលនេះគឺជាការវិភាគបឋមដោយ AI សម្រាប់ជាជំនួយប៉ុណ្ណោះ។ សូមពិគ្រោះមន្ត្រីកសិកម្ម មុននឹងប្រើប្រាស់ថ្នាំកសិកម្មណាមួយ។",
        "feedback": null,
        "created_at": "2026-12-21T08:30:00+00:00"
    }
}
```

- **Low Confidence (`201 Created`):** When `confidence < AI_CONFIDENCE_THRESHOLD`, `status` is `"low_confidence"` and `message` asks the farmer in Khmer to retake a clearer photo or consult an agricultural officer.
- **Inference Failure (`503 Service Unavailable`):** `{ "success": false, "message": "AI inference service timed out or is unreachable." }`

---

## 2. List My Scan History (`GET /api/scans?page=1`)

Returns paginated scans owned by the authenticated user (`15` per page, newest first).

```json
{
    "success": true,
    "message": "OK",
    "data": {
        "items": ["...ScanResource..."],
        "meta": {
            "current_page": 1,
            "last_page": 1,
            "per_page": 15,
            "total": 1
        }
    }
}
```

---

## 3. View Single Scan (`GET /api/scans/{id}`)

Returns `200 OK` with `ScanResource`, or `403 Forbidden` if owned by another user.

---

## 4. Submit Scan Feedback (`POST /api/scans/{id}/feedback`)

**Request JSON:**

```json
{
    "is_correct": true,
    "note": "Matches field observation"
}
```

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Feedback saved.",
    "data": {
        "is_correct": true,
        "note": "Matches field observation"
    }
}
```

---

## 5. Delete One Scan (`DELETE /api/scans/{id}`) & Clear All (`DELETE /api/scans`)

Deletes the database record(s) and removes stored image files from `public` disk.

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Scan deleted.",
    "data": null
}
```
