<?php
declare(strict_types=1);
use App\Models\PolicyReports;
require __DIR__.'/bootstrap.php';
db()->query('CREATE TEMPORARY TABLE csp_counts(day_utc DATE, directive VARCHAR(24), hits INT, PRIMARY KEY(day_utc,directive))');
$sample=json_encode(['csp-report'=>['effective-directive'=>'script-src-elem','document-uri'=>'https://example.org/?private=hidden']]);
PolicyReports::receive($sample);
PolicyReports::receive($sample);
PolicyReports::receive(str_replace('script-src-elem','secret',$sample));
PolicyReports::receive(str_repeat('x',18000));
$rows=PolicyReports::recent();
check(count($rows)===1 && $rows[0]['hits']==2 && !str_contains(json_encode($rows),'hidden'),'Only bounded directive counts retained');
check(PolicyReports::directive('null')===null,'Malformed report ignored');
check(!preg_match('~/admin/(demo|login-demo)~i',file_get_contents('config/routes.php')),'No demo login route');
