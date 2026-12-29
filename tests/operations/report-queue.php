<?php
declare(strict_types=1);
use App\Models\DeskExports;
require dirname(__DIR__).'/bootstrap.php';
foreach (['core/Response','core/CsvResponse','app/Helpers/DeskReport','app/Helpers/DeskAccess',
          'app/Helpers/DeskRows','app/Models/DeskExports'] as $class) require "$class.php";
function auth_id(): int {return 123;}
function auth(): array {return ['role'=>'admin','id'=>auth_id()];}

DeskExports::ensure();
foreach (['desk_exports','crm_clients'] as $table) {
    $ddl=db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
for ($n=0; $n<1100; $n++) {
    db()->query('INSERT INTO crm_clients(name,email) VALUES (?,?)',["Test $n","test$n@example.invalid"]);
}
foreach (['csv','xlsx','pdf'] as $format) {
    $token=bin2hex(random_bytes(16));
    $file=DeskExports::path($token);
    try {
        $criteria=json_encode(['columns'=>['name','email']]);
        db()->query("INSERT INTO desk_exports (user_id,token,section,format,criteria,total,expires)
            VALUES (?,?, 'clients',?,?,1100,DATE_ADD(NOW(),INTERVAL 1 HOUR))",[auth_id(),$token,$format,$criteria]);
        DeskExports::generate(DeskExports::find('clients',$token));
        $job=DeskExports::find('clients',$token);
        check($job['state']==='ready' && (int)$job['processed']===1100 && DeskExports::fresh($job),
            "Complete queued $format export across 500-row batches");
        $header=file_get_contents($file,false,null,0,5);
        check(match($format){
            'csv'=>count(file($file))===1101,
            'xlsx'=>str_starts_with($header,'PK'),
            'pdf'=>$header==='%PDF-',
        }, "Read $format report");
    } finally {
        if (is_file($file)) unlink($file);
    }
}
