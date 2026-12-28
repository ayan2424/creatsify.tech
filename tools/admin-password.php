<?php
declare(strict_types=1);

// Invoked by admin-password.sh. No HTTP route, password arguments or default password.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function stopRecovery(string $reason): never
{
    fwrite(STDERR, $reason . PHP_EOL);
    exit(1);
}

$root = dirname(__DIR__);
if (!is_file($root . '/.env')) {
    stopRecovery('Run this in the PHP site checkout containing its .env file.');
}
$command = $argv[1] ?? '';
$email = strtolower(trim($argv[2] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    stopRecovery('Specify a valid login email.');
}

try {
    require $root . '/core/App.php';
    $app = new Core\App($root);
    $db = $app->getDb();
    $admins = $db->fetchAll("SELECT id, email, role FROM users
        WHERE role IN ('super_admin', 'admin') AND status = 'active' ORDER BY id");
    if (!$admins) {
        stopRecovery('No active administrator found. This tool cannot create or reactivate accounts.');
    }
    $owner = $db->fetchOne('SELECT id FROM users WHERE LOWER(email) = :email', ['email' => $email]);
    if ($command === 'list') {
        echo "Active administrators on this PHP installation\n";
        foreach ($admins as $admin) {
            $label = preg_replace('/[[:cntrl:]]/', '', $admin['email']);
            $match = (int)($owner['id'] ?? 0) === (int)$admin['id'] ? '  [current email match]' : '';
            printf("%d  %s  %s%s\n", $admin['id'], $label, $admin['role'], $match);
        }
        exit(0);
    }

    $id = filter_var($argv[3] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $account = array_column($admins, null, 'id')[$id] ?? null;
    if (!$account || ($owner && (int)$owner['id'] !== $id)) {
        stopRecovery('Invalid admin ID or email already assigned to another account. No changes made.');
    }
    if ($command === 'check') {
        printf("Change account %d (%s) to %s and invalidate its existing sessions.\n", $id, $account['role'], $email);
        exit(0);
    }
    if ($command !== 'reset' || stream_isatty(STDIN)) {
        stopRecovery('Use bash tools/admin-password.sh LOGIN_EMAIL from a private terminal.');
    }

    $password = rtrim((string)fgets(STDIN), "\r\n");
    if (strlen(trim($password)) < 8 || strlen($password) > 72 || preg_match('/^admin[0-9]*$/D', $password)) {
        stopRecovery('Use a unique password of 8 to 72 bytes. The legacy default is blocked.');
    }
    $changed = $db->query("UPDATE users SET email = :email, password = :hash, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id AND status = 'active' AND role = :role AND email = :previous", [
        'email' => $email,
        'hash' => password_hash($password, PASSWORD_BCRYPT),
        'id' => $id,
        'role' => $account['role'],
        'previous' => $account['email'],
    ])->rowCount();
    if ($changed !== 1) {
        stopRecovery('Account changed during recovery. Check the admin list again.');
    }
    audit_log('admin_cli_password_reset', 'user', $id, 'Administrator credentials changed from the server terminal.');
    echo "Login updated for {$email}. Sign in at /admin/login.\n";
} catch (Throwable $error) {
    stopRecovery('Could not complete recovery. Check the PHP project path, database connection and email uniqueness.');
}
