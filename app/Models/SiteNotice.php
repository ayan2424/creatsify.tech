<?php
declare(strict_types=1);
namespace App\Models;

use InvalidArgumentException;

/** One independently versioned publishing slot. Unix seconds avoid server timezone drift. */
final class SiteNotice
{
    private const OFF=['version'=>0,'mode'=>'off','message'=>'','starts'=>0,'expires'=>0];

    public static function current(): array
    {
        try {
            $row=db()->fetchOne('SELECT version,mode,message,starts,expires FROM site_notice WHERE id=1');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            return self::OFF;
        }
        if (!$row) return self::OFF;
        foreach (['version','starts','expires'] as $field) $row[$field]=(int)$row[$field];
        return $row;
    }

    public static function visible(int $now): ?array
    {
        $slot=self::current();
        if ($slot['mode']==='off' || $now<$slot['starts'] || $now>=$slot['expires']) return null;
        return $slot;
    }

    public static function save(int $version,array $input,int $now): array
    {
        $mode=$input['mode']??null;
        if (!in_array($mode,['announcement','maintenance','off'],true)) {
            throw new InvalidArgumentException('Choose an announcement or maintenance.');
        }
        $message=$input['message']??null;
        $starts=$input['starts']??$now;
        $expires=$input['expires']??null;
        if ($mode==='off') {
            $message='';
            $starts=$expires=0;
        } elseif (!is_string($message) || trim($message)==='' || mb_strlen($message)>180) {
            throw new InvalidArgumentException('Enter a message of up to 180 characters.');
        } elseif (!is_int($starts) || !is_int($expires) || $starts<0 || $expires<=max($now,$starts)
            || $expires>$now+366*86400 || ($mode==='maintenance' && $expires-$starts>86400)) {
            throw new InvalidArgumentException('Choose a valid end within one year. Maintenance can last up to 24 hours.');
        }
        db()->query("CREATE TABLE IF NOT EXISTS site_notice (
            id TINYINT PRIMARY KEY, version INT NOT NULL DEFAULT 0, mode VARCHAR(16) NOT NULL DEFAULT 'off',
            message VARCHAR(180) NOT NULL DEFAULT '', starts BIGINT NOT NULL DEFAULT 0, expires BIGINT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        db()->query('INSERT IGNORE INTO site_notice (id) VALUES (1)');
        $updated=db()->query('UPDATE site_notice SET version=version+1,mode=?,message=?,starts=?,expires=? WHERE id=1 AND version=?',
            [$mode,trim($message),$starts,$expires,$version]);
        if (!$updated->rowCount()) throw new InvalidArgumentException('The notice revision changed. Reload before saving.');
        return self::current();
    }
}
