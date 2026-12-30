<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || getenv('CREATSIFY_LOCAL_TEST') !== '1') exit(1);
chdir(dirname(__DIR__));
require 'core/Database.php';
function env(string $key, mixed $default = null): mixed {
    static $local;
    $local ??= parse_ini_file('.env', false, INI_SCANNER_RAW);
    return $local[$key] ?? $default;
}
function db(): Core\Database {
    static $db;
    $config = require 'config/database.php';
    if (!in_array($config['host'], ['localhost','127.0.0.1'], true)) throw new RuntimeException('Local tests only');
    return $db ??= new Core\Database($config);
}
function check(bool $ok, string $description): void {
    if (!$ok) throw new RuntimeException($description);
    echo "PASS $description\n";
}

spl_autoload_register(static function(string $class): void {
    if (!str_starts_with($class,'App\\')) return;
    $file='app/'.str_replace('\\','/',substr($class,4)).'.php';
    if (is_file($file)) require_once $file;
});
