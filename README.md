# DAAN

DAAN (Driver Assistance and Navigation) is an independent Filipino driver assistance and education platform. It is not a replacement for the official LTMS.

## Foundation status

This repository contains the initial native PHP 8.3+ foundation: a public front controller and landing page, routed public and dashboard shells, reusable PHP layout components, native session authentication, PDO PostgreSQL access, PostgreSQL migrations/seeds, and setup documentation. Feature screens are scaffolds; course enrollment, assessments, OCR, AI, and content management are not fully implemented.

## Technology

- PHP 8.3+, native PHP, Composer, PHP sessions
- Supabase PostgreSQL through PDO (`pdo_pgsql`)
- HTML, Tailwind CSS, Bootstrap 5, JavaScript, and Lucide icons
- Chart.js and SweetAlert2 are available for later dashboard work

No MVC framework, JavaScript UI framework, or Supabase Auth is used.

## Quick start

Requirements, Supabase setup, database migrations, and local server instructions are in [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md).

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
# Configure Supabase variables in .env before running these database commands.
composer db:check
composer db:migrate
composer db:seed
php -S 127.0.0.1:8000 -t public public/index.php
```

Set the project web-server document root to `public/`. The example above is for local development only; use HTTPS and a production-grade PHP web server in deployment.

## Application structure

```text
app/
  actions/       Request handlers for register, login, and logout
  config/        Application and PDO configuration
  helpers/       Output escaping, redirects, CSRF, flash messages
  includes/      Shared public and dashboard components
  middleware/    Role-based authorization
  repositories/  Prepared-statement data access
  services/      Authentication, audit, upload policy, and future modules
  views/         Public, auth, user, and administrator page templates
database/
  migrations/    Ordered PostgreSQL schema migrations
  seeds/         Repeatable initial reference data
docs/            Architecture, database, roadmap, features, setup
public/          Web root, front controller, route shims, and assets
```

## Routes

Public: `/`, `/about`, `/information`, `/licensing`, `/courses`, `/login`, `/register`.

Registered-user pages: `/dashboard`, `/profile`, `/my-courses`, `/learning-materials`, `/practice-exam`, `/results`.

Administrator pages: `/admin`, `/admin/users`, `/admin/courses`, `/admin/assessments`, `/admin/content`, `/admin/analytics`.

The public registration flow always assigns `registered_user`. Promote a trusted account to administrator only through a controlled database operation; see the setup guide. Never expose database credentials or service-role keys in browser code.

## Design and assets

Tailwind CSS is the primary utility layer; Bootstrap 5 is included selectively for familiar form styles and components. `public/assets/css/design-system.css` imports the modular tokens, reset, typography, layout, components, utilities, responsive rules, and animations. The current Tailwind browser CDN is a development convenience, not a production asset pipeline. For deployment, compile and self-host pinned frontend assets and apply the production security guidance in the setup guide.

## Documentation

- [System architecture](docs/SYSTEM_ARCHITECTURE.md)
- [Database design](docs/DATABASE_DESIGN.md)
- [Development roadmap](docs/DEVELOPMENT_ROADMAP.md)
- [Features](docs/FEATURES.md)
- [Setup guide](docs/SETUP_GUIDE.md)
