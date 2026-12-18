# Kasikor-AI Auth & Profile API

Base URL: `http://localhost:8000`
Headers for all requests: `Accept: application/json`

## `UserResource` Shape

```json
{
    "id": 1,
    "name": "Sokha Farmer",
    "phone_number": "+85512345678",
    "email": null,
    "avatar_url": "http://localhost:8000/storage/avatars/example.jpg",
    "role": "farmer",
    "has_password": true,
    "farmer_profile": {
        "province": "Battambang",
        "district": "Sangkae",
        "farm_size": 2.5,
        "farm_size_unit": "hectare"
    }
}
```

---

## 1. Register (`POST /api/register`)

- **Auth required:** No (`throttle:10,1`)
- **Phone formats accepted:** `012345678`, `12345678`, `+85512345678` (normalized to `+855...`)
- **Password rules:** min 8 chars, >= 1 uppercase, >= 1 number, >= 1 special character

**Request JSON:**

```json
{
    "name": "Sokha Farmer",
    "phone_number": "012345678",
    "password": "Kasikor@123",
    "password_confirmation": "Kasikor@123"
}
```

**Success (`201 Created`):**

```json
{
    "success": true,
    "message": "Registration successful.",
    "data": {
        "user": {
            "id": 1,
            "name": "Sokha Farmer",
            "phone_number": "+85512345678",
            "email": null,
            "avatar_url": null,
            "role": "farmer",
            "has_password": true,
            "farmer_profile": {
                "province": null,
                "district": null,
                "farm_size": null,
                "farm_size_unit": null
            }
        },
        "token": "1|plainTextSanctumToken",
        "token_type": "Bearer"
    }
}
```

**Error (`422 Unprocessable Entity`):**

```json
{
    "success": false,
    "message": "Validation failed.",
    "errors": {
        "phone_number": ["An account with this phone number already exists."]
    }
}
```

**cURL:**

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Sokha Farmer","phone_number":"012345678","password":"Kasikor@123","password_confirmation":"Kasikor@123"}'
```

---

## 2. Login (`POST /api/login`)

- **Auth required:** No (`throttle:5,1`)

**Request JSON:**

```json
{
    "phone_number": "012345678",
    "password": "Kasikor@123"
}
```

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Login successful.",
    "data": {
        "user": { "...": "UserResource" },
        "token": "2|plainTextSanctumToken",
        "token_type": "Bearer"
    }
}
```

**Error (`401 Unauthorized`):**

```json
{
    "success": false,
    "message": "Invalid phone number or password."
}
```

**cURL:**

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"phone_number":"012345678","password":"Kasikor@123"}'
```

---

## 3. Firebase Auth — Phone OTP & Google Sign-In (`POST /api/auth/firebase`)

- **Auth required:** No (`throttle:10,1`)
- **Note:** In local dev with `FIREBASE_FAKE=true`, you may test with `fake-phone:+85512345678` or `fake-google:farmer@example.com`.

**Request JSON:**

```json
{
    "id_token": "<firebase_id_token>",
    "provider": "phone",
    "name": "Sokha Farmer"
}
```

_(`provider` must be `"phone"` or `"google"`, and `name` is optional when creating a new user.)_

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Authenticated successfully.",
    "data": {
        "user": { "...": "UserResource" },
        "token": "3|plainTextSanctumToken",
        "token_type": "Bearer"
    }
}
```

**Errors (`401` / `422`):**

```json
{
    "success": false,
    "message": "Invalid or expired Firebase token."
}
```

**cURL:**

```bash
curl -X POST http://localhost:8000/api/auth/firebase \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"id_token":"<firebase_id_token>","provider":"google"}'
```

---

## 4. Reset Password via Phone OTP (`POST /api/auth/reset-password`)

- **Auth required:** No (`throttle:5,1`)
- **Rule:** Firebase phone `id_token` must have `auth_time` within the last 5 minutes; revokes all existing Sanctum tokens.

**Request JSON:**

```json
{
    "id_token": "<firebase_phone_id_token>",
    "password": "NewPassword@123",
    "password_confirmation": "NewPassword@123"
}
```

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Password reset successful.",
    "data": null
}
```

**Errors (`401` / `404`):**

```json
{
    "success": false,
    "message": "No account for this phone number."
}
```

**cURL:**

```bash
curl -X POST http://localhost:8000/api/auth/reset-password \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"id_token":"<firebase_phone_id_token>","password":"NewPassword@123","password_confirmation":"NewPassword@123"}'
```

---

## 5. Logout (`POST /api/logout`)

- **Auth required:** Yes (`Bearer <token>`)

**Request JSON:** _(empty body)_

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Logout successful.",
    "data": null
}
```

**Error (`401 Unauthorized`):**

```json
{
    "success": false,
    "message": "Unauthenticated."
}
```

**cURL:**

```bash
curl -X POST http://localhost:8000/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

---

## 6. Get Profile (`GET /api/profile` or alias `GET /api/user`)

- **Auth required:** Yes (`Bearer <token>`)

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "OK",
    "data": { "...": "UserResource" }
}
```

**Error (`401 Unauthorized`):**

```json
{
    "success": false,
    "message": "Unauthenticated."
}
```

**cURL:**

```bash
curl http://localhost:8000/api/profile \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

---

## 7. Update Profile & Avatar (`PUT /api/profile`)

- **Auth required:** Yes (`Bearer <token>`)
- **Fields (all optional):** `name`, `province`, `district`, `farm_size` (number >= 0), `farm_size_unit` (`hectare` | `acre`), `avatar` (jpg/png file, max 2MB). For `multipart/form-data` from Flutter, you can send `POST /api/profile` with `_method=PUT`.

**Request JSON (without file):**

```json
{
    "name": "Sokha Farmer",
    "province": "Battambang",
    "district": "Sangkae",
    "farm_size": 2.5,
    "farm_size_unit": "hectare"
}
```

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Profile updated successfully.",
    "data": { "...": "UserResource" }
}
```

**Error (`422 Unprocessable Entity`):**

```json
{
    "success": false,
    "message": "Validation failed.",
    "errors": {
        "farm_size_unit": ["The selected farm size unit is invalid."]
    }
}
```

**cURL (multipart with avatar):**

```bash
curl -X POST http://localhost:8000/api/profile \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -F "_method=PUT" \
  -F "name=Sokha Farmer" \
  -F "province=Battambang" \
  -F "farm_size=2.5" \
  -F "farm_size_unit=hectare" \
  -F "avatar=@avatar.jpg"
```

---

## 8. Change Password (`PUT /api/profile/password`)

- **Auth required:** Yes (`Bearer <token>`)
- **Note:** `current_password` is required if `has_password` is `true`; omit `current_password` for Google-only users setting a password for the first time. Revokes all OTHER device tokens and keeps the current token active.

**Request JSON:**

```json
{
    "current_password": "Kasikor@123",
    "password": "NewPassword@456",
    "password_confirmation": "NewPassword@456"
}
```

**Success (`200 OK`):**

```json
{
    "success": true,
    "message": "Password updated successfully.",
    "data": null
}
```

**Error (`422 Unprocessable Entity`):**

```json
{
    "success": false,
    "message": "Validation failed.",
    "errors": {
        "current_password": ["The current password is incorrect."]
    }
}
```

**cURL:**

```bash
curl -X PUT http://localhost:8000/api/profile/password \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"current_password":"Kasikor@123","password":"NewPassword@456","password_confirmation":"NewPassword@456"}'
```
