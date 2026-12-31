<?php
declare(strict_types=1);
namespace App\Models;

/** Stream authenticated frames. Only the CLI worker can create or extract a snapshot. */
final class BackupVault
{
    private const NAME='/^studio-[0-9]{8}-[0-9]{6}-[0-9a-f]{8}\.vault$/D';

    private static function key(): string
    {
        $file = trim((string)env('BACKUP_KEY_FILE',''));
        if ($file !== '') {
            $real = realpath($file);
            if (!$real || $real !== $file || !is_file($real) || (fileperms($real)&077)!==0
                || filesize($real)>128 || str_starts_with($real,self::root().'/')
                || str_starts_with($real,dirname(__DIR__,2).'/')) {
                throw new \RuntimeException('Use a separate private backup key file.');
            }
            $encoded = trim((string)file_get_contents($real));
        } else {
            $encoded = (string)env('BACKUP_KEY');
        }
        $key = base64_decode($encoded,true);
        if (!$key || strlen($key)!==32) throw new \RuntimeException('A 32-byte backup key is required.');
        return $key;
    }

    private static function root(): string
    {
        $config = (string)env('BACKUP_DIR','');
        $directory = $config !== '' ? realpath($config) : false;
        $project = realpath(dirname(__DIR__,2));
        if (!$directory || str_starts_with($directory.'/',$project.'/') || !is_dir($directory)
            || (fileperms($directory)&077)!==0 || !is_writable($directory)) {
            throw new \RuntimeException('Set BACKUP_DIR to a private, writable directory outside the project.');
        }
        return $directory;
    }

    public static function ready(): bool
    {
        try {
            self::key();
            self::root();
            return function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function files(): array
    {
        $out = [];
        if (!self::ready()) return [];
        $root=self::root();
        foreach (scandir($root,SCANDIR_SORT_DESCENDING) ?: [] as $name) {
            if (!preg_match(self::NAME,$name)) continue;
            $path=$root.'/'.$name;
            if (!is_link($path) && is_file($path)) $out[] = ['name'=>$name,'size'=>filesize($path)];
        }
        return $out;
    }

    public static function path(string $name): string
    {
        if (!preg_match(self::NAME,$name)) throw new \DomainException('Invalid archive.');
        $path = self::root().'/'.$name;
        if (is_link($path) || !is_file($path)) throw new \DomainException('Archive unavailable.');
        return $path;
    }

    public static function schedule(): void
    {
        $cadence = db()->fetchValue('SELECT cadence FROM studio_worker WHERE id=1');
        $format = ['daily'=>'Y-m-d','weekly'=>'o-W','monthly'=>'Y-m'][$cadence] ?? null;
        if ($format && self::ready()) StudioJobs::queue('backup',$cadence.':'.gmdate($format));
    }

    private static function snapshot(): \Generator
    {
        $pdo = db()->getPdo();
        $tables = db()->fetchAll("SHOW FULL TABLES WHERE Table_type='BASE TABLE'");
        yield "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n";
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->beginTransaction();
        try {
            foreach ($tables as $t) {
                $name = array_values($t)[0];
                if (!preg_match('/^[a-zA-Z0-9_]+$/D',$name)) throw new \RuntimeException('Unexpected table name.');
                $ddl = db()->fetchOne("SHOW CREATE TABLE `$name`")['Create Table'];
                yield $ddl.";\n";
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
                $rows = db()->query("SELECT * FROM `$name`");
                while ($row = $rows->fetch(\PDO::FETCH_NUM)) {
                    $cells = array_map(static fn($v)=>$v===null?'NULL':"X'".bin2hex((string)$v)."'",$row);
                    $insert = "INSERT INTO `$name` VALUES(".implode(',',$cells).");\n";
                    for ($i=0;$i<strlen($insert);$i+=65536) yield substr($insert,$i,65536);
                }
                $rows->closeCursor();
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);
            }
            $pdo->commit();
        } finally {
            if (isset($rows)) $rows->closeCursor();
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
        yield "SET FOREIGN_KEY_CHECKS=1;\n";
    }

    public static function create(bool $prune=true): string
    {
        if (PHP_SAPI!=='cli') throw new \RuntimeException('CLI required.');
        $name = 'studio-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.vault';
        $path = self::root().'/'.$name;
        [$state,$header] = sodium_crypto_secretstream_xchacha20poly1305_init_push(self::key());
        $out = fopen($path.'.part','xb');
        if (!$out) throw new \RuntimeException('Cannot open vault.');
        $push = static function (string $type,string $data='') use (&$state,$out) {
            $tag = $type==='E'?SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL:0;
            $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state,$type.$data,'',$tag);
            if (fwrite($out,pack('N',strlen($cipher)).$cipher)!==strlen($cipher)+4) throw new \RuntimeException('Incomplete backup.');
        };
        try {
            if (fwrite($out,$header)!==strlen($header)) throw new \RuntimeException('Incomplete header.');
            $push('F','database.sql');
            foreach (self::snapshot() as $sql) $push('D',$sql);
            foreach (['uploads','assets/uploads'] as $folder) {
                $base = dirname(__DIR__,2).'/public/'.$folder;
                if (!is_dir($base) || is_link($base) || is_link(dirname($base))) continue;
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base,\FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) {
                    if ($file->isLink() || !$file->isFile()) continue;
                    $push('F',$folder.'/'.str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen($base)+1)));
                    $stream = fopen($file->getPathname(),'rb');
                    if (!$stream) throw new \RuntimeException('Unreadable media.');
                    while (!feof($stream)) {
                        $bytes = fread($stream,65536);
                        if ($bytes===false) throw new \RuntimeException('Incomplete media.');
                        if ($bytes!=='') $push('D',$bytes);
                    }
                    fclose($stream);
                }
            }
            $push('E');
            if (!fclose($out)) throw new \RuntimeException('Write failed.');
            self::verify($path.'.part');
            if (!rename($path.'.part',$path)) throw new \RuntimeException('Backup failed.');
        } finally {
            if (is_resource($out)) fclose($out);
            if (is_file($path.'.part')) unlink($path.'.part');
        }
        if ($prune) {
            // Verify locally first. A failed upload must never remove a good restore point.
            OffsiteBackup::copy($path);
            $keep = max(2,(int)db()->fetchValue('SELECT keep_count FROM studio_worker WHERE id=1'));
            // Two jobs can complete in the same UTC second. Always retain this snapshot.
            $older = array_filter(self::files(),static fn($file)=>$file['name']!==$name);
            foreach (array_slice($older,$keep-1) as $file) {
                if (!unlink(self::path($file['name']))) throw new \RuntimeException('Retention failed.');
            }
        }
        return $name;
    }

    private static function verify(string $path,?string $directory=null): void
    {
        $input = fopen($path,'rb');
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull(
            fread($input,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES),self::key());
        $out = null;
        try {
            while (true) {
                $prefix = fread($input,4);
                if (strlen($prefix)!==4) break;
                $length = unpack('N',$prefix)[1];
                if ($length<18 || $length>1048576) break;
                $frame = sodium_crypto_secretstream_xchacha20poly1305_pull($state,fread($input,$length));
                if (!$frame) break;
                [$record,$tag] = $frame;
                if ($record==='E' && $tag===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL && fread($input,1)==='') return;
                if (!$directory) continue;
                $data = substr($record,1);
                if ($record[0]==='F') {
                    if (is_resource($out)) fclose($out);
                    if ($data!=='database.sql' && (!preg_match('~^(?:assets/)?uploads/~D',$data) || str_contains($data,'\\') || in_array('..',explode('/',$data),true))) break;
                    $target = $directory.'/'.$data;
                    if (!is_dir(dirname($target))) mkdir(dirname($target),0700,true);
                    $out = fopen($target,'xb');
                    if (!$out) break;
                } elseif (!is_resource($out) || fwrite($out,$data)!==strlen($data)) break;
            }
            throw new \RuntimeException('Archive verification failed.');
        } finally {
            if (is_resource($out)) fclose($out);
            fclose($input);
        }
    }

    public static function restoreToStaging(string $name): string
    {
        if (PHP_SAPI!=='cli') throw new \RuntimeException('CLI required.');
        $path = self::path($name);
        self::verify($path);
        self::create(false);
        $destination = self::root().'/restore-'.bin2hex(random_bytes(8));
        if (!mkdir($destination,0700)) throw new \RuntimeException('Cannot create private restore folder.');
        self::verify($path,$destination);
        return $destination;
    }
}
