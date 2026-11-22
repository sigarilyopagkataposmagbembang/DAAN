# DAAN Development Roadmap

## Foundation delivered

- Native PHP front controller and modular application directories.
- Environment-based PDO PostgreSQL configuration and CLI connection check.
- Versioned migrations and driver-classification seed data.
- Session-based register, login, logout, CSRF, and role gates.
- Public, registered-user, and administrator page shells.
- Reusable design system, shared components, and setup documentation.
- Registered-user profile editing and database-backed course discovery, enrollment, text lessons, and lesson progress.

## Recommended next phases

1. **Operational hardening** — configure production hosting, HTTPS, CSP, dependency review, automated linting/tests, log rotation, and backups.
2. **Profile and account lifecycle** — initial account verification, password reset, account deletion, and authentication rate limiting.
3. **Content and licensing** — admin-managed official-source articles, review dates, source links, and user-facing licensing information.
4. **Courses and enrollment** — admin course authoring/publication, media assets, certificates, and notifications; registered-user enrollment and text lesson progress are implemented.
5. **TDC learning and assessment** — question authoring, attempt lifecycle, server-side grading, results, and progress reporting.
6. **Private document workflows** — secure storage, upload scanning, OCR integration, retention, and auditability.
7. **AI driving assistant** — approved knowledge retrieval, safety boundaries, source citations, provider configuration, and privacy review.

Features involving licensing or road regulations should cite authoritative sources, display review dates, and avoid presenting DAAN as an official government service.
