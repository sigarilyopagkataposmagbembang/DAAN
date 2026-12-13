# DAAN (Driver Assistance and Navigation)

**DAAN** is an independent Filipino driver assistance and education platform. It is not a replacement for the official LTMS.

## Foundation Status

This repository contains the complete native PHP 8.3+ foundation with:

- Public front controller and landing page
- Routed public and dashboard shells
- Reusable PHP layout components
- Native session authentication
- PDO PostgreSQL access (Supabase)
- PostgreSQL migrations and seeds
- Role-based access control for 5 user roles
- Course enrollment workflow
- Notification and audit systems

## Technology Stack

| Category | Tools |
|----------|-------|
| **Language** | PHP 8.3+ |
| **Database** | PostgreSQL (via Supabase & `pdo_pgsql`) |
| **Package Management** | Composer |
| **Frontend** | HTML, Tailwind CSS, Bootstrap 5, JavaScript, Lucide icons |
| **Charts** | Chart.js, SweetAlert2 |

**No MVC framework, JavaScript UI framework, or Supabase Auth is used.**

## Quick Start

```powershell
# 1. Copy environment configuration
if (-not (Test-Path .env)) { Copy-Item .env.example .env }

# 2. Install dependencies
composer install

# 3. Configure Supabase variables in .env
#    - DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
#    - DAAN_ENABLE_DEMO_ACCOUNTS=true (for test accounts)

# 4. Check database connection
composer db:check

# 5. Run migrations
composer db:migrate

# 6. Seed initial data (includes demo accounts)
composer db:seed

# 7. Start development server
php -S 127.0.0.1:8000 -t public public/index.php
```

**Set the project web-server document root to `public/`.** Use HTTPS and a production-grade PHP web server in deployment.

## Test Accounts

All 5 roles are pre-configured with the same password `DAAN2026!`. Enable demo accounts by setting `DAAN_ENABLE_DEMO_ACCOUNTS=true` in `.env`.

| Role | Email | Name | Permissions |
|------|-------|------|-------------|
| `registered_user` | `student@daan.local` | DAAN Learner | Browse public info, enroll in courses, access dashboard |
| `course_manager` | `course@daan.local` | DAAN Course Manager | Course creation, enrollment requests, dashboard |
| `administrator` | `admin@daan.local` | DAAN Administrator | Full platform administration |
| `driving_instructor` | `drive@daan.local` | DAAN Driving Instructor | Driving dashboard, session coordination |
| `mentor` | `mentor@daan.local` | DAAN Mentor | Mentor dashboard, learner progress tracking |

## Application Structure

```
app/
  actions/       Request handlers for register, login, course management
  config/        Application and PDO configuration
  helpers/       Output escaping, redirects, CSRF, flash messages
  includes/      Shared public and dashboard components
  middleware/    Role-based authorization
  repositories/  Prepared-statement data access
  services/      Authentication, audit, business rules
  views/         Public, auth, user, and administrator page templates
database/
  migrations/    Ordered PostgreSQL schema migrations
  seeds/         Repeatable initial reference data
public/          Web root, front controller, route shims, and assets
```

## Public Routes

- `/`, `/about`, `/information`, `/licensing`, `/courses`, `/login`, `/register`

## Registered-User Pages

- `/dashboard`, `/profile`, `/my-courses`, `/learning-materials`, `/practice-exam`, `/results`

## Administrator Pages

- `/admin`, `/admin/users`, `/admin/courses`, `/admin/assessments`, `/admin/content`, `/admin/analytics`

## Recent Implementation Highlights

### Role System (Migration 014)
- Expanded `users` role constraint: `registered_user`, `administrator`, `course_manager`, `driving_instructor`, `mentor`
- Role hierarchy: `registered_user ⊂ course_manager ⊂ driving_instructor ⊂ mentor ⊂ administrator`
- Middleware methods: `requireRegisteredUser()`, `requireCourseManager()`, `requireDrivingInstructor()`, `requireMentor()`, `requireAdministrator()`

### Course Enrollment Workflow
- **POST `/courses/enroll`** - Learner submits enrollment application
- **Course Manager review** - Approve/decline enrollment requests
- **Notification system** - 11 template types for enrollment events
- **Audit logging** - All actions recorded in `audit_logs` table

### Demo Accounts
- All 5 roles available for testing
- Full role-based access control verifiable
- Enrollment requests persist in `course_enrollment_requests` table

## Documentation

- [System Architecture](docs/SYSTEM_ARCHITECTURE.md)
- [Database Design](docs/DATABASE_DESIGN.md)
- [Development Roadmap](docs/DEVELOPMENT_ROADMAP.md)
- [Features](docs/FEATURES.md)
- [Setup Guide](docs/SETUP_GUIDE.md)
- [Video Presentation Guide](docs/VIDEO_PRESENTATION_GUIDE.md)

## License

This project is licensed under the MIT License.