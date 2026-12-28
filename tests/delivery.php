<?php
declare(strict_types=1);
use App\Models\DeliveryQueue;
use App\Helpers\StaffAlerts;
require __DIR__.'/bootstrap.php';
require 'app/Models/DeliveryQueue.php';
require 'app/Helpers/StaffAlerts.php';
require 'app/Helpers/Mailer.php';
db()->query("CREATE TEMPORARY TABLE delivery_jobs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, delivery_key CHAR(64) UNIQUE, channel VARCHAR(16),
    event_name VARCHAR(32), record_id BIGINT, destination CHAR(64), state VARCHAR(20) DEFAULT 'queued',
    attempts INT DEFAULT 0, next_at DATETIME,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
db()->query('CREATE TEMPORARY TABLE delivery_worker (id INT PRIMARY KEY, heartbeat DATETIME)');
foreach ([1,1,2,3,4] as $id) DeliveryQueue::queue('inquiry',$id,'email','demo@example.invalid');
check(DeliveryQueue::overview()['pending']['jobs']==4,'One job for each event and destination');
$count = DeliveryQueue::tick(fn($job)=>match ((int)$job['record_id']) {
    1=>'submitted', 2=>'paused', 3=>'retry', 4=>throw new RuntimeException('mock timeout'),
});
check($count===4 && DeliveryQueue::overview()['worker']['age']<5,'Record worker heartbeat');
check(DeliveryQueue::tick(fn()=>'submitted')===0,'Back off after a rate limit and quarantine unknown outcomes');
$job = static fn($n)=>db()->fetchOne('SELECT * FROM delivery_jobs WHERE record_id=?',[$n]);
check(!DeliveryQueue::resume((int)$job(4)['id']) && DeliveryQueue::resume((int)$job(2)['id']),'Allow resume for paused jobs only');
for ($i=0;$i<3;$i++) {
    db()->query("UPDATE delivery_jobs SET next_at=NOW() WHERE state='retry'");
    DeliveryQueue::tick(fn($row)=>$row['record_id']==3?'retry':'submitted');
}
check($job(3)['state']==='rejected' && $job(3)['attempts']==4 && $job(2)['state']==='submitted','Bound retries and submit resumed alerts once');
db()->query("UPDATE delivery_jobs SET state='processing',updated_at=NOW()-INTERVAL 11 MINUTE WHERE record_id=1");
check(DeliveryQueue::tick(fn()=>'submitted')===0 && $job(1)['state']==='uncertain','Stalled worker cannot trigger a second send');
check(StaffAlerts::classify(['http_code'=>429])==='retry' && StaffAlerts::classify(['http_code'=>503])==='uncertain'
    && StaffAlerts::classify(['http_code'=>401])==='paused','Provider outcomes map to safe retry states');
$class = new ReflectionClass(App\Helpers\Mailer::class);
$client = $class->newInstanceWithoutConstructor();
$read = $class->getMethod('readSmtp');
$socket = fopen('php://temp','w+');
fwrite($socket,"250-mail.test\r\n250 OK\r\n535 Invalid\r\n");
rewind($socket);
check(str_contains($read->invoke($client,$socket,[250]),'OK'),'Accept complete multiline SMTP response');
try {
    $read->invoke($client,$socket,[235]);
    throw new LogicException('Rejected SMTP command reported as sent');
} catch (RuntimeException) { check(true,'Reject SMTP authentication errors'); }
