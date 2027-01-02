<?php
declare(strict_types=1);
namespace App\Models;

/** First-touch session cohorts. The random key never leaves the server. */
final class Traffic
{
    public const SOURCES = ['direct','search','social','referral','campaign'];
    public const DEVICES = ['mobile','tablet','desktop'];

    public static function ensure(): void
    {
        static $aligned = false;
        try {
            db()->query('SELECT id FROM traffic_sessions LIMIT 0');
        } catch (\Throwable) {
            db()->query("CREATE TABLE IF NOT EXISTS traffic_sessions (
                id CHAR(32) PRIMARY KEY, started_at DATETIME NOT NULL, last_seen DATETIME NOT NULL,
                source VARCHAR(12) NOT NULL, device VARCHAR(12) NOT NULL,
                views INT UNSIGNED NOT NULL DEFAULT 0, stage TINYINT NOT NULL DEFAULT 0,
                converted TINYINT NOT NULL DEFAULT 0, whatsapp TINYINT NOT NULL DEFAULT 0,
                INDEX traffic_date(started_at), INDEX traffic_seen(last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($aligned) return;
        $aligned = true;
        try {
            $collation = db()->fetchValue(
                "SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='traffic_sessions'"
            );
            if (is_string($collation) && $collation !== '' && $collation !== 'utf8mb4_unicode_ci') {
                db()->query('ALTER TABLE traffic_sessions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            }
        } catch (\Throwable) {}
    }

    public static function device(string $agent): string
    {
        if (preg_match('/tablet|ipad|android(?!.*mobile)/i',$agent)) return 'tablet';
        return preg_match('/mobile|android|iphone/i',$agent) ? 'mobile' : 'desktop';
    }

    public static function record(string $event, string $source = 'direct', string $path = '/', array $tags = []): void
    {
        try {
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            if (auth() || !TrafficContext::allowed($_SERVER,$_COOKIE)) {
                session()->remove('traffic');
                return;
            }
            $path = AnalyticsVisit::normalize($path);
            $now = time();
            $state = session()->get('traffic',[]);
            if ($now - ($state['time'] ?? 0) >= 1800) {
                $state = ['id'=>bin2hex(random_bytes(16)), 'source'=>in_array($source,self::SOURCES,true)?$source:'direct'];
            }
            if ($event !== 'accepted' && ($state['last'] ?? '') === $event.$path && $now === $state['time']) return;
            $state['time'] = $now;
            $state['last'] = $event.$path;
            session()->set('traffic',$state);
            self::save($state['id'],$state['source'],self::device($ua),$event);
            TrafficContext::save($state['id'],$event,$path,$tags);
            if (empty($_COOKIE['studio_seen'])) {
                setcookie('studio_seen','1',['expires'=>time()+90*86400,'path'=>'/','samesite'=>'Lax',
                    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
            }
        } catch (\Throwable $e) {
            error_log('Traffic capture unavailable');
        }
    }

    public static function save(string $id, string $source, string $device, string $event): void
    {
        self::ensure();
        $at = date('Y-m-d H:i:s');
        $step = ['service'=>1,'work'=>2,'brief'=>3,'accepted'=>4][$event] ?? 0;
        db()->query("INSERT INTO traffic_sessions (id,started_at,last_seen,source,device,views,stage,converted,whatsapp)
            VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE
            last_seen=?, views=views+?, stage=IF(stage+1=?,stage+1,stage),
            converted=GREATEST(converted,?), whatsapp=GREATEST(whatsapp,?)", [
            $id,$at,$at,$source,$device,(int)($event==='pageview'),(int)($step===1),
            (int)($event==='accepted'),(int)($event==='whatsapp'),
            $at,(int)($event==='pageview'),$step,(int)($event==='accepted'),(int)($event==='whatsapp'),
        ]);
    }

    public static function report(int $days, string $source, string $device, bool $pulseOnly = false, ?\DateTimeImmutable $end = null, bool $detail=false): array
    {
        self::ensure();
        $days = $end ? min(366,max(1,$days)) : (in_array($days,[7,14,30],true) ? $days : 7);
        $end ??= new \DateTimeImmutable('today');
        $start = $end->modify('-'.($days-1).' days');
        $params = [$start->format('Y-m-d'),$end->modify('+1 day')->format('Y-m-d')];
        $where = ' WHERE started_at>=? AND started_at<?';
        foreach (['source'=>[$source,self::SOURCES],'device'=>[$device,self::DEVICES]] as $field=>[$value,$allowed]) {
            if (!in_array($value,$allowed,true)) continue;
            $where .= " AND $field=?";
            $params[] = $value;
        }
        $recent = (int)db()->fetchValue("SELECT COUNT(*) FROM traffic_sessions $where AND last_seen>=?",
            [...$params,date('Y-m-d H:i:s',time()-300)]);
        if ($pulseOnly) return compact('recent');
        $data = db()->fetchAll("SELECT DATE(started_at) day,COUNT(*) sessions,SUM(views) views,
            SUM(converted) inquiries,SUM(whatsapp) whatsapp,SUM(stage>=1) service,
            SUM(stage>=2) work,SUM(stage>=3) brief,SUM(stage>=4) completed
            FROM traffic_sessions $where GROUP BY DATE(started_at)",$params);
        $series = array_column($data,null,'day');
        $daysList = [];
        for ($i=0;$i<$days;$i++) {
            $date = $start->modify("+$i days")->format('Y-m-d');
            $daysList[] = ['observed'=>(int)isset($series[$date])] + ($series[$date] ?? ['day'=>$date]) + array_fill_keys(['sessions','views','inquiries','whatsapp','service','work','brief','completed'],0);
        }
        $totals = [];
        foreach (['sessions','views','inquiries','whatsapp','service','work','brief','completed'] as $key) {
            $totals[$key] = (int)array_sum(array_column($data,$key));
        }
        $sources = db()->fetchAll("SELECT source, COUNT(*) sessions, SUM(converted) inquiries FROM traffic_sessions
            $where GROUP BY source ORDER BY sessions DESC",$params);
        $devices = db()->fetchAll("SELECT device,COUNT(*) sessions FROM traffic_sessions $where GROUP BY device ORDER BY sessions DESC",$params);
        $result=compact('daysList','totals','recent','sources','devices');
        if ($detail) {
            $result['groups']=TrafficContext::breakdowns($where,$params);
            $result['journey']=array_map('intval',db()->fetchOne("SELECT
                SUM(estimate_started) starts,SUM(estimate_completed) completions,
                SUM(converted) inquiries,SUM(booked) bookings
                FROM traffic_sessions LEFT JOIN traffic_context ON sid=id $where",$params));
            $result['intent']=db()->fetchOne("SELECT SUM(packages) packages,SUM(checkouts) checkouts,
                SUM(chats) chats,SUM(handoffs) handoffs FROM traffic_sessions JOIN traffic_context ON sid=id $where",$params);
        }
        return $result;
    }
}
