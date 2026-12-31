<?php
declare(strict_types=1);
namespace App\Models;

/** Count only known directives. Discard the document, blocked URL, referrer and script sample. */
final class PolicyReports
{
    public static function directive(string $json): ?string
    {
        if (strlen($json)>16384) return null;
        $report=json_decode($json,true,8)['csp-report'] ?? null;
        $key=$report['effective-directive'] ?? null;
        return in_array($key,[
            'default-src','img-src','script-src','script-src-elem','script-src-attr','style-src',
            'style-src-elem','style-src-attr','font-src','connect-src','frame-src','base-uri','form-action',
            'frame-ancestors','object-src','media-src','worker-src','manifest-src',
        ],true) ? $key : null;
    }

    private static function ensure(): void
    {
        try { db()->query('SELECT hits FROM csp_counts LIMIT 0'); }
        catch (\PDOException) {
            db()->query('CREATE TABLE IF NOT EXISTS csp_counts (
                day_utc DATE, directive VARCHAR(24), hits INT UNSIGNED NOT NULL,
                PRIMARY KEY(day_utc,directive)
            ) ENGINE=InnoDB');
        }
    }

    public static function receive(string $body): void
    {
        $key=self::directive($body);
        if (!$key) return;
        self::ensure();
        db()->query('INSERT INTO csp_counts VALUES (UTC_DATE(),?,1)
            ON DUPLICATE KEY UPDATE hits=LEAST(hits+1,1000000)',[$key]);
    }

    public static function recent(): array
    {
        self::ensure();
        return db()->fetchAll('SELECT day_utc,directive,hits FROM csp_counts
            WHERE day_utc>=UTC_DATE()-INTERVAL 13 DAY ORDER BY day_utc DESC,directive');
    }

    public static function prune(): void
    {
        self::ensure();
        db()->query('DELETE FROM csp_counts WHERE day_utc<UTC_DATE()-INTERVAL 13 DAY');
        foreach (glob(dirname(__DIR__,2).'/storage/logs/application-*.log') ?: [] as $path) {
            if (preg_match('/^application-\d{4}-\d{2}-\d{2}\.log$/D',basename($path))
                && !is_link($path) && filemtime($path)<time()-14*86400) unlink($path);
        }
    }
}
