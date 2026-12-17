# Database Schema & ER Diagram

## 1. Entity-Relationship Diagram

```mermaid
erDiagram
    institutions ||--o{ institution_settings : has
    institutions ||--o{ users : contains
    institutions ||--o{ academic_sessions : owns
    institutions ||--o{ courses : owns
    institutions ||--o{ subjects : owns
    institutions ||--o{ questions : owns
    institutions ||--o{ exams : owns

    users ||--o{ role_user : assigned
    roles ||--o{ role_user : has
    roles ||--o{ permission_role : grants
    permissions ||--o{ permission_role : mapped

    users ||--o| students : profile
    users ||--o| examiners : profile

    courses ||--o{ classes : has
    classes ||--o{ batches : has
    batches ||--o{ sections : has
    subjects ||--o{ chapters : has
    chapters ||--o{ topics : has
    students ||--o{ student_enrollments : enrolled_in

    questions ||--o{ question_versions : versioned_by
    question_versions ||--o{ question_options : has
    questions ||--o{ question_attachments : has

    exams ||--o{ exam_sections : divided_into
    exams ||--o{ exam_questions : includes
    exams ||--o{ exam_assignments : assigned_to
    exams ||--o| exam_settings : configured_by
    exams ||--o{ exam_attempts : attempted_via

    exam_attempts ||--o{ attempt_questions : snapshots
    exam_attempts ||--o{ attempt_answers : records
    exam_attempts ||--o{ exam_activity_logs : logs
    exam_attempts ||--o{ exam_incidents : triggers
    exam_attempts ||--o{ exam_interventions : receives

    exam_attempts ||--o| evaluations : evaluated_by
    evaluations ||--o{ evaluation_details : itemizes
    exam_attempts ||--o| results : produces
    results ||--o{ result_publications : published_via
    results ||--o{ reevaluation_requests : disputed_via
    results ||--o{ certificates : awards
```

## 2. Tenant Isolation & Integrity Rules

- Every tenant-owned table includes `institution_id` (nullable only for platform-level Super Admin records or global defaults) with an indexed foreign key to `institutions.id`.
- **Immutable Question Snapshots**: Editing a question creates a new row in `question_versions` (`version_number` incremented). `exam_questions` and `attempt_questions` reference `question_version_id`, guaranteeing historical exams never mutate.
- **Duplicate Prevention**:
  - `exam_attempts`: Unique index on `(exam_id, student_id, attempt_number)`.
  - `attempt_answers`: Unique index on `(exam_attempt_id, attempt_question_id)`.
- **Deletion Behaviour**:
  - Financial/academic/exam history tables use `RESTRICT` or `SoftDeletes` (`deleted_at`) so completed attempts and results are never orphaned.
  - Child configuration rows (`exam_settings`, `question_options`) use `CASCADE` on parent draft deletion.

## 3. Core Tables Summary

1. **Auth & Organisation**: `institutions`, `institution_settings`, `users`, `roles`, `permissions`, `role_user`, `permission_role`, `students`, `examiners`, `personal_access_tokens`
2. **Academics**: `academic_sessions`, `courses`, `classes`, `batches`, `sections`, `subjects`, `chapters`, `topics`, `student_groups`, `student_group_members`, `student_enrollments`, `examiner_assignments`
3. **Question Bank**: `questions`, `question_versions`, `question_options`, `question_tags`, `question_tag_pivot`, `question_attachments`
4. **Examination**: `exams`, `exam_sections`, `exam_questions`, `exam_assignments`, `exam_settings`, `exam_attempts`, `attempt_questions`, `attempt_answers`, `exam_activity_logs`, `exam_incidents`, `exam_interventions`
5. **Evaluation & Results**: `evaluations`, `evaluation_details`, `results`, `result_publications`, `grade_scales`, `reevaluation_requests`, `certificates`
6. **System**: `notifications`, `notification_templates`, `push_subscriptions`, `media`, `audit_logs`, `settings`, `jobs`, `failed_jobs`
