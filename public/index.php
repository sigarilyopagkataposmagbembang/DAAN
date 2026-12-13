<?php

declare(strict_types=1);

ob_start(); // Fix: Prevent headers already sent warning

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\CourseRepository;
use Daan\Repositories\ProfileRepository;
use Daan\Repositories\LearningMaterialRepository;
use Daan\Repositories\TdcExaminationRepository;
use Daan\Repositories\DriverAssistanceRepository;
use Daan\Services\CourseService;
use Daan\Services\EmailVerificationService;
use Daan\Services\ProfileService;
use Daan\Services\LearningMaterialService;
use Daan\Services\TdcExaminationService;
use Daan\Services\DocumentOcrService;

require dirname(__DIR__) . '/app/bootstrap.php';
require_once DAAN_ROOT . '/app/actions/register.php';
require_once DAAN_ROOT . '/app/actions/login.php';
require_once DAAN_ROOT . '/app/actions/logout.php';
require_once DAAN_ROOT . '/app/actions/profile.php';
require_once DAAN_ROOT . '/app/actions/courses.php';
require_once DAAN_ROOT . '/app/actions/learning_materials.php';
require_once DAAN_ROOT . '/app/actions/tdc_examination.php';
require_once DAAN_ROOT . '/app/actions/driver_assistance.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = '/' . trim($path, '/');
if ($path === '//') {
    $path = '/';
}
if (str_ends_with($path, '/index.php')) {
    $path = substr($path, 0, -10) ?: '/';
    $path = '/' . trim($path, '/');
}

// PHP's built-in development server may send static asset requests through
// this router. Serve files explicitly beneath public/ so local CSS and JS work.
if (
    in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true)
    && str_starts_with($path, '/assets/')
) {
    $publicRoot = realpath(__DIR__);
    $assetPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($path, '/'));
    if (
        $publicRoot !== false
        && $assetPath !== false
        && str_starts_with($assetPath, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($assetPath)
    ) {
        $mimeTypes = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'text/javascript; charset=utf-8',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
        ];
        $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
        header('Cache-Control: no-cache');
        header('Content-Length: ' . (string) filesize($assetPath));
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            readfile($assetPath);
        }
        exit;
    }
}

$publicPages = [
    '/about' => [
        'title' => 'About DAAN',
        'description' => 'DAAN brings driver-related information and education into a clear, accessible starting point.',
        'sectionHeading' => 'Independent driver assistance',
        'sectionCopy' => 'DAAN is being prepared as an independent platform for driving information, licensing guidance, and driver education. It is not affiliated with or a replacement for the official LTMS.',
    ],
    '/information' => [
        'title' => 'Driving Information',
        'description' => 'Explore future resources about safe driving, traffic regulations, and useful driver education.',
        'sectionHeading' => 'Information with clear sources',
        'sectionCopy' => 'This section is ready for curated articles that cite official and authoritative sources. Verify time-sensitive requirements with the relevant government office.',
    ],
    '/licensing' => [
        'title' => 'Licensing Requirements',
        'description' => 'Find a future organized guide to driver licensing requirements and driver classifications.',
        'sectionHeading' => 'Licensing guidance',
        'sectionCopy' => 'Requirements may change. DAAN will provide clearly sourced summaries and links; always confirm the latest steps with the official Land Transportation Office.',
        'disclaimer' => 'DAAN is an independent information platform and does not issue licenses or process official applications.',
    ],
    '/courses' => [
        'title' => 'Driving Courses',
        'description' => 'Explore the foundation for driving courses and future learning materials.',
        'sectionHeading' => 'Courses are being prepared',
        'sectionCopy' => 'Course catalog, enrollment, and learning modules are planned features. Guest visitors can browse public information but cannot enroll.',
    ],
];

$registeredPages = [
    '/dashboard' => ['Dashboard', 'Your learning overview and account shortcuts.'],
    '/profile' => ['Profile', 'Manage your account and driver classification.'],
    '/my-courses' => ['My Courses', 'Browse courses, manage enrollments, and continue learning.'],
    '/learning-materials' => ['Learning Materials', 'Explore educational resources to help you become a knowledgeable and responsible driver.'],
    '/practice-exam' => ['TDC Practice Examination', 'Prepare for practice assessments when this module is enabled.'],
    '/document-scanner' => ['Document Scanner', 'Upload and review LTO-related documents with secure OCR processing.'],
    '/ai-assistant' => ['DAAN AI Assistant', 'Ask driving, licensing, vehicle, and road-safety questions.'],
    '/my-documents' => ['My Documents', 'Review and manage your privately stored processed documents.'],
    '/results' => ['Assessment Results', 'Review submitted practice assessment results.'],
];

$adminPages = [
    '/admin' => ['Dashboard', 'A high-level workspace for platform administration.'],
    '/admin/users' => ['User Management', 'Manage registered platform accounts.'],
    '/admin/courses' => ['Course Management', 'Prepare and maintain driving courses.'],
    '/admin/assessments' => ['Assessment Management', 'Manage TDC assessments, questions, and answer choices.'],
    '/admin/content' => ['Content Management', 'Maintain platform information and knowledge-base content.'],
    '/admin/analytics' => ['Analytics', 'A future home for platform activity and learning reports.'],
];

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    switch ($path) {
        case '/register':
            handle_registration();
            break;
        case '/login':
            handle_login();
            break;
        case '/logout':
            handle_logout();
            break;
        case '/profile':
            handle_profile_action();
            break;
        case '/verify-email':
            handle_email_verification();
            break;
        case '/courses/enroll':
            handle_course_enrollment();
            break;
        case '/lessons/complete':
            handle_lesson_completion();
            break;
        case '/learning-materials/action':
            handle_learning_material_action();
            break;
        case '/practice-exam/start':
            handle_tdc_start();
            break;
        case '/practice-exam/answer':
            handle_tdc_answer();
            break;
        case '/practice-exam/submit':
            handle_tdc_submit();
            break;
        case '/documents/upload':
            handle_document_upload();
            break;
        case '/documents/confirm':
            handle_document_confirm();
            break;
        case '/documents/delete':
            handle_document_delete();
            break;
        case '/ai-assistant/message':
            handle_ai_message();
            break;
        case '/ai-assistant/clear':
            handle_ai_clear();
            break;
        default:
            http_response_code(404);
            echo 'Page not found.';
            exit;
    }
    exit;
}

if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    echo 'Method not allowed.';
    exit;
}

try {
    if (in_array($path, ['/course-dashboard', '/driving-dashboard', '/mentor-dashboard'], true)) {
        $requiredRoles = [
            '/course-dashboard' => ['course_manager'],
            '/driving-dashboard' => ['driving_instructor'],
            '/mentor-dashboard' => ['mentor'],
        ];
        AuthMiddleware::requireAnyRole($requiredRoles[$path]);
        $roleUser = $_SESSION['user'] ?? null;
        $roleTitles = [
            '/course-dashboard' => ['Course Manager Workspace', 'Prepare courses, modules, and learning resources.'],
            '/driving-dashboard' => ['Driving Instructor Workspace', 'Coordinate learner sessions and practical driving activities.'],
            '/mentor-dashboard' => ['Mentor Workspace', 'Support learner progress and guidance.'],
        ];
        [$title, $description] = $roleTitles[$path];
        $currentPath = $path;
        $roleDashboardData = is_array($roleUser) ? $roleUser : [];
        $contentView = DAAN_ROOT . '/app/views/dashboard/role_workspace.php';
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/documents/view') {
        AuthMiddleware::requireRegisteredUser();
        $documentUser = $_SESSION['user'] ?? null;
        if (!is_array($documentUser) || !is_string($documentUser['id'] ?? null)) {
            redirect('/login');
        }
        $documentId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
        $repository = new DriverAssistanceRepository(database_connection());
        $document = $repository->findDocument($documentUser['id'], $documentId);
        $fields = $document !== null
            ? $repository->findExtractedFields($documentId, $documentUser['id'])
            : [];
        $title = $document !== null ? 'Document results' : 'Document unavailable';
        $description = 'Review OCR-extracted information and confirm it before saving.';
        $currentPath = '/my-documents';
        $contentView = DAAN_ROOT . '/app/views/driver_assistance/document_view.php';
        if ($document === null) {
            http_response_code(404);
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/documents/file') {
        AuthMiddleware::requireRegisteredUser();
        $documentUser = $_SESSION['user'] ?? null;
        if (!is_array($documentUser) || !is_string($documentUser['id'] ?? null)) {
            redirect('/login');
        }
        $documentId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
        $repository = new DriverAssistanceRepository(database_connection());
        $document = $repository->findDocument($documentUser['id'], $documentId);
        if ($document === null || ($document['storage_key'] ?? '') === '') {
            http_response_code(404);
            echo 'Document not found.';
            exit;
        }
        $storageRoot = realpath(DAAN_ROOT . '/storage/uploads/private');
        $filePath = realpath(DAAN_ROOT . '/storage/uploads/private/' . str_replace('/', DIRECTORY_SEPARATOR, (string) $document['storage_key']));
        if (
            $storageRoot === false
            || $filePath === false
            || !str_starts_with($filePath, $storageRoot . DIRECTORY_SEPARATOR)
            || !is_file($filePath)
        ) {
            http_response_code(404);
            echo 'Document file not found.';
            exit;
        }
        header('Content-Type: ' . (string) $document['mime_type']);
        header('Content-Length: ' . (string) filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline');
        readfile($filePath);
        exit;
    }

    if ($path === '/practice-exam/take') {
        AuthMiddleware::requireRegisteredUser();
        $examUser = $_SESSION['user'] ?? null;
        if (!is_array($examUser) || !is_string($examUser['id'] ?? null)) {
            redirect('/login');
        }
        $attemptId = is_string($_GET['attempt'] ?? null) ? $_GET['attempt'] : '';
        $examData = (new TdcExaminationService(
            new TdcExaminationRepository(database_connection())
        ))->examination($examUser['id'], $attemptId, $_GET['lang'] ?? null);
        if ($examData === null) {
            http_response_code(404);
        } elseif (isset($examData['attempt']) && isset($examData['questions'])) {
            $title = 'Practice examination';
            $description = 'Complete the timed practice examination.';
            $currentPath = '/practice-exam';
            $contentView = DAAN_ROOT . '/app/views/assessments/take.php';
        } else {
            $title = 'Examination results';
            $description = 'Review your examination performance.';
            $currentPath = '/results';
            $examData['language'] = $_GET['lang'] ?? ($examData['attempt']['language'] ?? 'en');
            $contentView = DAAN_ROOT . '/app/views/assessments/results.php';
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/practice-exam/results') {
        AuthMiddleware::requireRegisteredUser();
        $examUser = $_SESSION['user'] ?? null;
        if (!is_array($examUser) || !is_string($examUser['id'] ?? null)) {
            redirect('/login');
        }
        $attemptId = is_string($_GET['attempt'] ?? null) ? $_GET['attempt'] : '';
        $examData = (new TdcExaminationService(
            new TdcExaminationRepository(database_connection())
        ))->result($examUser['id'], $attemptId, $_GET['lang'] ?? null);
        $title = 'Examination results';
        $description = 'Review your submitted examination.';
        $currentPath = '/results';
        $contentView = DAAN_ROOT . '/app/views/assessments/results.php';
        if ($examData === null) {
            http_response_code(404);
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/learning-material/view') {
        AuthMiddleware::requireRegisteredUser();
        $materialUser = $_SESSION['user'] ?? null;
        if (!is_array($materialUser) || !is_string($materialUser['id'] ?? null)) {
            redirect('/login');
        }
        $materialData = (new LearningMaterialService(
            new LearningMaterialRepository(database_connection())
        ))->material($materialUser['id'], $_GET['slug'] ?? null);
        $title = $materialData !== null ? $materialData['material']['title'] : 'Learning material unavailable';
        $description = $materialData !== null
            ? $materialData['material']['description']
            : 'This learning material could not be found.';
        $currentPath = '/learning-materials';
        $contentView = DAAN_ROOT . '/app/views/learning_materials/view.php';
        if ($materialData === null) {
            http_response_code(404);
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/course' || $path === '/learn') {
        AuthMiddleware::requireRegisteredUser();
        $courseUser = $_SESSION['user'] ?? null;
        if (!is_array($courseUser) || !is_string($courseUser['id'] ?? null)) {
            redirect('/login');
        }

        $courseService = new CourseService(new CourseRepository(database_connection()));
        $currentPath = '/my-courses';
        if ($path === '/course') {
            $title = 'Course details';
            $description = 'Review course information and enrollment availability.';
            $courseDetail = $courseService->courseDetails($courseUser['id'], $_GET['slug'] ?? null);
            $contentView = $courseDetail === null
                ? DAAN_ROOT . '/app/views/courses/not_available.php'
                : DAAN_ROOT . '/app/views/courses/details.php';
        } else {
            $title = 'Learning space';
            $description = 'Continue your course lessons and track your progress.';
            try {
                $learningSpace = $courseService->learningSpace($courseUser['id'], $_GET['lesson'] ?? null);
            } catch (InvalidArgumentException) {
                $learningSpace = null;
            }
            $contentView = $learningSpace === null
                ? DAAN_ROOT . '/app/views/courses/not_available.php'
                : DAAN_ROOT . '/app/views/courses/learning.php';
            if ($learningSpace === null) {
                $title = 'Lesson unavailable';
                $description = 'This lesson is unavailable or your course enrollment is no longer active.';
            }
        }
        if ($contentView === DAAN_ROOT . '/app/views/courses/not_available.php') {
            http_response_code(404);
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if ($path === '/logout') {
        redirect('/login');
    }

    if ($path === '/verify-email') {
        $title = 'Verify email address';
        $verificationToken = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        require DAAN_ROOT . '/app/includes/header.php';
        require DAAN_ROOT . '/app/views/auth/verify_email.php';
        require DAAN_ROOT . '/app/includes/footer.php';
        exit;
    }

    if (isset($publicPages[$path])) {
        $page = $publicPages[$path];
        $title = $page['title'];
        $description = $page['description'];
        $sectionHeading = $page['sectionHeading'];
        $sectionCopy = $page['sectionCopy'];
        $disclaimer = $page['disclaimer'] ?? null;
        require DAAN_ROOT . '/app/includes/header.php';
        require DAAN_ROOT . '/app/views/pages/public_section.php';
        require DAAN_ROOT . '/app/includes/footer.php';
        exit;
    }

    if ($path === '/') {
        $title = 'Driver Assistance and Navigation';
        require DAAN_ROOT . '/app/includes/header.php';
        require DAAN_ROOT . '/app/views/pages/landing.php';
        require DAAN_ROOT . '/app/includes/footer.php';
        exit;
    }

    if ($path === '/login' || $path === '/register') {
        $title = $path === '/login' ? 'Sign in' : 'Create account';
        if (isset($_SESSION['user'])) {
            $roleRedirects = [
                'administrator' => '/admin',
                'course_manager' => '/course-dashboard',
                'driving_instructor' => '/driving-dashboard',
                'mentor' => '/mentor-dashboard',
                'registered_user' => '/dashboard',
            ];
            $role = $_SESSION['user']['role'] ?? 'registered_user';
            redirect($roleRedirects[$role] ?? '/dashboard');
        }
        require DAAN_ROOT . '/app/includes/header.php';
        require DAAN_ROOT . ($path === '/login' ? '/app/views/auth/login.php' : '/app/views/auth/register.php');
        require DAAN_ROOT . '/app/includes/footer.php';
        exit;
    }

    if (isset($registeredPages[$path])) {
        $roleAccess = [
            '/dashboard' => ['registered_user'],
            '/profile' => ['registered_user', 'course_manager', 'driving_instructor', 'mentor'],
            '/my-courses' => ['registered_user', 'course_manager', 'driving_instructor'],
            '/learning-materials' => ['registered_user', 'course_manager', 'driving_instructor', 'mentor'],
            '/practice-exam' => ['registered_user', 'mentor'],
            '/results' => ['registered_user', 'mentor'],
        ];
        // Admin routes
    if ($path === '/admin') {
        AuthMiddleware::requireAdministrator();
        $title = 'Admin Dashboard';
        $description = 'Platform administration workspace';
        $contentView = DAAN_ROOT . '/app/views/admin/content.php';
        require DAAN_ROOT . '/app/includes/admin_layout.php';
        exit;
    }

    if ($path === '/admin/users') {
        AuthMiddleware::requireAdministrator();
        $repo = new \Daan\Repositories\UserRepository(database_connection());
        $users = $repo->findAll();
        $title = 'User Management';
        $description = 'Review and manage registered accounts';
        if (!is_array($users)) {
            $users = [];
        }
        $currentPath = '/admin/users';
        $contentView = DAAN_ROOT . '/app/views/admin/content.php';
        require DAAN_ROOT . '/app/includes/admin_layout.php';
        exit;
    }

    if ($path === '/admin/users/create') {
        AuthMiddleware::requireAdministrator();
        $title = 'Create User';
        $description = 'Create a new registered account';
        $currentPath = '/admin/users/create';
        $contentView = DAAN_ROOT . '/app/views/admin/create_user.php';
        require DAAN_ROOT . '/app/includes/admin_layout.php';
        exit;
    }

    AuthMiddleware::requireAnyRole($roleAccess[$path] ?? ['registered_user']);
        [$title, $description] = $registeredPages[$path];
        $currentPath = $path;
        if ($path === '/my-courses') {
            $courseUser = $_SESSION['user'] ?? null;
            if (!is_array($courseUser) || !is_string($courseUser['id'] ?? null)) {
                redirect('/login');
            }
            $coursesData = (new CourseService(
                new CourseRepository(database_connection())
            ))->myCourses($courseUser['id'], $_GET);
            $contentView = DAAN_ROOT . '/app/views/courses/index.php';
        } elseif ($path === '/learning-materials') {
            $materialUser = $_SESSION['user'] ?? null;
            if (!is_array($materialUser) || !is_string($materialUser['id'] ?? null)) {
                redirect('/login');
            }
            $learningMaterialsData = (new LearningMaterialService(
                new LearningMaterialRepository(database_connection())
            ))->dashboard($materialUser['id'], $_GET);
            $contentView = DAAN_ROOT . '/app/views/learning_materials/index.php';
        } elseif ($path === '/document-scanner') {
            $documentUser = $_SESSION['user'] ?? null;
            if (!is_array($documentUser) || !is_string($documentUser['id'] ?? null)) {
                redirect('/login');
            }
            $repository = new DriverAssistanceRepository(database_connection());
            $documentList = $repository->findDocuments($documentUser['id']);
            $contentView = DAAN_ROOT . '/app/views/driver_assistance/scanner.php';
        } elseif ($path === '/my-documents') {
            $documentUser = $_SESSION['user'] ?? null;
            if (!is_array($documentUser) || !is_string($documentUser['id'] ?? null)) {
                redirect('/login');
            }
            $repository = new DriverAssistanceRepository(database_connection());
            $documentList = $repository->findDocuments($documentUser['id']);
            $contentView = DAAN_ROOT . '/app/views/driver_assistance/history.php';
        } elseif ($path === '/ai-assistant') {
            $assistantUser = $_SESSION['user'] ?? null;
            if (!is_array($assistantUser) || !is_string($assistantUser['id'] ?? null)) {
                redirect('/login');
            }
            $repository = new DriverAssistanceRepository(database_connection());
            $conversationId = is_string($_GET['conversation'] ?? null) ? $_GET['conversation'] : '';
            $conversation = $conversationId !== ''
                ? $repository->findConversation($assistantUser['id'], $conversationId)
                : null;
            $conversationMessages = $conversation !== null
                ? $repository->findMessages((string) $conversation['id'], $assistantUser['id'])
                : [];
            $conversationList = $repository->listConversations($assistantUser['id']);
            $knowledgeSources = $repository->allKnowledgeSources();
            $contentView = DAAN_ROOT . '/app/views/driver_assistance/assistant.php';
        } elseif ($path === '/practice-exam') {
            $examUser = $_SESSION['user'] ?? null;
            if (!is_array($examUser) || !is_string($examUser['id'] ?? null)) {
                redirect('/login');
            }
            $examData = (new TdcExaminationService(
                new TdcExaminationRepository(database_connection())
            ))->dashboard($examUser['id'], $_GET['lang'] ?? null);
            $contentView = DAAN_ROOT . '/app/views/assessments/index.php';
        } elseif ($path === '/results') {
            $examUser = $_SESSION['user'] ?? null;
            if (!is_array($examUser) || !is_string($examUser['id'] ?? null)) {
                redirect('/login');
            }
            $examData = (new TdcExaminationService(
                new TdcExaminationRepository(database_connection())
            ))->dashboard($examUser['id'], $_GET['lang'] ?? null);
            $contentView = DAAN_ROOT . '/app/views/assessments/history.php';
        } elseif ($path === '/profile') {
            $profileUser = $_SESSION['user'] ?? null;
            if (!is_array($profileUser) || !is_string($profileUser['id'] ?? null)) {
                redirect('/login');
            }
            $profileData = (new ProfileService(
                new ProfileRepository(database_connection()),
                new EmailVerificationService(),
                $appConfig['url']
            ))->pageData($profileUser['id']);
            $contentView = DAAN_ROOT . '/app/views/profile/show.php';
        } else {
            $contentView = DAAN_ROOT . '/app/views/dashboard/content.php';
        }
        require DAAN_ROOT . '/app/includes/dashboard_layout.php';
        exit;
    }

    if (isset($adminPages[$path])) {
        AuthMiddleware::requireRole('administrator');
        [$title, $description] = $adminPages[$path];
        $currentPath = $path;
        $isAdmin = true;
        $contentView = DAAN_ROOT . '/app/views/admin/content.php';
        require DAAN_ROOT . '/app/includes/admin_layout.php';
        exit;
    }

    http_response_code(404);
    $title = 'Page not found';
    $description = 'The page you requested could not be found.';
    require DAAN_ROOT . '/app/includes/header.php';
    echo '<section class="mx-auto max-w-3xl px-4 py-16"><h1 class="text-3xl font-semibold text-daan-ink">Page not found</h1><p class="mt-3 text-slate-600">Return to the <a class="text-daan-blue" href="/">DAAN home page</a>.</p></section>';
    require DAAN_ROOT . '/app/includes/footer.php';
} catch (Throwable $exception) {
    error_log('DAAN request failed: ' . $exception->getMessage());
    http_response_code(500);
    if (($appConfig['debug'] ?? false) === true && ($appConfig['environment'] ?? '') === 'development') {
        echo 'A server error occurred. Check the application log for details.';
    } else {
        echo 'Something went wrong. Please try again later.';
    }
}
