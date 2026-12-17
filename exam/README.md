# Online Examination Management System (OEMS)

A production-oriented, multi-tenant Online Examination Management System built with **Laravel 11 (REST API + Sanctum + MySQL)** and **React 18 + TypeScript + Vite + Tailwind CSS**.

## Documentation Index
- [REQUIREMENTS.md](REQUIREMENTS.md)
- [ARCHITECTURE.md](ARCHITECTURE.md)
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md)
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
- [UI_UX_GUIDELINES.md](UI_UX_GUIDELINES.md)
- [EXAM_ENGINE.md](EXAM_ENGINE.md)
- [SECURITY.md](SECURITY.md)
- [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md)

## Quick Start (Local Development)

### Backend (`backend/`)
1. `cd backend`
2. Configure `.env` (DB: `exam_system`, MySQL host `127.0.0.1`, port `3306`)
3. `php artisan migrate --seed`
4. `php artisan serve --port=8000`

### Frontend (`frontend/`)
1. `cd frontend`
2. `npm install`
3. `npm run dev` (runs on `http://localhost:5173`)
