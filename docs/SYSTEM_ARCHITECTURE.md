# DAAN System Architecture

## Principles

DAAN uses native PHP with feature-oriented boundaries, not an MVC framework. `public/` is the only web document root. Requests pass through `public/index.php`; explicit route maps select fixed PHP templates, and POST routes call dedicated action handlers. Sensitive application code, configuration, migration files, and logs remain outside the document root.

## Request and data flow

1. `app/bootstrap.php` loads Composer (including Dotenv), initializes secure session settings, and loads shared helpers.
2. The public front controller normalizes the request path and dispatches to a page or action. Unknown paths return 404; unsupported methods return 405.
3. Actions validate CSRF and input, call a service, and redirect with a one-time message.
4. Services implement business rules. Repositories perform prepared PDO operations.
5. `app/config/database.php` creates one PDO PostgreSQL connection on demand. Database failures are logged privately and surfaced as generic application errors.
6. Presentation templates use escaped output helpers and shared headers, navigation, footers, and dashboard sidebars.

## Access categories

- Guests can access public information and course listings, but not account dashboards or enrollment.
- Registered users access the learner workspace.
- Administrators access a separate administrator workspace.

System authorization is stored in `users.role` (`registered_user` or `administrator`). Driver classification is separate and stored in `driver_classifications`, referenced by `driver_profiles`.

## Modules

| Concern | Location |
| --- | --- |
| HTTP entry point and route shims | `public/` |
| Actions | `app/actions/` |
| Services | `app/services/` |
| Repositories | `app/repositories/` |
| Authorization | `app/middleware/` |
| Configuration and bootstrap | `app/config/`, `app/bootstrap.php` |
| Shared helpers and UI | `app/helpers/`, `app/includes/` |
| Templates | `app/views/` |
| Schema and seeds | `database/` |
| Private uploads, logs, and cache | `storage/` |

Future Supabase Storage, AI assistant, OCR, official-source knowledge base, enrollment, and TDC examination boundaries have service classes but no external integrations or feature workflows yet.

## Frontend

Tailwind CSS is primary; Bootstrap 5 is used selectively. `public/assets/css/design-system.css` is the import entry point for modular tokens, reset, typography, layout, component, utility, responsive, and animation stylesheets. Responsive navigation behavior is in `public/assets/js/app.js`. Lucide provides icons. Chart.js and SweetAlert2 are available for future feature pages. The current CDN approach is for local scaffolding and should be replaced with pinned, self-hosted build assets before production.
