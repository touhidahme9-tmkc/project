# Changelog

## [1.0.0] - 2026-12-09
### Added
- **Phase 1**: Multi-tenant database schema (45+ tables), Sanctum authentication, login throttling, optional 2FA OTP, session management, dynamic RBAC (`roles`, `permissions`, `permission_role`), Institution management, Audit logging.
- **Phase 2**: Academic hierarchy (Sessions, Courses, Classes, Batches, Sections, Subjects, Chapters, Topics, Student Groups), User/Student/Examiner management, Bulk CSV import/export, 12-type Question Bank with immutable `question_versions` and approval workflow.
- **Phase 3**: 6-Step Examination Creation Wizard, Student Dashboard, Pre-Exam instruction & eligibility screen, distraction-free CBT interface with 5-state accessible palette, server-authoritative countdown, idempotent answer autosave with `localStorage` offline recovery queue, concurrent session & tab visibility logging, Live Monitoring dashboard with authorised interventions.
- **Phase 4**: Auto-evaluation engine (MCQ, True/False, Fill-in-blanks, Numerical with tolerance, Matching, Partial & Negative marking), Manual rubric evaluation UI, Result calculation & publication workflow, Re-evaluation requests, QR-verified PDF Report Cards & Certificates (`dompdf`), Public verification page, Admin/Student analytics charts.
- **Phase 5**: In-app notifications & Web Push subscription support, PWA manifest & service worker, PHPUnit MySQL test suite (7 tests, 47 assertions passing), complete project documentation.
