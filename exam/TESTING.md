# Testing Documentation

## 1. Backend Automated Tests (PHPUnit + MySQL `exam_system_test`)

Run the full backend test suite from `backend/`:
```powershell
C:\xampp\php\php.exe artisan test
```

### Covered Scenarios (`tests/Feature/ExamSystemFeatureTest.php`)
- **Authentication & Role Permissions**: Sanctum token login, student access control vs restricted admin routes (`403 Forbidden`).
- **Multi-Tenant Isolation**: Institution B admin cannot list or access Institution A exams or institution settings.
- **Immutable Question Versioning**: Updating a question creates a new `question_versions` row (`v2`) while preserving `v1` for historical/active exams.
- **Examination Engine Reliability**:
  - Server-authoritative start & refresh recovery (resuming returns existing `in_progress` attempt).
  - Stripping of `is_correct` / answer keys from student CBT payloads.
  - Idempotent answer saving with `client_sequence` monotonicity (stale retries ignored).
  - Duplicate submission prevention (`already_submitted: true`).
  - Post-submission answer modification rejection (`409 Conflict`).
- **Evaluation, Result Publication & Verification**:
  - Auto-evaluation of objective/numerical questions + manual descriptive grading.
  - Strict hiding of unpublished results from students.
  - Admin bulk publication -> student visibility -> public QR/code verification (`/api/v1/certificates/verify/{code}`).

## 2. Frontend Type-Check & Production Build

Run from `frontend/`:
```powershell
npm run build
```
Verifies strict TypeScript compilation (`tsc -b`) and Vite production bundle generation.

## 3. Recommended Staging Load Testing

Before claiming concurrency capacity in production, run load tests (e.g., k6 or Locust) against a staging environment with Redis + dedicated queue workers targeting:
1. Simultaneous `/student/exams/{id}/start` bursts
2. Periodic `/attempts/{id}/answers` and `/heartbeat` traffic
3. Simultaneous `/attempts/{id}/submit` spikes
