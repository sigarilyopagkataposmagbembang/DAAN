# 🚗 DAAN
### Driver Assistance and Navigation

**Better information. Better preparation. Safer journeys.**

DAAN is an independent Filipino driver assistance and education platform designed to make driving information, licensing guidance, and driver education more accessible.

Built as a companion platform to the **Land Transportation Management System (LTMS)**, DAAN aims to simplify the Filipino driving experience through accessible information, educational resources, and technology-assisted guidance.

> ⚠️ DAAN is an independent platform. It does not replace, represent, or operate as an official government service or the LTMS.

---

## 📌 Project Overview

DAAN brings essential driver information, educational resources, and assistance tools into one accessible platform.

The project is currently built on an initial native PHP foundation, with an architecture designed to support future features such as:

- 📚 Driver education and learning materials
- 📝 Theoretical Driving Course (TDC) practice examinations
- 🤖 AI-powered driver assistance
- 📄 Document scanning and OCR processing
- 📊 Learning progress and assessment results
- 🛠️ Administrative content and user management

## 🚧 Development Status

**Foundation established · Feature development ongoing**

| Component | Status |
|---|---|
| Public landing page | ✅ Implemented |
| Application routing | ✅ Implemented |
| Reusable PHP layouts | ✅ Implemented |
| Native session authentication | ✅ Implemented |
| PostgreSQL integration | ✅ Implemented |
| Database migrations and seeds | ✅ Implemented |
| Role-based authorization structure | 🟡 Foundation |
| Course enrollment | 🔜 Planned |
| Learning materials | 🔜 Planned |
| TDC practice examinations | 🔜 Planned |
| OCR document processing | 🔜 Planned |
| AI-powered assistance | 🔜 Planned |
| Content management | 🔜 Planned |

*Status reflects the initial foundation and should be updated as features are completed.*

## 🧰 Technology Stack

**Backend & Database**

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Supabase-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![Composer](https://img.shields.io/badge/Composer-Dependency%20Manager-885630?style=flat-square&logo=composer&logoColor=white)

**Frontend & UI**

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap_5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)

**Libraries & Tools**

![Lucide](https://img.shields.io/badge/Lucide-Icons-F56565?style=flat-square)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)
![SweetAlert2](https://img.shields.io/badge/SweetAlert2-Notifications-7066E0?style=flat-square)

> DAAN uses native PHP without an MVC framework, JavaScript UI framework, or Supabase Auth. Database communication is handled through PDO using the `pdo_pgsql` extension.

## ⚙️ Getting Started

### 📋 Prerequisites

Before running DAAN locally, make sure you have:

- PHP 8.3 or later
- Composer
- A Supabase PostgreSQL project
- PHP `pdo_pgsql` extension

### 1. Clone the Repository

```powershell
git clone <repository-url>
cd DAAN
```

### 2. Install Dependencies

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}

composer install
```

### 3. Configure Environment

Update your `.env` file with your Supabase PostgreSQL connection details.

Make sure your database credentials remain private and are never committed to the repository.

### 4. Initialize the Database

```powershell
composer db:check
composer db:migrate
composer db:seed
```

### 5. Run the Application

```powershell
php -S 127.0.0.1:8000 -t public public/index.php
```

Open DAAN in your browser:

🌐 `http://127.0.0.1:8000`

> 💡 **Development Note:** Set your web server document root to `public/`. The built-in PHP server is intended for local development only. Production deployments should use HTTPS and a production-grade PHP web server.

📖 For complete installation and configuration instructions, see [SETUP_GUIDE.md](docs/SETUP_GUIDE.md).

## 🗂️ Project Structure

```text
DAAN/
│
├── app/
│   ├── actions/          # Authentication request handlers
│   ├── config/           # Application and database configuration
│   ├── helpers/          # Shared application utilities
│   ├── includes/         # Reusable layout components
│   ├── middleware/       # Role-based authorization
│   ├── repositories/     # Database access layer
│   ├── services/         # Business logic and application services
│   └── views/
│       ├── public/       # Public-facing pages
│       ├── auth/         # Authentication pages
│       ├── user/         # Registered-user pages
│       └── admin/        # Administrator pages
│
├── database/
│   ├── migrations/       # PostgreSQL schema migrations
│   └── seeds/            # Initial reference data
│
├── docs/                 # Project documentation
│
└── public/
    ├── assets/           # CSS, JavaScript, and static assets
    ├── index.php         # Application front controller
    └── ...               # Route shims and public resources
```

## 🧭 Application Routes

### 🌐 Public Pages

| Route | Description |
|---|---|
| `/` | Landing page |
| `/about` | About DAAN |
| `/information` | Driver information |
| `/licensing` | Licensing guidance |
| `/courses` | Available courses |
| `/login` | User authentication |
| `/register` | Account registration |

### 👤 Registered User

| Route | Description |
|---|---|
| `/dashboard` | User dashboard |
| `/profile` | Account profile |
| `/my-courses` | Enrolled courses |
| `/learning-materials` | Educational resources |
| `/practice-exam` | Practice examinations |
| `/results` | Assessment results |

### 🛡️ Administration

| Route | Description |
|---|---|
| `/admin` | Administrative dashboard |
| `/admin/users` | User management |
| `/admin/courses` | Course management |
| `/admin/assessments` | Assessment management |
| `/admin/content` | Content management |
| `/admin/analytics` | Platform analytics |

## 🔐 Security & Access Control

DAAN follows a role-based access structure with separate registered-user and administrator experiences.

Security considerations include:

- 🔒 Public registration automatically assigns the `registered_user` role.
- 🛡️ Administrator privileges are granted only through controlled database operations.
- 🔑 Database credentials and service-role keys must never be exposed in client-side code.
- 🗄️ Database operations use PDO and prepared statements.
- 👤 Authentication relies on native PHP sessions.

For administrator account configuration and additional security instructions, refer to the setup guide.

## 🎨 Design System

DAAN uses a modular frontend design system to maintain consistency across public pages and authenticated dashboards.

- **Primary styling:** Tailwind CSS
- **Supporting framework:** Bootstrap 5
- **Icons:** Lucide Icons
- **Animations:** Custom CSS animations

Main stylesheet:

```text
public/assets/css/design-system.css
```

The stylesheet imports modular design resources covering:

- Design tokens
- Reset and base styles
- Typography
- Layout
- Components
- Utilities
- Responsive rules
- Animations

⚡ The Tailwind browser CDN is currently used as a development convenience. Production deployments should compile and self-host pinned frontend assets.

## 📚 Documentation

Explore the technical documentation in the `docs/` directory.

| Document | Description |
|---|---|
| 🏗️ [System Architecture](docs/SYSTEM_ARCHITECTURE.md) | Application architecture and structure |
| 🗄️ [Database Design](docs/DATABASE_DESIGN.md) | Database schema and relationships |
| 🗺️ [Development Roadmap](docs/DEVELOPMENT_ROADMAP.md) | Development phases and planned improvements |
| 📋 [Features](docs/FEATURES.md) | Application features and specifications |
| ⚙️ [Setup Guide](docs/SETUP_GUIDE.md) | Installation and configuration |

---

## 🌱 Our Vision

We envision a more informed and prepared generation of Filipino drivers through accessible information, structured driver education, and technology-assisted guidance.

DAAN is built around one simple idea:

**Making the journey to becoming a responsible driver easier to understand.**

---

<div align="center">

### 🚗 DAAN
**Driver Assistance and Navigation**

*Better information. Better preparation. Safer journeys.*

Made with purpose in the Philippines 🇵🇭

</div>
