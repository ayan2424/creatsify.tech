<?php
declare(strict_types=1);
use App\Models\WhatsAppEvents;
use App\Models\ServicePackage;
require __DIR__.'/bootstrap.php';
require 'app/Models/WhatsAppMessage.php';
require 'app/Models/WhatsAppEvents.php';
require 'app/Models/ServicePackage.php';
require 'app/Models/AnalyticsVisit.php';
require 'app/Models/Traffic.php';
foreach (['whatsapp_messages','service_packages','analytics_visits'] as $table) {
    $ddl = db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
}
db()->query('CREATE TEMPORARY TABLE whatsapp_events (message_id VARBINARY(150),event_type VARCHAR(12),occurred_at DATETIME, PRIMARY KEY(message_id,event_type))');
$change = fn($value) => ['value'=>['metadata'=>['phone_number_id'=>'test']] + $value];
$one = ['id'=>'a1','from'=>'101','text'=>['body'=>'Hi']];
$two = ['id'=>'a2','from'=>'102','interactive'=>['list_reply'=>['title'=>'Logo']]];
$batch = ['entry'=>[
    ['changes'=>[$change(['messages'=>[$one,$two]]), $change(['messages'=>[$one]])]],
    ['changes'=>[$change(['statuses'=>[['id'=>'out','status'=>'read'],['id'=>'out','status'=>'sent']]])]]
]];
check(count(WhatsAppEvents::receive($batch,'other')) === 0,'Ignore other account');
check(array_column(WhatsAppEvents::receive($batch,'test'),'message') === ['Hi','Logo'],'Handle interactive replies, multiple changes and messages');
check(!WhatsAppEvents::receive($batch,'test'),'Suppress duplicate alerts');
db()->query("INSERT INTO whatsapp_messages (direction,from_number,to_number,message,message_id) VALUES ('outbound','1','2','Hello','out')");
WhatsAppEvents::reconcile('out');
WhatsAppEvents::receive(['entry'=>[['changes'=>[$change(['statuses'=>[['id'=>'out','status'=>'delivered']]])]]]], 'test');
check(db()->fetchValue("SELECT status FROM whatsapp_messages WHERE message_id='out'")==='read','Early and late receipts preserve read state');
db()->query("INSERT INTO service_packages (title,slug,category_track,price,features) VALUES ('Identity','test','design','123 USD','[]')");
check(str_contains(ServicePackage::chatPrices('logo price'),'123 USD'),'Use live price');
db()->query("UPDATE service_packages SET price='777 USD'");
check(str_contains(ServicePackage::chatPrices('logo price'),'777 USD'),'Read revised price');
db()->query("UPDATE service_packages SET is_active=0");
check(!str_contains(ServicePackage::chatPrices('logo price'),'777 USD'),'Do not quote unpublished packages');
App\Models\AnalyticsVisit::log('/work','127.0.0.1',null,null);
check(db()->fetchValue('SELECT country FROM analytics_visits')===null,'No invented geography');
