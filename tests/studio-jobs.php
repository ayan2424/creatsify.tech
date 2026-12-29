<?php
declare(strict_types=1);
use App\Models\StudioJobs;

require __DIR__.'/bootstrap.php';
require 'app/Models/StudioJobs.php';
StudioJobs::ensure(true);
$key = random_bytes(32);
$email = 'growth-test@example.invalid';
StudioJobs::request($email,'Studio updates');
$row = db()->fetchOne('SELECT * FROM studio_subscribers');
$confirm = StudioJobs::token($row,'confirm',$key);
check(!StudioJobs::redeem($confirm,'unsubscribe',$key),'Opt-in and unsubscribe proofs cannot be exchanged');
check(StudioJobs::redeem($confirm,'confirm',$key) && !StudioJobs::redeem($confirm,'confirm',$key),'Confirmation is single use');
StudioJobs::request($email,'Product news');
check(db()->fetchValue('SELECT segment FROM studio_subscribers')==='Studio updates','Anonymous requests cannot change existing preferences');
$id = (int) db()->insert('studio_campaigns',['body'=>'<tag>','segment'=>'Studio updates','subject'=>'Test']);
check(StudioJobs::approve($id)===1,'Only confirmed subscribers queued');
try {
    StudioJobs::approve($id);
    throw new RuntimeException('Duplicate approval');
} catch (DomainException) { check(true,'Repeated approval cannot queue another copy'); }
$job = db()->fetchOne("SELECT * FROM studio_jobs WHERE kind='campaign'");
$mock = fn($to,$subject,$html,$text)=>$to===$email && str_contains($html,'&lt;tag&gt;') && str_contains($text,'#newsletter-unsubscribe');
check(StudioJobs::delivery($job,$key,$mock)==='submitted','Escape newsletter content and include unsubscribe link');
check(StudioJobs::redeem(StudioJobs::token($row,'unsubscribe',$key),'unsubscribe',$key),'Honor unsubscribe link');
check(StudioJobs::delivery($job,$key,$mock)==='skipped','Check consent again before delivery');
check(StudioJobs::rate($email,1) && !StudioJobs::rate($email,1),'Bind signup limit to address and UTC hour');
db()->query('CREATE TEMPORARY TABLE inquiries (id INT, archived_at DATETIME,created_at DATETIME)');
db()->query('CREATE TEMPORARY TABLE notifications (id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(80),type VARCHAR(32),message TEXT,link VARCHAR(60))');
db()->query('INSERT INTO inquiries VALUES (1,NULL,NOW()),(2,NOW(),NOW())');
$rule = ['event'=>'inquiry','minutes'=>0,'created_at'=>'2021-01-01','id'=>3,'label'=>'Follow up'];
check(StudioJobs::notify($rule,true)===1 && !db()->fetchValue('SELECT COUNT(*) FROM notifications'),'Automation preview excludes archived records and has no side effects');
StudioJobs::notify($rule,false);
StudioJobs::notify($rule,false);
check(db()->fetchValue('SELECT COUNT(*) FROM notifications')===1,'Worker overlap cannot duplicate an internal reminder');
require 'app/Models/BackupVault.php';
db()->query('DELETE FROM studio_jobs');
db()->query('DELETE FROM studio_rules');
StudioJobs::tick();
check((int)db()->fetchValue('SELECT COUNT(*) FROM studio_worker WHERE id=1 AND heartbeat>=UTC_TIMESTAMP()-INTERVAL 5 SECOND')===1,'Idle worker publishes a fresh UTC heartbeat');
