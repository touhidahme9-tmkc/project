# System Architecture & Implementation Plan

## 1. High-Level Architecture

```
+-------------------------------------------------------------------+
|                   React 18 + TypeScript + Vite                    |
|   Tailwind CSS + Shadcn UI + TanStack Query + React Hook Form     |
|   PWA Service Worker + IndexedDB/LocalStorage Answer Queue        |
+---------------------------------+---------------------------------+
                                  | HTTPS / REST JSON (/api/v1/*)
                                  | Sanctum Bearer / Cookie Auth
+---------------------------------v---------------------------------+
|                     Laravel 11 REST API                           |
|  - Middleware: Auth, TenantScope, Role/Permission, RateLimit      |
|  - Controllers -> FormRequests -> Services -> Policies            |
|  - Queues (Notifications, Bulk Import, PDFs) & Scheduler          |
+---------------------------------+---------------------------------+
                                  | PDO (Transactions + Row Locks)
+---------------------------------v---------------------------------+
|                      MySQL / MariaDB 10.4+                        |
|  - Multi-tenant schema (institution_id)                           |
|  - Immutable question_versions & attempt_questions snapshots      |
+-------------------------------------------------------------------+
```

## 2. Directory Structure

- `backend/` — Laravel 11 REST API, migrations, seeders, services, policies, jobs, PHPUnit tests
- `frontend/` — React + TypeScript + Vite + Tailwind + Shadcn UI + PWA

## 3. Application Pages & Routes

### Public & Auth Routes
- `/` — Landing / Portal Redirect
- `/login` — Login (Email/Username + Password + optional 2FA OTP)
- `/register` — Student Registration
- `/forgot-password` — Request Password Reset
- `/reset-password` — Reset Password
- `/verify-certificate` — Public Certificate & Report Card QR Verification

### Admin / Institution Admin / Examiner / Invigilator Routes (`/admin/*`)
- `/admin/dashboard` — KPIs, charts, recent submissions, pending actions
- `/admin/institutions` — (Super Admin) Institutions & SaaS plans
- `/admin/users` — Students, Examiners, Invigilators, Bulk CSV/Excel Import
- `/admin/roles` — Dynamic Role & Permission Matrix Editor
- `/admin/academics` — Sessions, Courses, Classes, Batches, Sections, Subjects, Chapters, Topics, Student Groups
- `/admin/questions` — Question Bank list, filters, bulk import/export, approval workflow
- `/admin/questions/create` & `/admin/questions/:id/edit` — Rich Question Editor (12 types, equations, versions)
- `/admin/exams` — Examination list, status filters, quick actions
- `/admin/exams/create` & `/admin/exams/:id/edit` — 6-Step Examination Creation Wizard
- `/admin/monitoring` — Live Exam Monitoring & Interventions
- `/admin/monitoring/:examId` — Live Student Session Table & Incident Review
- `/admin/evaluations` — Descriptive & File-Upload Evaluation Queue
- `/admin/evaluations/:attemptId` — Question-by-question Rubric Grading Interface
- `/admin/results` — Result Calculation, Approval, Publication & Re-evaluation Requests
- `/admin/certificates` — Certificate Templates & Issuance
- `/admin/reports` — Analytics & CSV/Excel/PDF Exports
- `/admin/audit-logs` — System & Exam Audit Logs
- `/admin/settings` — Institution Branding, Grading Scales, Notification Templates, Profile & 2FA

### Student Routes (`/student/*`)
- `/student/dashboard` — Welcome, KPIs, Upcoming/Live Exams, Performance Trend, Calendar
- `/student/exams` — Available, Upcoming & Completed Exams
- `/student/exams/:examId/instructions` — Pre-Examination Instruction & Eligibility Screen
- `/student/exams/:examId/attempt` — Distraction-Free CBT Examination Interface
- `/student/results` — Published Results & History
- `/student/results/:resultId` — Detailed Performance Analytics & Answer Review
- `/student/certificates` — Issued Certificates & Downloadable Report Cards
- `/student/notifications` — Notification Center & Preferences
- `/student/profile` — Profile, Password & Account Settings

## 4. Phased Implementation Plan

1. **Phase 1 — Foundation**: Laravel + React scaffolding, design system, full MySQL schema migrations, Sanctum auth, RBAC (`roles`, `permissions`, `permission_role`), Institution CRUD, 2FA, Audit logging.
2. **Phase 2 — Academics & Question Bank**: Academic entities & enrollments, Examiner assignments, Bulk student CSV/Excel import, 12-type Question Bank with immutable `question_versions`, search/filter, duplicate detection, approval workflow.
3. **Phase 3 — Examination Engine**: 6-step Exam Wizard, Student Dashboard, Pre-Exam check, CBT interface, server-authoritative timer, idempotent answer autosave, offline recovery queue, auto-submit scheduler, integrity logging, live monitoring & interventions.
4. **Phase 4 — Evaluation, Results & Analytics**: Auto-evaluation engine, manual grading UI, result calculation & approval, publication workflow, re-evaluations, student analytics, QR-verified PDF report cards & certificates, admin reporting exports.
5. **Phase 5 — Production Readiness**: SMTP & Web Push notifications, PWA manifest/SW, security hardening, performance indexing, PHPUnit & frontend test suites, full documentation.
