<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskReport,DeskRows};

final class DeskExports
{
    public static function ensure(): void
    {
        db()->query("CREATE TABLE IF NOT EXISTS desk_exports (
            token CHAR(32) PRIMARY KEY, user_id INT NOT NULL, section VARCHAR(48) NOT NULL,
            format VARCHAR(8) NOT NULL, criteria TEXT NULL, fingerprint CHAR(64),
            state VARCHAR(16) NOT NULL DEFAULT 'queued', processed INT NOT NULL DEFAULT 0,
            total INT NOT NULL, created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, expires DATETIME NOT NULL,
            INDEX(user_id,section,created), INDEX(state,created), INDEX(expires)
        ) ENGINE=InnoDB");
    }

    public static function path(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$token)) throw new \InvalidArgumentException();
        return dirname(__DIR__,2).'/storage/desk-exports/'.$token;
    }

    public static function find(string $section,string $token): ?array
    {
        return db()->fetchOne("SELECT * FROM desk_exports WHERE section=? AND user_id=? AND token=? AND expires>NOW()",
            [$section,auth_id(),$token]);
    }

    /** The download is revoked if any row changes, is reassigned, disappears or falls out of scope. */
    public static function records(DeskRows $list,array $columns,\HashContext $hash,?string $token=null): \Generator
    {
        $n=0;
        foreach ($list->stream() as $row) {
            hash_update($hash,serialize([$row['id'],array_intersect_key($row,array_flip($columns))]));
            yield $row;
            if (++$n%500===0 && $token!==null) db()->query('UPDATE desk_exports SET processed=? WHERE token=?',[$n,$token]);
        }
    }

    public static function fresh(array $job): bool
    {
        $args = json_decode($job['criteria'],true);
        $list = new DeskRows($job['section'],$args);
        $hash = hash_init('sha256');
        foreach (self::records($list,$args['columns'],$hash) as $_) {}
        return hash_equals((string)$job['fingerprint'],hash_final($hash));
    }

    public static function generate(array $job): void
    {
        $token = $job['token'];
        if (db()->query("UPDATE desk_exports SET state='creating' WHERE token=? AND state='queued'",[$token])->rowCount()!==1) return;
        $path = self::path($token);
        try {
            if ((int)$job['user_id']!==auth_id() || !DeskRows::allowed($job['section'],'export')) throw new \DomainException();
            $args = json_decode($job['criteria'],true);
            $list = new DeskRows($job['section'],$args);
            $hash = hash_init('sha256');
            $columns = array_values(array_intersect($args['columns'],$list->columns));
            if (!is_dir(dirname($path)) && !mkdir(dirname($path),0700,true) && !is_dir(dirname($path))) throw new \RuntimeException();
            $title = ucwords(str_replace('-',' ',$job['section']));
            DeskReport::write($path,$job['format'],$title,$columns,self::records($list,$columns,$hash,$token));
            if (!is_file($path) || !filesize($path)) throw new \RuntimeException();
            db()->query("UPDATE desk_exports SET state='ready',processed=total,fingerprint=? WHERE token=?", [hash_final($hash),$token]);
        } catch (\Throwable $e) {
            if (is_file($path)) unlink($path);
            db()->query("UPDATE desk_exports SET state='failed',criteria=NULL WHERE token=?",[$token]);
            error_log('Desk report failed ('.$job['format'].'): '.get_class($e));
        }
    }

    public static function run(): void
    {
        self::ensure();
        foreach (db()->fetchAll('SELECT token FROM desk_exports WHERE expires<=NOW() LIMIT 100') as $expired) {
            $file = self::path($expired['token']);
            if (is_file($file) && !unlink($file)) continue;
            db()->query('DELETE FROM desk_exports WHERE token=?',[$expired['token']]);
        }
        db()->query("UPDATE desk_exports SET state='failed',criteria=NULL WHERE state='creating' AND created<DATE_SUB(NOW(),INTERVAL 1 HOUR)");
        foreach (db()->fetchAll("SELECT * FROM desk_exports WHERE state='queued' AND expires>NOW() ORDER BY created LIMIT 3") as $job) {
            $user = db()->fetchOne("SELECT id,role FROM users WHERE id=? AND status='active'",[$job['user_id']]);
            try {
                session()->set('auth_user',$user);
                self::generate($job);
            } finally { session()->remove('auth_user'); }
        }
    }
}
