<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($status . ' — ' . $title) ?> | Creatsify</title>
    <link rel="icon" href="<?= e(url('/favicon.svg')) ?>">
    <style>
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:#090f20; color:white; font:1rem/1.6 system-ui,sans-serif; }
        main { padding:2rem; max-width:32rem; text-align:center; }
        h1 { font-size:clamp(2rem,5vw,3rem); line-height:1.1; letter-spacing:-.04em; }
        p { color:#c7d4ed; }
        a { display:inline-block; margin-top:1rem; border-radius:2rem; padding:.75rem 1.4rem; background:#8beaff; color:#09152c; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <main>
        <img src="<?= e(url('/assets/brand/creatsify-logo-dark.svg')) ?>" width="156" alt="Creatsify">
        <h1><?= e($status . ' — ' . $title) ?></h1>
        <?= $content ?>
    </main>
</body>
</html>
