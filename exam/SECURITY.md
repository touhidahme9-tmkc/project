# Security Architecture

1. **Authentication & Passwords**: Laravel Sanctum tokens + bcrypt/argon2id hashing, login rate limiting (5 attempts / minute / IP+email), session tracking & revocation, optional TOTP 2FA for admins.
2. **RBAC & Tenant Isolation**: Server-side middleware & Laravel Policies check both permission slugs and `institution_id` ownership on every request. Super Admin can scope across institutions; all other roles are strictly bound to their `institution_id`.
3. **Input & File Security**: FormRequest validation on all endpoints, MIME/extension/size checks on uploads, private storage disk for student uploads and certificates, signed/authorized download routes.
4. **Exam Integrity**: Question keys never sent to students during active exams; idempotent answer endpoints with `lockForUpdate()`; audit logging for all admin/invigilator interventions, result edits, and role changes.
5. **Transport & Headers**: CORS restricted to configured frontend origins, XSS-safe React rendering, parameterized Eloquent/Query Builder queries against SQL injection.
