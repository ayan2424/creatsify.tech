<?php
declare(strict_types=1);
namespace App\Models;

final class DeskSession
{
    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) return;
        try {
            db()->query('SELECT t.user_id FROM team_members t,desk_sessions,desk_rate_limits,desk_mfa,desk_password_resets LIMIT 0');
        } catch (\PDOException $e) {
            if (!in_array($e->getCode(),['42S02','42S22'],true)) throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS desk_sessions (
                id CHAR(64) PRIMARY KEY, user_id INT NOT NULL, agent VARCHAR(200) NOT NULL,
                started INT UNSIGNED NOT NULL, last_seen INT UNSIGNED NOT NULL,
                INDEX (user_id), INDEX (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS desk_rate_limits (
                bucket CHAR(64) PRIMARY KEY, attempts INT UNSIGNED NOT NULL, expires INT UNSIGNED NOT NULL,
                INDEX (expires)
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS desk_mfa (
                user_id INT PRIMARY KEY, secret VARBINARY(180) NOT NULL, recovery TEXT NOT NULL,
                used_step BIGINT NOT NULL
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS desk_password_resets (
                user_id INT PRIMARY KEY, token_hash CHAR(64) NOT NULL UNIQUE,
                version CHAR(64) NOT NULL, expires INT UNSIGNED NOT NULL
            ) ENGINE=InnoDB");
            if (!db()->fetchOne("SHOW COLUMNS FROM team_members LIKE 'user_id'")) {
                try {
                    db()->query('ALTER TABLE team_members ADD COLUMN user_id INT NULL UNIQUE');
                } catch (\PDOException $race) {
                    if ($race->getCode()!=='42S21') throw $race;
                }
            }
        }
        $ready = true;
    }

    public static function limited(string $key, int $limit): bool
    {
        self::ensure();
        $bucket = hash('sha256',$key);
        $now = time();
        db()->query('INSERT INTO desk_rate_limits(bucket,attempts,expires) VALUES(?,1,?)
            ON DUPLICATE KEY UPDATE attempts=IF(expires<=?,1,attempts+1),expires=IF(expires<=?,?,expires)',
            [$bucket,$now+900,$now,$now,$now+900]);
        if (random_int(1,100)===1) {
            db()->query('DELETE FROM desk_rate_limits WHERE expires<=? LIMIT 500',[$now]);
            db()->query('DELETE FROM desk_sessions WHERE last_seen<? OR started<? LIMIT 500',[$now-1800,$now-43200]);
        }
        return (int)db()->fetchValue('SELECT attempts FROM desk_rate_limits WHERE bucket=?',[$bucket]) > $limit;
    }

    public static function id(): string
    {
        return hash('sha256',(string)session()->get('desk_nonce',''));
    }

    public static function clear(): void
    {
        if (session()->has('desk_nonce')) db()->query('DELETE FROM desk_sessions WHERE id=?',[self::id()]);
        foreach (['desk_nonce','auth_user','auth_version','desk_enroll','_csrf_token'] as $key) session()->remove($key);
        session()->regenerate();
    }

    public static function start(array $user): void
    {
        self::ensure();
        self::clear();
        session()->set('desk_nonce',bin2hex(random_bytes(32)));
        db()->insert('desk_sessions',[
            'id'=>self::id(),'user_id'=>(int)$user['id'],
            'agent'=>mb_substr(request()->getUserAgent(),0,200),'started'=>time(),'last_seen'=>time(),
        ]);
        session()->set('auth_version',User::sessionVersion($user));
        session()->set('auth_user',[
            'id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role'],
            'avatar'=>$user['avatar'] ?: '/assets/brand/creatsify-icon.png',
        ]);
    }

    public static function validate(bool $activity = false): bool
    {
        if (!auth_id()) return false;
        self::ensure();
        $user = User::findById(auth_id());
        $now = time();
        if (!$user || $user['status']!=='active' ||
            !hash_equals(User::sessionVersion($user),(string)session()->get('auth_version','')) ||
            !db()->fetchValue('SELECT 1 FROM desk_sessions WHERE id=? AND user_id=? AND last_seen>? AND started>?',
                [self::id(),auth_id(),$now-1800,$now-43200])) {
            self::clear();
            return false;
        }
        // Polling for analytics, inbox messages or notifications must not extend idle sessions.
        if ($activity) db()->query('UPDATE desk_sessions SET last_seen=? WHERE id=? AND last_seen<?',[$now,self::id(),$now-30]);
        return true;
    }
}
