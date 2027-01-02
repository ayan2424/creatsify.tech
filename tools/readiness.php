<?php
declare(strict_types=1);
use App\Helpers\MessageChannel;
use App\Models\{BackupVault,StudioJobs};

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root.'/core/App.php';
new Core\App($root);

// Report capabilities only. Never print credential values or trigger provider traffic.
$required = [
    'PHP 8.4 or newer'=>PHP_VERSION_ID >= 80400,
    'Database driver'=>extension_loaded('pdo_mysql'),
    'Storage writable'=>is_writable($root.'/storage'),
    'Next production build'=>is_file($root.'/frontend/.next/BUILD_ID'),
    'Staff demo disabled'=>!env('DEMO_MODE',false),
];
$optional = [
    'Encrypted backup storage'=>BackupVault::ready(),
    'Report libraries'=>is_file(__DIR__.'/exports/vendor/autoload.php'),
    'XLSX and PDF extensions'=>!array_diff(['gd','zip','mbstring','xmlreader','dom'],get_loaded_extensions()),
    'Gumroad verification'=>env('GUMROAD_ACCESS_TOKEN') && env('GUMROAD_SELLER_ID'),
    'Turnstile server key'=>(bool)env('TURNSTILE_SECRET'),
    'Authenticator key'=>(bool)env('DESK_MFA_KEY'),
];
try {
    $required['Database reachable'] = (int)db()->fetchValue('SELECT 1') === 1;
    $optional['SMTP configured'] = !in_array(setting('smtp_host',''),['','localhost'],true);
    $optional['SMS configured'] = MessageChannel::ready('sms');
    $optional['WhatsApp configured'] = MessageChannel::ready('whatsapp');
    $optional['Discovery links enabled and ready'] = \App\Models\Discovery::ready();
    $optional['Newsletter configured'] = StudioJobs::ready();
} catch (Throwable) {
    $required['Database and settings readable'] = false;
}
try {
    $age = db()->fetchValue('SELECT TIMESTAMPDIFF(SECOND,heartbeat,UTC_TIMESTAMP()) FROM studio_worker WHERE id=1');
    $optional['Studio heartbeat within five minutes'] = is_numeric($age) && $age >= 0 && $age <= 300;
} catch (Throwable) {
    $optional['Studio heartbeat within five minutes'] = false;
}
foreach ($required as $label=>$ok) echo ($ok ? 'PASS' : 'FAIL')." $label\n";
foreach ($optional as $label=>$ok) echo ($ok ? 'READY' : 'CHECK')." $label\n";
exit(in_array(false,$required,true) ? 1 : 0);
