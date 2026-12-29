<?php
declare(strict_types=1);
use App\Models\Traffic;
require __DIR__.'/bootstrap.php';
require 'app/Models/Traffic.php';
db()->query('CREATE TEMPORARY TABLE traffic_sessions (
    id CHAR(32) PRIMARY KEY, started_at DATETIME, last_seen DATETIME, source VARCHAR(12), device VARCHAR(12),
    views INT, stage INT, converted INT, whatsapp INT)');
foreach (['pageview','service','work','brief','accepted','accepted','whatsapp','whatsapp'] as $event) {
    Traffic::save('one','search','mobile',$event);
}
foreach (['pageview','brief','service','work','accepted'] as $event) {
    Traffic::save('two','social','desktop',$event);
}
Traffic::save('three','search','desktop','pageview');
$report = Traffic::report(7,'','');
check(count($report['daysList']) === 7 && $report['totals']['sessions'] === 3, 'Seven day series with three sessions');
check($report['totals']['inquiries'] === 2 && $report['totals']['completed'] === 1, 'Count direct and ordered conversions separately');
check($report['totals']['whatsapp'] === 1, 'Do not double count outbound clicks');
check(Traffic::report(14,'search','mobile')['totals']['sessions'] === 1,'Apply source and device together');
check(Traffic::report(30,'social','tablet')['totals']['sessions'] === 0,'Empty cohort reports zero');
check(Traffic::device('Android Tablet')==='tablet','Tablet detection');
check(Traffic::report(7,'search','',true)===['recent'=>2],'Live count respects filters and omits trend queries');
check(array_sum(array_column($report['devices'],'sessions'))===3,'Every session belongs to one device group');
check(Traffic::report(7,'social','')['devices'][0]['device']==='desktop','Apply source selection to the device chart');
$previous=Traffic::report(3,'','',false,new DateTimeImmutable('yesterday'));
check(count($previous['daysList'])===3 && $previous['totals']['sessions']===0,'Custom comparison period excludes sessions after its end date');
