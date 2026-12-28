<?php

namespace App\Models;

/**
 * Creatsify Studio - Live Analytics Engine
 */
class AnalyticsVisit
{
    public static function normalize(string $path): string
    {
        $path = parse_url($path,PHP_URL_PATH) ?: '/';
        if (!preg_match('~^/(?:about|services|support|contact|packages|portfolio|work|software|reviews|blog|privacy)?/?$~D', $path)) {
            $path = preg_match('~^/(portfolio|blog|work)/~',$path,$match) ? '/'.$match[1].'/detail' : '/other';
        }
        return $path;
    }

    public static function log(string $path, string $ip, ?string $referrer, ?string $userAgent): void
    {
        // Ignore static asset requests or admin asset polls
        if (str_starts_with($path, '/assets') || str_starts_with($path, '/api/admin/poll')) {
            return;
        }

        $path = self::normalize($path);
        $device = Traffic::device((string)$userAgent);

        try {
            db()->insert('analytics_visits', [
                'ip_address' => null,
                'path' => substr($path, 0, 255),
                'referrer' => null,
                'user_agent' => null,
                'device_type' => $device,
                'country' => null,
                'visited_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Throwable $e) {
            // Silently ignore if DB table not yet created
        }
    }

    public static function getStats(): array
    {
        $today = date('Y-m-d 00:00:00');
        $thisWeek = date('Y-m-d 00:00:00', strtotime('-7 days'));

        $todayVisits = (int)db()->fetchValue("SELECT COUNT(*) FROM `analytics_visits` WHERE `visited_at` >= :t", ['t' => $today]);
        // Recent 7 days trend
        $trend = db()->fetchAll(
            "SELECT DATE(visited_at) as visit_date, COUNT(*) as hits 
             FROM analytics_visits 
             WHERE visited_at >= :w 
             GROUP BY DATE(visited_at) 
             ORDER BY visit_date ASC",
            ['w' => $thisWeek]
        );

        return [
            'today_visits' => $todayVisits,
            'trend' => $trend
        ];
    }
}
