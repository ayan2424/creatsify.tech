<?php
$canShowDemo = env('DEMO_MODE', false) === true
    || in_array(env('APP_ENV', ''), ['development', 'local'], true)
    || env('APP_DEBUG', false) === true;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in | Creatsify Studio</title>
    <link rel="icon" href="<?= asset_v('brand/creatsify-icon.svg') ?>">
    <link rel="stylesheet" href="<?= asset_v('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= asset_v('css/desk.css') ?>">
    <script src="<?= asset_v('js/desk-controls.js') ?>" defer></script>
    <script>
        try {
            const theme = localStorage.getItem('creatsify-admin-theme');
            if (theme === 'light' || (!theme && matchMedia('(prefers-color-scheme: light)').matches)) {
                document.documentElement.dataset.theme = 'light';
            }
        } catch {}
    </script>
</head>
<body class="desk-login">
    <main class="login-layout">
        <div class="login-art">
            <a href="<?= url('/') ?>"><img src="<?= asset_v('brand/creatsify-logo-dark.svg') ?>" alt="Creatsify" width="165"></a>
            <img class="login-mascot" alt="" src="<?= url('/fluffy/poster-wave.webp?v=7.1') ?>">
            <span>Studio desk</span>
        </div>
        <div class="login-panel">
            <a class="desk-link" href="<?= url('/') ?>">← Back to website</a>
            <h1>Welcome back</h1>
            <p>Sign in to your Creatsify workspace.</p>
            <?php $this->partial('partials/admin/alerts'); ?>
            <form action="<?= url('/admin/login') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Email or username</label>
                    <input type="text" id="email" name="email" class="form-control"
                           autocomplete="username" autocapitalize="none" spellcheck="false" required>
                </div>
                <?php $this->partial('partials/admin/password', [
                    'passwordLabel' => 'Password', 'signIn' => true, 'optional' => false,
                ]); ?>
                <button type="submit" class="btn btn-primary">Sign in</button>
            </form>
            <?php if ($canShowDemo): ?>
                <a href="<?= url('/admin/demo-login') ?>" class="btn btn-secondary">Explore the demo</a>
            <?php endif; ?>
            <p class="access-note">Need an account? Ask your studio administrator.</p>
        </div>
    </main>
</body>
</html>
