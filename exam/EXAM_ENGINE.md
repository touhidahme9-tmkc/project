# Reliable Examination Engine Specification

## 1. Server-Authoritative Timing

- When a student clicks **Start Examination**, the backend validates eligibility, active window, attempt count, and access code inside a DB transaction.
- The server computes `started_at = now()` and `expires_at = min(started_at + duration_minutes + extra_time_minutes, exam_window_end_at)` (for fixed-window) or `started_at + duration_minutes + extra_time_minutes` (for flexible-duration).
- Every heartbeat, answer-save, and status response returns `server_time` and `remaining_seconds` so the client countdown stays synchronized without trusting the browser clock.
- A scheduled Laravel command (`exams:auto-submit-expired`) runs every minute to transition expired `in_progress` attempts to `auto_submitted` and dispatch evaluation jobs.

## 2. Edge Cases & Mitigations

| Edge Case | Mitigation |
| :--- | :--- |
| **Accidental Page Refresh** | Attempt state, `attempt_questions` order, and saved `attempt_answers` are fetched from `GET /api/v1/attempts/{id}/state`. Local unsynced queue in `localStorage` / `IndexedDB` is flushed immediately on mount. |
| **Temporary Network Drop** | Client marks status as `Offline — Queued Locally`, stores `{attempt_question_id, answer_payload, client_seq, saved_at_client}` in local queue, and retries with exponential backoff on `online` event. |
| **Simultaneous Answer Save & Submit** | Both endpoints acquire a pessimistic row lock (`lockForUpdate()`) on `exam_attempts` inside `DB::transaction()`. If status is already `submitted`/`auto_submitted`, answer save returns `409 Conflict` (`ATTEMPT_CLOSED`). |
| **Duplicate Submission Click** | Submit endpoint checks `status === 'in_progress'` under row lock and uses idempotency key / atomic status transition. Second request returns existing submission summary (`200 OK`, `already_submitted: true`). |
| **Concurrent Multi-Tab / Multi-Device Login** | Each attempt stores `active_session_token` (UUID generated on start/resume). Heartbeats/saves with mismatched token log an `exam_incidents` (`concurrent_session`) event and alert invigilators. |
| **Network Lag at Expiry** | Server allows a configurable 15-second network grace buffer strictly for queued answers whose `client_timestamp <= expires_at`, rejecting anything after `expires_at + 15s`. |
| **Question Edited Mid-Exam** | `attempt_questions` references `question_version_id` locked at exam publish/attempt start time. |
| **Randomisation Consistency** | Shuffled question order and option order are persisted in `attempt_questions.display_order` and `attempt_questions.option_order` JSON at attempt creation so reloads preserve exact order. |
