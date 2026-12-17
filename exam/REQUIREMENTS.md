# System Requirements — Online Examination Management System (OEMS)

## 1. Overview

A multi-tenant, production-oriented Online Examination Management System supporting schools, colleges, coaching centres, training institutes, competitive examination centres, certification bodies, and corporate assessments.

## 2. User Roles & Granular RBAC

| Role | Slug | Core Capabilities |
| :--- | :--- | :--- |
| Super Admin | `super_admin` | Manage institutions, institution admins, platform settings, subscription plans, audit logs, system health |
| Institution Admin | `institution_admin` | Manage students, examiners, invigilators, academics, question banks, exams, live monitoring, results, certificates, branding |
| Teacher / Examiner | `examiner` | Create/edit assigned questions, build papers, evaluate descriptive/file-upload answers, submit marks for approval |
| Student | `student` | View eligible exams, attempt CBT exams, resume interrupted attempts, view published results, download report cards & certificates |
| Invigilator | `invigilator` | Monitor assigned live sessions, view connection/submission status, review integrity events, report incidents, perform authorised interventions |

Permissions are stored in `permissions` and `permission_role` tables and are customizable by Institution/Super Admins via UI & API without modifying source code.

## 3. Functional Modules

1. **Authentication & Onboarding**: Sanctum token/SPA auth, login throttling, student self-registration, admin-created accounts, bulk CSV/Excel student import, email/mobile verification, password reset, change password, account activation/suspension, session management, optional TOTP 2FA for admins.
2. **Academic Management**: Institutions, academic sessions, courses, classes, batches, sections, subjects, chapters, topics, student groups, enrollments, examiner subject/batch assignments.
3. **Question Bank**: 12 question types (Single-choice MCQ, Multiple-choice MCQ, True/False, Fill in the blanks, Short answer, Long descriptive, Numerical, Match the following, Image-based, Passage-based, Assertion & Reason, File-upload). Immutable `question_versions` so edits never mutate past/active exams. Workflow: `draft -> approved -> archived`.
4. **Examination Creation Wizard (6 Steps)**: Basic info, Schedule (fixed-window / flexible-duration, timezone, grace period), Question paper builder (sections, manual/auto-randomised selection, drag-and-drop ordering, compulsory/optional), Rules (negative/partial marking, randomisation, navigation, fullscreen, accessibility extra time), Student assignment (institution/course/class/batch/group/individual + access codes), Review & Publish.
5. **Categories**: Practice, Mock, Class, Weekly, Monthly, Semester, Final, Competitive, Admission, Certification, Custom.
6. **Student Dashboard & Pre-Exam**: KPIs, upcoming/live/completed exams, calendar, performance charts, pre-exam instruction acknowledgement, server-side eligibility & attempt-limit validation.
7. **CBT Examination Interface**: Distraction-free interface with synced server timer, 5-state question palette (Not visited, Not answered, Answered, Marked for review, Answered & marked for review), mobile drawer, connection/autosave indicators.
8. **Reliable Examination Engine**: Server-authoritative start/expiry, idempotent answer saves, local IndexedDB/localStorage recovery queue, automatic sync on reconnect, refresh/interruption recovery, auto-submit on expiry, duplicate submission prevention, concurrent session detection, immutable `attempt_questions` snapshots.
9. **Integrity & Live Monitoring**: Optional fullscreen, tab/window focus logging (never auto-fails), incident log, real-time admin/invigilator monitoring dashboard, authorised interventions (grant extra time, permit restart, revoke, force-end) with full audit trail.
10. **Evaluation & Results**: Auto-grading for objective/numerical/matching/fill-in-blanks (with tolerance, case-insensitivity, partial & negative marking); manual rubric-based grading for descriptive/file-upload; approval workflow; scheduled/bulk/individual result publication; deterministic ranking & percentiles; re-evaluation requests.
11. **Analytics, Report Cards & Certificates**: Subject/topic/difficulty/time analytics, downloadable QR-verified PDF report cards, customisable certificates with public verification endpoint.
12. **Notifications & PWA**: In-app, Email (SMTP), Web Push notifications, user preferences, installable PWA with offline fallback and safe answer queue sync.

## 4. Acceptance Criteria

- Zero hardcoded dashboard metrics; all KPIs and charts query MySQL.
- Strict `institution_id` tenant isolation enforced at middleware, query scope, and Policy layers.
- Correct answers and marking keys are never exposed in student-facing payloads during active formal exams.
- Simultaneous answer-save and submission requests are protected by DB transactions, unique constraints, and `SELECT ... FOR UPDATE` row locks.
- Every UI button triggers a real API action or navigation; loading, empty, error, and success states are handled consistently.
- Automated PHPUnit feature/unit tests and Vitest/Playwright checks cover auth, RBAC, tenant isolation, exam engine edge cases, evaluation, and result publication.
