<?php
declare(strict_types=1);
use App\Models\BackupVault;
use App\Models\OffsiteBackup;

if (PHP_SAPI!=='cli' || getenv('CREATSIFY_LOCAL_TEST')!=='1' || !getenv('MYSQL_UNIX_PORT')) exit(1);
require dirname(__DIR__,2).'/core/Database.php';

// Only create random schemas on a local test socket. Never read the site .env or its uploads.
function db(): Core\Database {
    static $db;
    return $db ??= new Core\Database(['host'=>'localhost','database'=>'information_schema','username'=>getenv('USER')]);
}
function env(string $key, mixed $default=null): mixed { return $_ENV[$key] ?? $default; }
function verify(bool $ok,string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo "PASS $message\n";
}
umask(0077);
$socket=realpath(getenv('MYSQL_UNIX_PORT'));
if (!$socket || realpath(ini_get('pdo_mysql.default_socket'))!==$socket) throw new RuntimeException('Set pdo_mysql.default_socket to MYSQL_UNIX_PORT');
$uuid=bin2hex(random_bytes(8));
$dir=sys_get_temp_dir()."/studio-test-$uuid";
$created=[];
if (!mkdir($dir,0700)) throw new RuntimeException('Temporary directory unavailable.');
try {
    foreach (['site/app/Models','site/public/uploads','site/public/assets/uploads','vault','bin'] as $folder) mkdir("$dir/$folder",0700,true);
    foreach (['BackupVault','OffsiteBackup'] as $class) {
        $path="app/Models/$class.php";
        copy(dirname(__DIR__,2)."/$path","$dir/site/$path");
        require "$dir/site/$path";
    }
    $source="fixture_$uuid";
    $target="restore_$uuid";
    $pdo=db()->getPdo();
    foreach ([$source,$target] as $name) {
        $pdo->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
        $created[]=$name;
    }
    $pdo->exec("USE $source");
    $pdo->exec('CREATE TABLE studio_worker(id INT PRIMARY KEY, keep_count INT)');
    $pdo->exec('INSERT INTO studio_worker VALUES (1,2)');
    $pdo->exec('CREATE TABLE records(id INT PRIMARY KEY, amount DECIMAL(12,2), note TEXT, bytes MEDIUMBLOB, extra INT)');
    db()->query('INSERT INTO records VALUES (?,?,?,?,NULL)',[47,'204.59',"علامت ' & \n",random_bytes(150000)]);
    $original=db()->fetchOne('SELECT * FROM records');
    $data=random_bytes(160000);
    file_put_contents("$dir/site/public/uploads/demo.bin",$data);
    file_put_contents("$dir/site/public/assets/uploads/readme.txt",'archive test');
    $_ENV['BACKUP_DIR']="$dir/vault";
    $_ENV['BACKUP_KEY_FILE']="$dir/key";
    $secret=base64_encode(random_bytes(32));
    file_put_contents("$dir/key",$secret);
    chmod("$dir/key",0644);
    verify(!BackupVault::ready(),'Refuse a world-readable key');
    chmod("$dir/key",0600);
    clearstatcache();
    verify(BackupVault::ready(),'Accept a separate private key');
    $_ENV['BACKUP_S3_URI']='s3://fixture-bucket/studio';
    // Use a private, isolated executable search path. No network or credentials.
    putenv("PATH=$dir/bin");
    file_put_contents("$dir/bin/aws", <<<'SH'
#!/bin/sh
[ "$1" = s3 ] && [ "$2" = cp ] && [ "$4" = "s3://fixture-bucket/studio/$(/usr/bin/basename "$3")" ] || exit 1
/bin/cp "$3" "$3.mirror"
SH);
    chmod("$dir/bin/aws",0700);
    for ($i=0;$i<3;$i++) $name=BackupVault::create();
    $archive=BackupVault::path($name);
    verify(count(BackupVault::files())===2,'Enforce retention including rapid successive snapshots');
    verify(file_get_contents($archive)===file_get_contents("$archive.mirror"),'Mock S3 adapter copies verified ciphertext');
    file_put_contents("$dir/bin/aws","#!/bin/sh\nexit 1\n");
    try { BackupVault::create(); throw new LogicException('Failed transfer ignored'); }
    catch (RuntimeException) { verify(count(BackupVault::files())===3,'Failed upload preserves local recovery points'); }
    $saved=file_get_contents($archive);
    file_put_contents($archive,substr($saved,0,-5));
    try { BackupVault::restoreToStaging($name); throw new LogicException('Damaged archive accepted'); }
    catch (RuntimeException) { verify(!glob("$dir/vault/restore-*"),'Reject corrupt snapshot before extraction'); }
    file_put_contents($archive,$saved);
    $start=hrtime(true);
    $stage=BackupVault::restoreToStaging($name);
    $pdo->exec("USE $target");
    $pdo->exec(file_get_contents("$stage/database.sql"));
    verify(db()->fetchOne('SELECT * FROM records')===$original,'Recovered SQL values including Unicode, decimal, null and binary');
    verify(file_get_contents("$stage/uploads/demo.bin")===$data &&
        file_get_contents("$stage/assets/uploads/readme.txt")==='archive test','Recovered both upload trees');
    verify(db()->fetchOne("SELECT * FROM $source.records")===$original,'Source left intact');
    echo 'Local fixture recovery including safety copy and SQL import '.round((hrtime(true)-$start)/1e6,1)." ms\n";
} finally {
    foreach ($created as $schema) $pdo->exec("DROP DATABASE $schema");
    $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) $file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());
    rmdir($dir);
}
