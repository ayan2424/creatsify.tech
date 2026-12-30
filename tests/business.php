<?php
declare(strict_types=1);
use App\Models\BusinessReport;
require __DIR__.'/bootstrap.php';
require 'app/Models/BusinessReport.php';

db()->query("CREATE TEMPORARY TABLE inquiries (created_at DATETIME,archived_at DATETIME)");
db()->query("CREATE TEMPORARY TABLE crm_clients (created_at DATETIME,inquiry_id INT)");
db()->query("CREATE TEMPORARY TABLE agency_projects (created_at DATETIME,delivered_at DATETIME,status VARCHAR(20))");
db()->query("CREATE TEMPORARY TABLE chat_messages (id INT,session_id INT,sender_type VARCHAR(20),created_at DATETIME)");
db()->query("INSERT INTO inquiries VALUES ('2025-12-29',NULL),('2026-01-01',NULL),('2026-01-01',NOW()),('2026-01-03',NULL)");
db()->query("INSERT INTO crm_clients VALUES ('2026-01-01',1),('2026-01-01',NULL)");
db()->query("INSERT INTO agency_projects VALUES ('2025-12-14','2026-01-01','delivered'),('2026-01-02',NULL,'planning')");
db()->query("INSERT INTO chat_messages VALUES (1,1,'admin','2025-12-22'),(2,1,'admin','2026-01-01'),
    (3,2,'bot','2026-01-01'),(4,2,'admin','2026-01-02')");
$now=new DateTimeImmutable('2026-01-02');
$weeks=BusinessReport::periods('week',$now);
$months=BusinessReport::periods('month',$now);
check($weeks[0]===['from'=>'2025-12-29','to'=>'2026-01-02','leads'=>2,'transfers'=>1,'started'=>1,
    'delivered'=>1,'replies'=>1],'ISO week crosses year and excludes future, archived and duplicate replies');
check(count($months)===6 && $months[0]['leads']===1 && $months[1]['leads']===1 && $months[2]['leads']===0,
    'Month boundaries preserve periods without events');
check($months[0]['delivered']===1 && $months[1]['started']===1 && $months[1]['delivered']===0,
    'Delivery and creation use different dates');
