<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\AiPolicy;
use App\Helpers\ReplyDraft;
function audit_log(...$args): void {}
AiPolicy::read();
foreach(['ai_policy','ai_daily'] as $name) {
    db()->query("CREATE TEMPORARY TABLE tmp_$name LIKE $name");
    db()->query("ALTER TABLE tmp_$name RENAME TO $name");
}
$model=AiPolicy::read()['model'];
$mock=fn()=>['usage'=>['total_tokens'=>18],'choices'=>[['message'=>['content'=>'Explore /services for web development.']]]];
check(AiPolicy::attempt($model,$mock)===null && !AiPolicy::read()['used'],'External requests disabled by default');
AiPolicy::save(['provider'=>'openai','model'=>$model,'daily'=>2]);
check(AiPolicy::attempt($model,fn()=>throw new RuntimeException('timeout'))===null,'Timeout falls back');
check(AiPolicy::attempt($model,$mock)!==null,'Valid public draft');
check(AiPolicy::attempt($model,$mock)===null,'Reject exhausted budget');
$p=AiPolicy::read();
check($p['fallbacks']==1 && $p['tokens']==18 && $p['used']==2,'Count usage including timeout');
check(!preg_match('/example|12345|secret/i',ReplyDraft::redact('user@example.com +1234567890 token=secret')),'Remove contact and credential values');
try {AiPolicy::save(['provider'=>'openai','model'=>'not approved','daily'=>20]);throw new RuntimeException('Model accepted');}
catch(DomainException){check(true,'Reject unapproved models');}
