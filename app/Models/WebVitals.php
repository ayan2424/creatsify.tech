<?php
declare(strict_types=1);
namespace App\Models;

/** Bounded histograms, with no session, URL or individual event stored. */
final class WebVitals
{
    private const STEPS = ['LCP'=>50, 'INP'=>10, 'CLS'=>0.005];

    public static function ensure(bool $temporary=false): void
    {
        $kind = $temporary ? 'TEMPORARY ' : '';
        if (!$temporary) {
            try { db()->query('SELECT samples FROM web_vitals LIMIT 0'); return; }
            catch (\PDOException) {}
        }
        db()->query("CREATE {$kind}TABLE IF NOT EXISTS web_vitals (
            day_utc DATE, device VARCHAR(8), metric CHAR(3), bucket SMALLINT UNSIGNED,
            samples INT UNSIGNED NOT NULL, PRIMARY KEY(day_utc,device,metric,bucket)
        ) ENGINE=InnoDB");
    }

    public static function record(string $metric, mixed $value, array $server, array $cookies): void
    {
        if (!isset(self::STEPS[$metric]) || (!is_float($value) && !is_int($value))
            || !is_finite($value) || $value < 0 || !TrafficContext::allowed($server,$cookies)) return;
        $bucket = min(1000, ceil($value/self::STEPS[$metric]));
        self::ensure();
        db()->query('INSERT INTO web_vitals VALUES (UTC_DATE(),?,?,?,1)
            ON DUPLICATE KEY UPDATE samples=samples+1',[
                Traffic::device($server['HTTP_USER_AGENT'] ?? ''),$metric,$bucket,
            ]);
    }

    public static function prune(): void
    {
        self::ensure();
        db()->query('DELETE FROM web_vitals WHERE day_utc < UTC_DATE() - INTERVAL 27 DAY');
    }

    public static function report(): array
    {
        self::ensure();
        $bins=[];
        foreach (db()->fetchAll('SELECT device,metric,bucket,SUM(samples) n FROM web_vitals
            WHERE day_utc >= UTC_DATE() - INTERVAL 27 DAY GROUP BY device,metric,bucket ORDER BY bucket') as $row) {
            $bins[$row['device'].'.'.$row['metric']][$row['bucket']] = (int)$row['n'];
        }
        $report=[];
        foreach ($bins as $key=>$series) {
            $samples=array_sum($series);
            $rank=ceil(.75*$samples);
            foreach ($series as $bin=>$count) {
                $rank-=$count;
                if ($rank>0) continue;
                $step=self::STEPS[substr($key,-3)];
                $report[$key]=['samples'=>$samples,'p75_upper_bound'=>$bin===1000 ? null : $bin*$step];
                break;
            }
        }
        return $report;
    }
}
