<?php
declare(strict_types=1);
use App\Helpers\PublicContact;
use App\Controllers\Api\DeskSettingsController;
require __DIR__.'/bootstrap.php';
require 'app/Helpers/PublicContact.php';
require 'app/Controllers/Api/DeskSettingsController.php';
function setting($name,$fallback='') { return $GLOBALS['fixture'][$name] ?? $fallback; }
$fixture=['wa_admin_notification_phone'=>'14155550123','site_phone'=>'14155550123','site_email'=>'nope','studio_instagram'=>'javascript:void(0)'];
check(!array_filter(PublicContact::channels()),'No internal recipient or invalid public contacts leak');
$fixture['whatsapp_number']='+92 300 0000000';
$fixture['whatsapp_visibility']='confirmed';
check(PublicContact::channels()['whatsapp_number']==='','Suppress formatted placeholder even when confirmed');
$fixture['whatsapp_number']='+1 415 555 0199';
check(PublicContact::channels()['whatsapp_number']==='14155550199','Normalize owner-confirmed number');
$fixture['whatsapp_visibility']='hidden';
check(PublicContact::channels()['whatsapp_number']==='','Owner can hide the public link');
foreach ([['whatsapp_number'=>'923000000000'],['whatsapp_visibility'=>'confirmed'],['studio_linkedin'=>'http://example.org'],['business_hours'=>"one\ntwo"]] as $field) {
    try {
        DeskSettingsController::validate('general',$field);
        throw new RuntimeException('Accepted invalid field');
    } catch (DomainException) { check(true,'Reject invalid '.array_key_first($field)); }
}
