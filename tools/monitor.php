<?php
declare(strict_types=1);

use App\Helpers\MessageChannel;
use App\Models\{BackupVault,DeliveryQueue,StudioJobs};

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
require $root.'/core/App.php';
new Core\App($root);

// Report categories only. Never return addresses, credentials, queries or exception text.
$checks=['php'=>PHP_VERSION_ID>=80400, 'debugOff'=>!app()->config('app.debug',false),
    'demoOff'=>!env('DEMO_MODE',false)];
$optional=[];
$check=static function(string $name, callable $fn) use (&$checks): void {
    try { $checks[$name]=(bool)$fn(); } catch (Throwable) { $checks[$name]=false; }
};
$check('database',fn()=>(int)db()->fetchValue('SELECT 1')===1);
$check('disk',static function() use ($root): bool {
    $path=$root.'/storage';
    $total=disk_total_space($path);
    return is_writable($path) && $total>0 && disk_free_space($path)>max(536870912,$total*.1);
});
$check('applicationErrors',static function() use ($root): bool {
    if (!is_writable($root.'/storage/logs')) return false;
    $count=0;
    foreach ([time(),time()-86400] as $day) {
        $path=$root.'/storage/logs/application-'.gmdate('Y-m-d',$day).'.log';
        if (!is_file($path) || filemtime($path)<time()-900) continue;
        if (!is_readable($path)) return false;
        $log=new SplFileObject($path);
        if ($log->getSize()>65536) $log->fseek(-65536,SEEK_END);
        while (!$log->eof()) {
            $stamp=strtotime(substr($log->fgets(),0,25));
            if ($stamp>=time()-900 && ++$count>=5) return false;
        }
    }
    return true;
});
$check('worker',fn()=>db()->fetchValue('SELECT TIMESTAMPDIFF(SECOND,heartbeat,UTC_TIMESTAMP()) BETWEEN 0 AND 300 FROM studio_worker WHERE id=1'));
$check('queue',fn()=>!db()->fetchValue("SELECT 1 FROM studio_jobs WHERE
    (state='queued' AND due<UTC_TIMESTAMP()-INTERVAL 15 MINUTE)
    OR (state='processing' AND updated<NOW()-INTERVAL 2 HOUR)
    OR (state IN ('failed','uncertain') AND updated>NOW()-INTERVAL 1 DAY) LIMIT 1"));
if (DeliveryQueue::enabled()) {
    $check('deliveryWorker',fn()=>db()->fetchValue('SELECT TIMESTAMPDIFF(SECOND,heartbeat,NOW()) BETWEEN 0 AND 300 FROM delivery_worker WHERE id=1'));
    $check('staffAlerts',fn()=>!db()->fetchValue("SELECT 1 FROM delivery_jobs WHERE
        (state IN ('queued','processing','retry') AND COALESCE(next_at,updated_at)<NOW()-INTERVAL 15 MINUTE)
        OR (state IN ('uncertain','rejected','paused') AND updated_at>NOW()-INTERVAL 1 DAY) LIMIT 1"));
}
$check('backupSchedule',static function() use (&$optional): bool {
    $cadence=db()->fetchValue('SELECT cadence FROM studio_worker WHERE id=1');
    $optional['backupConfigured']=BackupVault::ready();
    $optional['backupScheduled']=$cadence!=='off';
    if ($cadence==='off') return true;
    $maxAge=['daily'=>26,'weekly'=>170,'monthly'=>746][$cadence] ?? 0;
    if (!$maxAge || !BackupVault::ready()) return false;
    $vault=realpath((string)env('BACKUP_DIR'));
    if (!$vault || disk_free_space($vault)<max(536870912,disk_total_space($vault)*.1)) return false;
    $file=BackupVault::files()[0] ?? null;
    if (!$file || $file['size']<64) return false;
    $age=time()-filemtime(BackupVault::path($file['name']));
    return $age>=0 && $age<=$maxAge*3600;
});
$check('providers',static function() use (&$optional): bool {
    $optional['smtp']=!in_array(setting('smtp_host',''),['','localhost'],true);
    $optional['sms']=MessageChannel::ready('sms');
    $optional['whatsapp']=MessageChannel::ready('whatsapp');
    $optional['newsletter']=StudioJobs::ready();
    if (env('NEWSLETTER_ENABLED',false)===true && !$optional['newsletter']) return false;
    // An unused inbox can have no schema until the first dispatch.
    if (!db()->fetchValue("SHOW TABLES LIKE 'inbox_dispatch'")) return true;
    return !db()->fetchValue("SELECT 1 FROM inbox_dispatch WHERE
        (state IN ('uncertain','failed') AND updated_at>NOW()-INTERVAL 1 HOUR)
        OR (state='pending' AND updated_at<NOW()-INTERVAL 15 MINUTE) LIMIT 1");
});
echo json_encode(compact('checks','optional'),JSON_THROW_ON_ERROR)."\n";
