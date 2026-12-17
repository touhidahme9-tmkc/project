# API Documentation (`/api/v1/`)

## 1. Standard JSON Envelope

### Success Response
```json
{
  "success": true,
  "message": "Operation completed",
  "data": {},
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 100,
    "last_page": 5
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "error_code": "VALIDATION_ERROR",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

## 2. Endpoint Groups (`/api/v1`)

- **Authentication (`/auth`)**: `POST /login`, `POST /register`, `POST /logout`, `GET /me`, `POST /forgot-password`, `POST /reset-password`, `POST /change-password`, `POST /2fa/enable`, `POST /2fa/verify`, `GET /sessions`, `DELETE /sessions/{id}`
- **Institutions (`/institutions`)**: `GET /`, `POST /`, `GET /{id}`, `PUT /{id}`, `PATCH /{id}/status`, `GET /{id}/settings`, `PUT /{id}/settings`
- **Roles & Permissions (`/roles`, `/permissions`)**: `GET /roles`, `POST /roles`, `PUT /roles/{id}/permissions`, `GET /permissions`
- **Academics (`/academics`)**: CRUD for `sessions`, `courses`, `classes`, `batches`, `sections`, `subjects`, `chapters`, `topics`, `student-groups`, `enrollments`, `examiner-assignments`
- **Users / Students / Examiners (`/students`, `/examiners`)**: CRUD, `POST /students/import`, `GET /students/export`, `PATCH /users/{id}/status`
- **Question Bank (`/questions`)**: CRUD, `POST /{id}/duplicate`, `PATCH /{id}/approve`, `GET /{id}/versions`, `POST /import`, `GET /export`, `POST /check-duplicate`
- **Examinations (`/exams`)**: CRUD, `PUT /{id}/sections`, `PUT /{id}/questions`, `POST /{id}/auto-generate`, `PUT /{id}/settings`, `PUT /{id}/assignments`, `POST /{id}/publish`, `GET /{id}/preview`
- **Exam Attempts & Engine (`/student/exams`, `/attempts`)**: `GET /student/exams`, `GET /student/exams/{id}/instructions`, `POST /student/exams/{id}/start`, `GET /attempts/{id}/state`, `PUT /attempts/{id}/answers`, `POST /attempts/{id}/heartbeat`, `POST /attempts/{id}/events`, `POST /attempts/{id}/submit`
- **Live Monitoring (`/monitoring`)**: `GET /exams/{id}/live`, `POST /attempts/{id}/interventions`
- **Evaluation (`/evaluations`)**: `GET /pending`, `GET /attempts/{id}`, `POST /attempts/{id}/grade`, `POST /attempts/{id}/complete`
- **Results & Certificates (`/results`, `/certificates`)**: `POST /exams/{id}/calculate`, `POST /exams/{id}/publish`, `GET /student/results`, `GET /student/results/{id}`, `GET /results/{id}/report-card`, `POST /results/{id}/reevaluate`, `GET /certificates/verify/{code}` (public)
- **Reports, Notifications, Audit & Settings**: `/reports/*`, `/notifications/*`, `/push-subscriptions`, `/audit-logs`, `/dashboard/admin`, `/dashboard/student`

## 3. Security Contracts

- Student exam endpoints strip `correct_answer`, `model_answer`, and `is_correct` from `question_versions` and `question_options` during active attempts and until result review is explicitly permitted.
- All endpoints enforce `institution_id` scoping via `TenantScope` and `Policies`.
