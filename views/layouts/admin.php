<?php
/** @var Core\View $this */
$user = auth() ?? ['name' => 'Admin User', 'email' => 'admin@creatsify.tech', 'role' => 'admin'];
$currentPath = request()->getPath();
$topbarUnreadInquiries = 0;
$topbarUnreadNotifs = 0;
$topbarTotalAlerts = 0;
$topbarUnreadInquiriesList = [];
$topbarRecentNotifs = [];

try {
    $topbarUnreadInquiries = (int)\App\Models\Inquiry::countByStatus('new');
    $topbarUnreadNotifs = (int)\App\Models\Notification::countUnread();
    $topbarTotalAlerts = $topbarUnreadInquiries + $topbarUnreadNotifs;
    $topbarUnreadInquiriesList = db()->fetchAll("SELECT * FROM `inquiries` WHERE archived_at IS NULL AND `status` = 'new' ORDER BY `id` DESC LIMIT 4");
    $topbarRecentNotifs = \App\Models\Notification::unread(4);
    if (empty($topbarRecentNotifs)) {
        $topbarRecentNotifs = \App\Models\Notification::all(4);
    }
} catch (\Throwable $e) { error_log('[admin layout] ' . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($meta_title ?? 'Creatsify Admin Desk') ?></title>
    <link rel="icon" href="<?= url('/favicon.ico') ?>" sizes="32x32">
    <link rel="icon" href="<?= url('/favicon.svg') ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= url('/apple-touch-icon.png') ?>">
    <meta name="theme-color" content="#090A0C">
    <link rel="preload" href="<?= asset('fonts/sora-400.woff2') ?>" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="<?= asset_v('css/admin.css') ?>">

    <link rel="stylesheet" href="<?= asset_v('css/desk.css') ?>">
    <script src="<?= asset_v('js/desk-controls.js') ?>" defer></script>
    <script>
        (function() {
            try {
                var t = localStorage.getItem('creatsify-admin-theme') || 'dark';
                document.documentElement.dataset.theme = t;
                if (localStorage.getItem('creatsify-admin-sidebar-collapsed') === 'true' && window.innerWidth > 1024) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch(e) {}
        })();
    </script>
</head>
<body class="adm-app-shell">
    <?php $this->partial('partials/admin/sidebar', compact('currentPath', 'user')); ?>
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>

    <div class="admin-main">
        <?php $this->partial('partials/admin/topbar', compact('topbarTotalAlerts', 'topbarUnreadInquiriesList', 'topbarRecentNotifs')); ?>
        <main class="admin-content">
            <?php $this->partial('partials/admin/alerts'); ?>
            <?= $content ?>
        </main>
    </div>

    <!-- Background Live Desk Audio Chime -->
    <audio id="adminDeskChime" preload="auto">
        <source src="data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YU..." type="audio/wav">
    </audio>

    <script src="<?= asset_v('js/desk.js') ?>" data-admin-base="<?= e(url('/admin')) ?>" defer></script>
    <script src="<?= asset_v('js/admin-a11y.js') ?>" defer></script>
</body>
</html>
