
# 🛣️ DAAN — Your Road to Better Driving

<div align="center">

```text
╔══════════════════════════════════════════════════════════════╗
║                                                              ║
║   🚦  D A A N                                                ║
║       DRIVER ASSISTANCE AND NAVIGATION                       ║
║                                                              ║
║       Your Road to Better Driving.                           ║
║                                                              ║
╚══════════════════════════════════════════════════════════════╝
```

**Your independent Filipino platform for driver assistance, road education, and structured learning.**

`PHP 8.3+` · `Supabase PostgreSQL` · `Composer` · `JavaScript`

[Overview](#-overview) • [Features](#-core-features) • [Architecture](#-system-architecture) • [Installation](#-getting-started) • [Documentation](#-documentation)

</div>

---

## ✦ Overview

**DAAN (Driver Assistance and Navigation)** is an independent Filipino driver assistance and education platform designed to make driving-related information, learning resources, and preparation processes more accessible.

DAAN centralizes essential driver resources and introduces structured learning experiences through course enrollment, role-based dashboards, and educational tools.

> DAAN is an independent platform. It is not affiliated with, nor a replacement for, the official Land Transportation Management System (LTMS).

## ✦ Core Features

| Feature | Description |
|:---|:---|
| 📚 Centralized Information | Access organized driving regulations, licensing information, and road-related resources. |
| 🤖 AI Traffic Assistant | AI-assisted processing and guidance for traffic-related inquiries. |
| 📄 Document Processing | OCR-assisted extraction and processing of document information. |
| 🎓 Course Enrollment | Submit applications and enroll in available driving courses. |
| 📝 Practice Examinations | Prepare for driving-related assessments through practice exams. |
| 📊 Learning Dashboard | Monitor learning activities, course participation, and examination results. |
| 🔔 Notifications | Receive updates regarding enrollment and platform activities. |
| 🔐 Role-Based Access | Dedicated permissions and interfaces for different platform responsibilities. |

## ✦ User Roles & Access

DAAN uses a five-role access system to distribute responsibilities across the platform.

| Role | Responsibilities |
|:---|:---|
| 👤 Registered User | Browse resources, enroll in courses, and access learning tools. |
| 📋 Course Manager | Manage courses and review enrollment applications. |
| 🚗 Driving Instructor | Access driving-related dashboards and coordinate practical sessions. |
| 🎯 Mentor | Monitor learner progress and provide learning guidance. |
| 🛡️ Administrator | Manage users, courses, assessments, content, and platform operations. |

Each role has its own authorized dashboard and protected operations.

**Important:** Driver classification (Student Permit, Non-Professional, or Professional) is separate from the system access role.

## ✦ System Architecture

DAAN follows a native PHP architecture with a centralized front controller, reusable components, service-layer business logic, and repository-based database access.

```mermaid
flowchart TD
    A["Users / Web Browser"] --> B["Public Web Interface"]
    B --> C["PHP Front Controller"]
    C --> D["Routing & Middleware"]
    D --> E["Application Actions"]
    E --> F["Services & Business Rules"]
    F --> G["Repositories"]
    G --> H[("Supabase PostgreSQL")]

    F --> I["Authentication"]
    F --> J["Notifications"]
    F --> K["Audit Logging"]
    F --> L["Course Enrollment"]

    style A fill:#172554,color:#fff
    style C fill:#1e40af,color:#fff
    style H fill:#166534,color:#fff
```

### Technology Stack

| Layer | Technology |
|:---|:---|
| Backend | PHP 8.3+ |
| Database | PostgreSQL via Supabase |
| Database Access | PDO (`pdo_pgsql`) |
| Dependency Management | Composer |
| Frontend | HTML, Tailwind CSS, Bootstrap 5 |
| Client-Side Logic | JavaScript |
| Icons | Lucide |
| Charts | Chart.js |
| Alerts | SweetAlert2 |
| Authentication | Native PHP Sessions |
| Security | CSRF Protection, Prepared Statements, RBAC |

**Architecture decisions:**
- No MVC framework.
- No JavaScript UI framework.
- No Supabase Auth.
- Native PHP authentication and session management.
- Direct PostgreSQL connectivity through PDO.

## ✦ Course Enrollment Workflow

The platform provides a structured enrollment process.

```mermaid
flowchart TD
    A["Learner Browses Courses"] --> B["Selects a Course"]
    B --> C["Submits Enrollment Application"]
    C --> D["Course Manager Reviews Request"]
    D --> E{"Application Decision"}
    E -->|Approved| F["Enrollment Confirmed"]
    E -->|Declined| G["Applicant Notified"]
    F --> H["Notification Generated"]
    G --> H
    H --> I["Action Recorded in Audit Logs"]

    style F fill:#166534,color:#fff
    style G fill:#991b1b,color:#fff
```

### Implemented Workflow Components

- `POST /courses/enroll` — Submit an enrollment application.
- Course Manager — Approve or decline enrollment requests.
- Notifications — 11 predefined notification template types.
- Audit Logging — Record important actions in the `audit_logs` table.
- Persistence — Enrollment requests stored in `course_enrollment_requests`.

## ✦ Project Foundation

The repository contains the native PHP application foundation, including:

- [x] Public front controller
- [x] Public and dashboard routing
- [x] Reusable PHP layout components
- [x] Native session authentication
- [x] PDO PostgreSQL connectivity
- [x] Database migrations and seeds
- [x] Five-role access control
- [x] Course enrollment workflow
- [x] Notification infrastructure
- [x] Audit logging infrastructure
- [x] Demo accounts for role testing

## ✦ Getting Started

### Requirements

- PHP 8.3 or later
- Composer
- PostgreSQL database
- Supabase project
- PHP `pdo_pgsql` extension

### Installation

**1. Clone the repository**

```powershell
git clone <YOUR-REPOSITORY-URL>
cd DAAN
```

**2. Configure environment variables**

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
```

**3. Install dependencies**

```powershell
composer install
```

**4. Configure Supabase**

Update your `.env` file:

```env
DB_HOST=your-supabase-host
DB_PORT=5432
DB_NAME=postgres
DB_USER=your-database-user
DB_PASSWORD=your-database-password

DAAN_ENABLE_DEMO_ACCOUNTS=true
```

**5. Verify database connectivity**

```powershell
composer db:check
```

**6. Run database migrations**

```powershell
composer db:migrate
```

**7. Seed initial data**

```powershell
composer db:seed
```

**8. Start the development server**

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
```

Open your browser at `http://127.0.0.1:8000`.

> **Deployment:** Configure your production web server to use `public/` as its document root. Enable HTTPS and use a production-grade PHP web server.

## ✦ Demo Accounts

All five roles have preconfigured test accounts.

**Default demo password:** `DAAN2026!`

| Role | Email |
|:---|:---|
| Registered User | `student@daan.local` |
| Course Manager | `course@daan.local` |
| Administrator | `admin@daan.local` |
| Driving Instructor | `drive@daan.local` |
| Mentor | `mentor@daan.local` |

Enable demo accounts through:

```env
DAAN_ENABLE_DEMO_ACCOUNTS=true
```

**Security Notice:** Demo accounts are intended for local development and testing. Disable them in production and never reuse demo credentials.

## ✦ Application Routes

<details>
<summary><strong>🌐 Public Pages</strong></summary>

| Route | Description |
|:---|:---|
| `/` | Landing Page |
| `/about` | About DAAN |
| `/information` | Driver Information |
| `/licensing` | Licensing Resources |
| `/courses` | Available Courses |
| `/login` | User Authentication |
| `/register` | Account Registration |

</details>

<details>
<summary><strong>👤 Registered User</strong></summary>

| Route | Description |
|:---|:---|
| `/dashboard` | User Dashboard |
| `/profile` | User Profile |
| `/my-courses` | Enrolled Courses |
| `/learning-materials` | Learning Resources |
| `/practice-exam` | Practice Examination |
| `/results` | Examination Results |

</details>

<details>
<summary><strong>🛡️ Administrator</strong></summary>

| Route | Description |
|:---|:---|
| `/admin` | Administration Dashboard |
| `/admin/users` | User Management |
| `/admin/courses` | Course Management |
| `/admin/assessments` | Assessment Management |
| `/admin/content` | Content Management |
| `/admin/analytics` | Platform Analytics |

</details>

## ✦ Application Structure

```text
DAAN/
│
├── app/
│   ├── actions/          # Request handlers
│   ├── config/           # Application and PDO configuration
│   ├── helpers/          # Shared utility functions
│   ├── includes/         # Reusable layouts and components
│   ├── middleware/       # Role-based authorization
│   ├── repositories/     # Database access
│   ├── services/         # Business logic and application services
│   └── views/            # Application page templates
│
├── database/
│   ├── migrations/       # Ordered PostgreSQL migrations
│   └── seeds/            # Initial reference and demo data
│
├── docs/                 # Project documentation
│
├── public/
│   ├── assets/            # Public CSS and JavaScript
│   └── index.php          # Application entry point
│
├── .env.example
├── composer.json
└── README.md
```

## ✦ Database & Security

DAAN uses Supabase PostgreSQL as its primary database.

Key implementation practices include:

- PDO prepared statements for database operations.
- Password hashing for account credentials.
- Native PHP session-based authentication.
- Role-based middleware for protected routes.
- CSRF protection for sensitive requests.
- Output escaping to reduce XSS risks.
- Audit logs for important platform activities.
- Environment variables for database credentials.

## ✦ Documentation

Explore the project's technical documentation:

| Document | Description |
|:---|:---|
| [System Architecture](docs/SYSTEM_ARCHITECTURE.md) | Application architecture and components |
| [Database Design](docs/DATABASE_DESIGN.md) | Database structure and relationships |
| [Development Roadmap](docs/DEVELOPMENT_ROADMAP.md) | Project development plan |
| [Features](docs/FEATURES.md) | Application features and capabilities |
| [Setup Guide](docs/SETUP_GUIDE.md) | Installation and configuration |
| [Video Presentation Guide](docs/VIDEO_PRESENTATION_GUIDE.md) | Project demonstration guide |

---

<div align="center">

### 🚦 DAAN
**Your Road to Better Driving.**

An independent Filipino driver assistance and education platform.

*Making driver information, preparation, and learning more accessible.*

**Developed for educational purposes.**

</div>
