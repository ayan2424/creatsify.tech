<?php
declare(strict_types=1);
use App\Models\SearchSettings;
use App\Controllers\Api\DeskSettingsController;

require __DIR__.'/bootstrap.php';
require 'app/Models/SearchSettings.php';
require 'app/Controllers/Api/DeskSettingsController.php';
SearchSettings::ensure(true);
$paths = SearchSettings::STATIC_PAGES;
SearchSettings::save('/blog',['title'=>'News','canonical'=>'/services'],0,$paths);
check(SearchSettings::read('/blog')['title']==='News' && SearchSettings::excluded()===['/blog'],'Published canonical aliases are excluded from the sitemap');
$reject = function(callable $update,string $message) {
    try {
        $update();
        throw new RuntimeException($message);
    } catch (DomainException) { check(true,$message); }
};
$reject(fn()=>SearchSettings::save('/blog',['title'=>'Stale'],0,$paths),'Reject stale search edits');
$reject(fn()=>SearchSettings::save('/services',['redirect'=>'//elsewhere.test'],0,$paths),'Redirects stay on published internal pages');
SearchSettings::save('/blog',['redirect'=>'/services'],1,$paths);
$reject(fn()=>SearchSettings::save('/services',['redirect'=>'/blog'],0,$paths),'Prevent redirect loops');
SearchSettings::save('/blog',['noindex'=>true],2,$paths);
check(SearchSettings::excluded()===['/blog'],'Noindex takes effect independently of redirect rules');
SearchSettings::save('site',['siteInstall'=>false,'adminInstall'=>true],0,$paths);
check(SearchSettings::read('site')['siteInstall']===false && SearchSettings::read('site')['adminInstall']===true,'Independent app install prompts');
$reject(fn()=>DeskSettingsController::validate('general',['smtp_host'=>'bad.example']),'Settings groups prevent unrelated writes');
$reject(fn()=>DeskSettingsController::validate('mail',['smtp_from_name'=>"Trusted\nBcc: test@example.invalid"]),'Reject multiline SMTP identity');
$reject(fn()=>DeskSettingsController::validate('sms',['sms_gateway'=>'unknown']),'SMS gateway allowlist');
check(DeskSettingsController::validate('mail',['smtp_pass'=>'','smtp_host'=>'mail.example.test'])===['smtp_host'=>'mail.example.test'],'Keep blank credential fields out of writes');
function setting($key,$default=null){return in_array($key,['smtp_pass','wa_access_token','sms_twilio_token'])?'fixture-secret':$default;}
$form = DeskSettingsController::form();
check(!str_contains(json_encode($form),'fixture-secret') && $form['secrets']['smtp_pass']===true,'Only secret presence reaches the settings UI');
