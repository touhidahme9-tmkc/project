# Deployment & Infrastructure Guide

## 1. Local Development Setup

### Prerequisites
- PHP 8.2+ (with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`)
- Composer 2.x
- MySQL 8.0+ or MariaDB 10.4+
- Node.js 20+ & npm

### Backend (`backend/`)
1. Configure `backend/.env` with `DB_DATABASE=exam_system`, `DB_USERNAME=root`, `DB_PASSWORD=`.
2. Run migrations and seeders:
   ```powershell
   php artisan migrate --seed
   ```
3. Start API server:
   ```powershell
   php artisan serve --port=8000
   ```
4. Start Queue Worker & Scheduler (for notifications & `exams:auto-submit-expired`):
   ```powershell
   php artisan queue:work
   php artisan schedule:work
   ```

### Frontend (`frontend/`)
1. `cd frontend && npm install`
2. `npm run dev` (development on `http://localhost:5173`, proxied `/api` -> `http://127.0.0.1:8000`)
3. `npm run build` for production static bundle in `frontend/dist/`.

## 2. Demo Credentials (Seeded by `DemoDataSeeder`)

All demo accounts use password: `Password@123`
- **Super Admin**: `superadmin@exampulse.io`
- **Institution Admin**: `admin@apex.edu`
- **Teacher / Examiner**: `examiner@apex.edu`
- **Invigilator**: `invigilator@apex.edu`
- **Student**: `student@apex.edu` (Institution Code: `APEX01`)

## 3. Shared Hosting Limitations & Production Upgrade Path

- **Shared Hosting**: Lacks persistent background workers (`queue:work`), cron frequency < 1 min, and Redis. Suitable only for small, low-concurrency deployments.
- **VPS / Cloud Production**:
  - Nginx + PHP-FPM 8.2+ behind HTTPS/TLS
  - Dedicated Managed MySQL 8.0+ with automated daily backups
  - Redis for cache, rate limiting, and Laravel Horizon queues
  - Supervisor to keep `queue:work` and `schedule:work` running
  - S3-compatible private object storage for student uploads & PDFs
