<?php
declare(strict_types=1);
namespace App\Models;

/** Low-cardinality attributes only. Never persist a URL, IP, raw agent or browser identifier. */
final class TrafficContext
{
    private const ALIASES = [
        'page_view'=>'pageview', 'service_selected'=>'service', 'work_opened'=>'work',
        'package_selected'=>'package', 'brief_started'=>'brief', 'whatsapp_clicked'=>'whatsapp',
        'checkout_started'=>'checkout',
    ];

    public static function publicEvent(string $name): ?string
    {
        return self::ALIASES[$name] ?? (in_array($name,self::ALIASES,true) ? $name : null);
    }

    public static function allowed(array $server, array $cookies): bool
    {
        return ($cookies['studio_measure'] ?? '')==='yes'
            && ($server['HTTP_DNT'] ?? '')!=='1' && ($server['HTTP_SEC_GPC'] ?? '')!=='1'
            && !preg_match('/bot|spider|crawler|headless|preview|facebookexternalhit|slurp|curl|wget|lighthouse|whatsapp/i',$server['HTTP_USER_AGENT'] ?? '')
            && !preg_match('/prefetch|prerender/i',($server['HTTP_SEC_PURPOSE'] ?? '').($server['HTTP_PURPOSE'] ?? ''));
    }

    public static function attributes(array $server, array $tags, array $cookies): array
    {
        $agent=$server['HTTP_USER_AGENT'] ?? '';
        $family=static function(array $patterns) use ($agent): string {
            foreach ($patterns as $name=>$pattern) if (preg_match($pattern,$agent)) return $name;
            return 'Unknown';
        };
        $browser=$family(['Edge'=>'/Edg/i','Firefox'=>'/Firefox|FxiOS/i','Opera'=>'/OPR\//i',
            'Chrome'=>'/Chrome|CriOS/i','Safari'=>'/Safari/i']);
        $os=$family(['Android'=>'/Android/i','iOS'=>'/iPhone|iPad/i','Windows'=>'/Windows/i',
            'macOS'=>'/Macintosh/i','Linux'=>'/Linux/i']);
        // Only Nginx FastCGI parameters, never arbitrary HTTP headers.
        $country=$server['CREATSIFY_GEO_COUNTRY'] ?? '';
        if (!preg_match('/^[A-Z]{2}$/D',$country) || $country==='XX') $country='Unknown';
        $city=$server['CREATSIFY_GEO_CITY'] ?? '';
        if ($country==='Unknown' || !preg_match("/^[\p{L}\p{M} .'-]{2,48}$/uD",$city)) $city='Unknown';
        $returning=(int)(($cookies['studio_seen'] ?? '')==='1');
        $allowed=explode(',',(string)env('TRAFFIC_CAMPAIGNS',''));
        $campaign=is_string($tags['campaign'] ?? null) ? $tags['campaign'] : '';
        if (!preg_match('/^[a-z0-9_-]{1,48}$/D',$campaign) || !in_array($campaign,$allowed,true)) $campaign='Unknown';
        $medium=in_array($tags['medium'] ?? '',['email','cpc','social','organic','referral','paid'],true) ? $tags['medium'] : 'Unknown';
        $channel=in_array($tags['source'] ?? '',['google','bing','facebook','linkedin','instagram','newsletter','youtube','x'],true) ? $tags['source'] : 'Unknown';
        return compact('browser','os','country','city','returning','campaign','medium','channel');
    }

    public static function ensure(): void
    {
        try {
            db()->query('SELECT sid FROM traffic_context LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS traffic_context (
              sid CHAR(32) PRIMARY KEY, browser VARCHAR(16), os VARCHAR(16), country VARCHAR(8), city VARCHAR(48),
              repeat_visit TINYINT, campaign VARCHAR(48), medium VARCHAR(16), channel VARCHAR(16),
              landing VARCHAR(48), exit_page VARCHAR(48), service_key VARCHAR(12),
              packages TINYINT, checkouts TINYINT, chats TINYINT, handoffs TINYINT,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX context_date(created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public static function save(string $id, string $event, string $path, array $tags): void
    {
        self::ensure();
        $a=self::attributes($_SERVER,$tags,$_COOKIE);
        $service=$event==='service' && in_array($tags['service'] ?? '',['web','mobile','brand','growth'],true)
            ? $tags['service'] : null;
        $page=$event==='pageview' ? $path : null;
        db()->query("INSERT INTO traffic_context
            (sid,browser,os,country,city,repeat_visit,campaign,medium,channel,landing,exit_page,service_key,packages,checkouts,chats,handoffs)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE
            landing=COALESCE(landing,VALUES(landing)),exit_page=COALESCE(VALUES(exit_page),exit_page),
            service_key=COALESCE(service_key,VALUES(service_key)),packages=GREATEST(packages,VALUES(packages)),
            checkouts=GREATEST(checkouts,VALUES(checkouts)),chats=GREATEST(chats,VALUES(chats)),handoffs=GREATEST(handoffs,VALUES(handoffs))",
            [$id,$a['browser'],$a['os'],$a['country'],$a['city'],$a['returning'],$a['campaign'],$a['medium'],$a['channel'],
             $page,$page,$service,(int)($event==='package'),(int)($event==='checkout'),(int)($event==='chat'),(int)($event==='handoff')]);
    }

    /** All dimensions use the same first-touch cohort as the daily totals. */
    public static function breakdowns(string $where, array $params): array
    {
        self::ensure();
        $groups = [];
        $dimensions = [
            'countries'=>'country','cities'=>"IF(city='Unknown',NULL,CONCAT(city,', ',country))",
            'landing'=>'landing','exit'=>'exit_page','browsers'=>'browser','systems'=>'os',
            'campaigns'=>'campaign','channels'=>'channel','medium'=>'medium','services'=>'service_key',
            'returning'=>"CASE repeat_visit WHEN 1 THEN 'Returning' WHEN 0 THEN 'First observed' END",
            'depth'=>"CASE WHEN views>=5 THEN '5+' ELSE CAST(views AS CHAR) END",
        ];
        $from = " FROM traffic_sessions LEFT JOIN traffic_context ON sid=id $where";
        foreach ($dimensions as $key=>$expression) {
            $groups[$key]=db()->fetchAll("SELECT COALESCE($expression,'Unknown') label,
                COUNT(*) sessions,SUM(converted) inquiries $from GROUP BY label ORDER BY sessions DESC,label",$params);
        }
        return $groups;
    }

    public static function prune(): void
    {
        self::ensure();
        $cutoff=date('Y-m-d H:i:s',strtotime('-90 days'));
        db()->query('DELETE FROM traffic_context WHERE created_at < ? LIMIT 2000',[$cutoff]);
        db()->query('DELETE FROM traffic_sessions WHERE started_at < ? LIMIT 2000',[$cutoff]);
    }
}
