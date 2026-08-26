<?php
require_once __DIR__ . '/functions.php';

$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$nav = $nav ?? 'home';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(app_url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 32 32" fill="none">
                    <rect width="32" height="32" rx="8" fill="#E9B44C"/>
                    <path d="M6 20h8l3-8h9" stroke="#0D1B2A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="11" cy="23.5" r="1.8" fill="#0D1B2A"/>
                    <circle cx="23" cy="23.5" r="1.8" fill="#0D1B2A"/>
                    <path d="M6 16h5" stroke="#0D1B2A" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e(APP_NAME) ?></strong>
                <small><?= e(APP_TAGLINE) ?></small>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>
        <nav class="site-nav" data-nav>
            <a href="<?= e(app_url('index.php')) ?>" class="<?= $nav === 'home' ? 'is-active' : '' ?>">Home</a>
            <a href="<?= e(app_url('create_order.php')) ?>" class="<?= $nav === 'create' ? 'is-active' : '' ?>">New delivery</a>
            <a href="<?= e(app_url('track.php')) ?>" class="<?= $nav === 'track' ? 'is-active' : '' ?>">Track package</a>
            <?php if ($user): ?>
                <a href="<?= e(app_url('dashboard.php')) ?>" class="<?= $nav === 'dashboard' ? 'is-active' : '' ?>">Dispatch</a>
                <a href="<?= e(app_url('drivers.php')) ?>" class="<?= $nav === 'drivers' ? 'is-active' : '' ?>">Drivers</a>
                <span class="nav-user"><?= e($user['full_name']) ?></span>
                <a class="btn btn-ghost btn-sm" href="<?= e(app_url('logout.php')) ?>">Sign out</a>
            <?php else: ?>
                <a class="btn btn-gold btn-sm" href="<?= e(app_url('login.php')) ?>">Staff login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php $flash = take_flash(); if ($flash): ?>
    <div class="container">
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>
