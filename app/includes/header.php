<?php
/** @var string $title */
$pageTitle = isset($title) ? $title . ' | DAAN' : 'DAAN | Driver Assistance and Navigation';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142d4e">
    <title><?= e($pageTitle) ?></title>
    <style type="text/tailwindcss">
        @theme inline {
            --color-daan-ink: var(--daan-primary-navy);
            --color-daan-blue: var(--daan-primary-blue);
            --color-daan-teal: var(--daan-success);
            --color-daan-canvas: var(--daan-background);
            --color-daan-muted: var(--daan-text-secondary);
            --color-daan-light-blue: var(--daan-light-blue);
            --color-daan-success: var(--daan-success);
            --color-daan-warning: var(--daan-warning);
            --color-daan-danger: var(--daan-danger);
            --color-daan-surface: var(--daan-surface);
            --color-daan-text-primary: var(--daan-text-primary);
            --color-daan-text-secondary: var(--daan-text-secondary);
            --font-sans: var(--daan-font-family);
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/design-system.css">
    <?php if (($path ?? '') === '/'): ?>
        <link rel="stylesheet" href="/assets/css/landing.css">
    <?php endif; ?>
</head>
<body class="daan-app min-h-screen bg-daan-canvas font-sans text-daan-text-primary antialiased">
<?php require DAAN_ROOT . '/app/includes/navbar.php'; ?>
<main id="main-content" class="daan-main daan-page-enter">
<?php
$notice = consume_flash();
if ($notice !== null):
?>
    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8" role="status">
        <div class="daan-alert <?= ($notice['type'] ?? '') === 'success' ? 'daan-alert-success' : 'daan-alert-error' ?>">
            <?= e($notice['message'] ?? '') ?>
        </div>
    </div>
<?php endif; ?>
