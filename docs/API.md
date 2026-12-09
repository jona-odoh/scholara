# Scholara Mobile API v1

Base URL: `http://127.0.0.1:8000/api/v1`

Authentication: **Laravel Sanctum** Bearer token (`Authorization: Bearer <token>`).
Rate limits:
- `POST /api/v1/login` & `POST /api/v1/forgot-password`: **5 requests / minute**
- All authenticated endpoints: **60 requests / minute**

---

## Authentication

### 1. Login
`POST /api/v1/login`

```bash
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"parent@scholara.test","password":"password","device_name":"iphone"}'
```

Response (`200 OK`):
```json
{
  "token": "1|...",
  "role": "parent",
  "abilities": ["parent"],
  "user": { "id": 5, "name": "Parent Name", "email": "parent@scholara.test", "school_id": 1, "role": "parent" },
  "children": [ { "id": 1, "admission_no": "SCH-2026-00001", "full_name": "Student Name" } ]
}
```

### 2. Logout
`POST /api/v1/logout` (Auth)
```bash
curl -X POST http://127.0.0.1:8000/api/v1/logout \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Accept: application/json"
```

### 3. Forgot Password
`POST /api/v1/forgot-password`
```bash
curl -X POST http://127.0.0.1:8000/api/v1/forgot-password \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"parent@scholara.test"}'
```

---

## Children & Student Endpoints (Auth: `parent` / `student`)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/children` | List accessible children (or own profile for student) |
| `GET` | `/api/v1/children/{id}/attendance` | Attendance history & term percentage |
| `GET` | `/api/v1/children/{id}/fees` | Student invoices (kobo + formatted NGN) |
| `GET` | `/api/v1/children/{id}/results` | Published term results (`?term_id=`) |
| `GET` | `/api/v1/children/{id}/timetable` | Weekly class timetable grouped Mon–Fri |
| `GET` | `/api/v1/children/{id}/assignments` | Published assignments & submission status |

```bash
curl http://127.0.0.1:8000/api/v1/children \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Accept: application/json"
```

---

## Fees & Payments (Auth)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/fees/{invoice}` | Invoice details & line items |
| `POST` | `/api/v1/fees/{invoice}/pay` | Initialize Paystack payment (**Parent only**, returns `403` for students) |
| `GET` | `/api/v1/fees/{invoice}/receipt` | Latest verified receipt metadata & download link |

```bash
curl -X POST http://127.0.0.1:8000/api/v1/fees/1/pay \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Accept: application/json"
```

---

## Notifications, Messages, Timetable & Announcements (Auth)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/notifications` | Latest 30 notifications + unread count |
| `GET` | `/api/v1/notifications/unread-count` | Unread notification count |
| `POST` | `/api/v1/notifications/{id}/read` | Mark notification as read |
| `GET` | `/api/v1/messages` | Inbox & sent messages |
| `POST` | `/api/v1/messages` | Send message (`receiver_id`, `subject`, `body`) |
| `GET` | `/api/v1/timetable` | Weekly timetable for active child / student |
| `GET` | `/api/v1/announcements` | School & class announcements |

---

## AI Assistant (Auth — Scoped to Parent's Children)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/ai/insights` | AI insights for linked child(ren) only |
| `POST` | `/api/v1/ai/ask` | Ask Scholara AI (`{"question": "What is my fee balance?"}`) |
