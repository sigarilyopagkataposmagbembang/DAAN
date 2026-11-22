# Local Development and Supabase Setup

## Requirements

- PHP 8.3 or newer.
- Composer 2.
- PHP extensions: `pdo`, `pdo_pgsql`, `mbstring`, and `fileinfo`.
- A Supabase PostgreSQL project, or a PostgreSQL-compatible development database.
- A web server configured with `public/` as its document root. Apache deployments using the supplied rewrite rules need `mod_rewrite` and `AllowOverride` enabled.

Check PHP extensions with `php -m`; make sure both `PDO` and `pdo_pgsql` appear. Composer installation should fail early if required extensions are missing.

## Install

From the project root in PowerShell:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
```

Edit `.env` locally. Keep it private; `.env` is ignored by Git. Never paste database passwords or service-role keys into frontend code, source control, or issue reports.
To enable email-address changes from My Profile, set `MAIL_FROM_ADDRESS` to a verified sender and configure PHP's `mail()` transport for your local or hosted environment. Email changes stay disabled with a clear error until mail is configured.

## Supabase database settings

In the Supabase project dashboard, obtain the PostgreSQL host, database name, user, and password from the database connection details. Use either the direct connection or the session pooler credentials appropriate for the hosting provider and network. A transaction pooler is not a substitute for a session pooler if the hosting environment requires session semantics.

Set the following environment values:

```dotenv
SUPABASE_DB_HOST=your-project-or-pooler-host
SUPABASE_DB_PORT=5432
SUPABASE_DB_NAME=postgres
SUPABASE_DB_USER=your-database-user
SUPABASE_DB_PASSWORD=your-database-password
SUPABASE_DB_SSLMODE=verify-full
```

Use the SSL mode and connection string details recommended by Supabase for your selected endpoint. Remote SSL is required by this application; `disable` is accepted only for loopback development connections. Database exceptions are written to the server's private PHP error log; browser responses do not include connection credentials.

After configuring the Supabase variables, verify and initialize the database:

```powershell
composer db:check
composer db:migrate
composer db:seed
```

The migration command creates `schema_migrations`, applies ordered SQL files once, and checks their SHA-256 checksums on later runs. Seeds can be reapplied. Back up the database before applying schema changes to production.
Migration `006_course_learning_progress.sql` adds course metadata, eligibility mappings, text lessons, and lesson progress. Existing non-empty module content is copied into one lesson per module. No sample courses are inserted, so My Courses stays empty until real courses and published lessons are authored.

## Create an administrator

Register a normal account first. Then, using a trusted database console with a specific account email, promote only that account:

```sql
UPDATE users
SET role = 'administrator', updated_at = now()
WHERE lower(email) = lower('admin@example.com');
```

Confirm exactly one intended account was changed. Do not make public registration accept an administrator role.

## Run locally

There is no separate CSS build step and no `npm run build` script. `composer install` installs PHP dependencies only. Tailwind CSS v4 is loaded by its browser CDN; DAAN's local stylesheet at `/assets/css/design-system.css` imports the modular CSS files in `public/assets/css/`.

From the project root, start PHP's built-in development server with `public/` as its document root:

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
```

Open `http://127.0.0.1:8000`. Do not open the PHP file directly or use a static-only extension such as VS Code Live Server; neither executes PHP, and serving from the project root breaks root-relative `/assets/...` URLs. The PHP built-in server is for local development only. In deployment, point the web server directly at `public/`, use HTTPS, and keep `app/`, `database/`, `docs/`, `.env`, `vendor/`, and logs outside the document root. The root and public `.htaccess` files are defense in depth, not a replacement for correct document-root configuration.

If styles are still missing, open browser DevTools → Network, reload, and check that `/assets/css/design-system.css` and its imported files return HTTP 200. A 404 usually means the document root is not `public/`. Tailwind/Bootstrap and fonts also need network access to their CDNs; the custom DAAN component styles themselves are local.

## Frontend dependencies

Tailwind's browser CDN is used to make the initial shell quick to run; it is not intended for production. Before deployment, compile Tailwind, pin/self-host frontend packages, add integrity controls, and review the resulting Content Security Policy. Bootstrap 5 is loaded for selective form/component support, Lucide for icons, and Chart.js/SweetAlert2 are included as future UI dependencies. Avoid using both styling frameworks for the same component.

## Security notes

- Authentication is native PHP session authentication; Supabase Auth is not used.
- Passwords use `password_hash()` and `password_verify()`. Authorization role assignment is server-controlled.
- Forms use CSRF tokens, database operations use prepared statements, and templates escape dynamic output.
- Email changes require the current password and a single-use, one-hour verification link; configure `MAIL_FROM_ADDRESS` and PHP mail transport for this workflow.
- Session cookies are HttpOnly and SameSite=Lax, use strict session mode, and are regenerated after login. Idle and absolute session limits are enforced.
- The upload policy service accepts only PDF/JPEG/PNG up to 5 MB and generates a random storage name. No public upload endpoint or storage integration is enabled; use the private root `storage/` directory or Supabase Storage and add malware scanning and retention controls.
- Audit-log schema and an administrator-only recording service are available; connect them to future administrative write operations.
- Configure HTTPS, least-privilege database access, private logs, backups, and monitoring before production.

## Troubleshooting

- `could not find driver`: enable/install `pdo_pgsql` for the same PHP runtime used by Composer and the web server.
- Database configuration incomplete: check that `.env` is at the project root and all required `SUPABASE_DB_*` values are set.
- `could not translate host name`: confirm the host in Supabase's **Connect** panel. Direct database endpoints may resolve only to IPv6; on IPv4-only networks or clients, use the dashboard-provided session pooler host, port, and username.
- SSL/connection error: verify host, user, port, password, outbound network rules, SSL mode, and whether direct or pooler connection details match the host.
- Rewrite/404 issue: confirm the document root is `public/`; for Apache, enable rewrite rules. The PHP built-in server command above uses the front controller directly.
- Missing styles/icons: confirm the server document root and `/assets/css/design-system.css` response first, then check access to the pinned CDN endpoints. For production, build and serve local frontend assets.
