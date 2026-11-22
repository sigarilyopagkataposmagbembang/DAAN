<?php
$role = $_SESSION['user']['role'] ?? 'registered_user';
$roleLinks = [
    'course_manager' => [
        ['/course-dashboard', 'Course manager', 'book-open'],
        ['/learning-materials', 'Learning materials', 'library'],
        ['/profile', 'Profile', 'user-round'],
    ],
    'driving_instructor' => [
        ['/driving-dashboard', 'Driving workspace', 'steering-wheel'],
        ['/my-courses', 'Courses', 'book-open'],
        ['/profile', 'Profile', 'user-round'],
    ],
    'mentor' => [
        ['/mentor-dashboard', 'Mentor workspace', 'handshake'],
        ['/learning-materials', 'Learning materials', 'library'],
        ['/profile', 'Profile', 'user-round'],
    ],
];
$links = $isAdmin ?? false
    ? [
        ['/admin', 'Dashboard', 'layout-dashboard'],
        ['/admin/users', 'User management', 'users'],
        ['/admin/courses', 'Course management', 'book-open'],
        ['/admin/assessments', 'Assessment management', 'clipboard-check'],
        ['/admin/content', 'Content management', 'file-text'],
        ['/admin/analytics', 'Analytics', 'chart-no-axes-column-increasing'],
    ]
    : (isset($roleLinks[$role])
        ? $roleLinks[$role]
        : [
        ['/dashboard', 'Dashboard', 'layout-dashboard'],
        ['/profile', 'Profile', 'user-round'],
        ['/my-courses', 'My courses', 'book-open'],
        ['/learning-materials', 'Learning materials', 'library'],
        ['/practice-exam', 'TDC practice exam', 'clipboard-check'],
        ['/document-scanner', 'Document scanner', 'scan-text'],
        ['/ai-assistant', 'DAAN AI assistant', 'bot'],
        ['/my-documents', 'My documents', 'folder-lock'],
        ['/results', 'Assessment results', 'chart-no-axes-column-increasing'],
    ]);
?>
<aside class="dashboard-sidebar" aria-label="<?= $isAdmin ? 'Administrator' : 'Registered user' ?> navigation">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-400"><?= $isAdmin ? 'Administration' : 'Learning space' ?></p>
    <nav class="flex flex-col gap-1">
        <?php foreach ($links as [$href, $label, $icon]): ?>
            <a href="<?= e($href) ?>" class="<?= ($currentPath ?? '') === $href ? 'dashboard-link-active' : 'dashboard-link' ?>">
                <i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
