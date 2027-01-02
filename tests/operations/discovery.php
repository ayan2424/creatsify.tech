<?php
declare(strict_types=1);
use App\Models\{Discovery,StudioJobs};
use App\Portal\Support;

// Like operations/recovery.php, only use an explicitly selected, disposable local socket.
// Two connections must see the same rows, so use a random schema and no site configuration.
if (PHP_SAPI!=='cli' || getenv('CREATSIFY_LOCAL_TEST')!=='1' || !getenv('MYSQL_UNIX_PORT')) exit(1);
$socket=realpath(getenv('MYSQL_UNIX_PORT'));
if (!$socket || realpath(ini_get('pdo_mysql.default_socket'))!==$socket) throw new RuntimeException('Set pdo_mysql.default_socket to MYSQL_UNIX_PORT');
require dirname(__DIR__,2).'/core/Database.php';
spl_autoload_register(static function(string $class): void {
    if (str_starts_with($class,'Core\\')) require dirname(__DIR__,2).'/core/'.substr($class,5).'.php';
    if (str_starts_with($class,'App\\')) require dirname(__DIR__,2).'/app/'.str_replace('\\','/',substr($class,4)).'.php';
});
function db(): Core\Database {
    static $db;
    return $db ??= new Core\Database(['host'=>'localhost','database'=>'information_schema','username'=>getenv('USER')]);
}
function session(): Core\Session {
    static $session;
    $_SESSION ??= [];
    return $session ??= (new ReflectionClass(Core\Session::class))->newInstanceWithoutConstructor();
}
function route(array $body=[],string $method='POST'): Core\Response {
    $router=new Core\Router();
    require dirname(__DIR__,2).'/config/portal.php';
    $_POST=$body;
    $_SERVER['REQUEST_METHOD']=$method;
    $_SERVER['REQUEST_URI']='/api/v1/discovery';
    return $router->dispatch(new Core\Request());
}
function env(string $key,mixed $default=null): mixed {return $_ENV[$key]??$default;}
function setting(string $key,mixed $default=null): mixed {return $_ENV[$key]??$default;}
function check(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
function rejected(callable $fn,string $label): void {
    try { $fn(); } catch (DomainException) { check(true,$label); return; }
    throw new RuntimeException($label);
}
final class TestMailbox {
    public static array $messages=[];
    public function send(string $to,string $subject,string $html,string $text): bool {
        self::$messages[$to]=explode('#confirm=',$text)[1];
        return true;
    }
}
if (!class_alias(TestMailbox::class,App\Helpers\Mailer::class)) throw new RuntimeException('Cannot install mock mailbox');
function linkFor(string $email): string {
    TestMailbox::$messages=[];
    $response=route(['action'=>'request','email'=>$email]);
    if ($response->getStatusCode()!==200 || StudioJobs::tick()!==1) throw new RuntimeException('Booking email was not queued');
    $job=db()->fetchOne('SELECT * FROM studio_jobs ORDER BY id DESC LIMIT 1');
    $token=TestMailbox::$messages[$email]??'';
    check($job['state']==='submitted' && $token && !str_contains(json_encode($job),$token),'Private link delivered only to the mock mailbox');
    return $token;
}
if (($argv[1]??'')==='race') {
    [$schema,$access,$start]=json_decode(fgets(STDIN),true);
    if (!preg_match('/^discovery_[a-f0-9]{16}$/D',$schema)) exit(1);
    db()->query("USE $schema");
    echo "ready\n";
    try {
        Discovery::calendar($access,'book',['starts'=>$start,'revision'=>0]);
        echo "booked\n";
    } catch (DomainException $e) {
        echo $e->getCode()===409?"collision\n":"error\n";
    }
    exit;
}
$schema='discovery_'.bin2hex(random_bytes(8));
db()->query("CREATE DATABASE $schema CHARACTER SET utf8mb4");
try {
    db()->query("USE $schema");
    foreach (['portal_attachments','portal_feedback','portal_seen'] as $name) db()->query("CREATE TABLE $name(id INT)");
    db()->query('CREATE TABLE portal_alerts(client_id INT,body TEXT,starts BIGINT)');
    db()->query('CREATE TABLE portal_slots(starts BIGINT PRIMARY KEY, client_id INT, topic VARCHAR(160), revision INT DEFAULT 0) ENGINE=InnoDB');
    db()->query('CREATE TABLE crm_clients(id INT PRIMARY KEY, name TEXT, company TEXT)');
    db()->query('CREATE TABLE inquiries(id INT PRIMARY KEY, name TEXT, company TEXT,email VARCHAR(150),status VARCHAR(20),archived_at DATETIME)');
    db()->query("INSERT INTO inquiries VALUES(1,'Alice',NULL,'a@example.invalid','new',NULL),(2,'Bob',NULL,'b@example.invalid','new',NULL)");
    db()->query("INSERT INTO crm_clients VALUES(1,'Client',NULL)");
    Support::ensure();
    Support::ensure();
    Discovery::ensure();
    StudioJobs::ensure();
    check(!Discovery::ready(),'Disabled by default');
    $key=bin2hex(random_bytes(32));
    $_ENV=['APP_URL'=>'https://example.invalid','DISCOVERY_ENABLED'=>true,'DISCOVERY_KEY'=>$key,
        'smtp_host'=>'smtp.example.invalid','smtp_from_email'=>'sender@example.invalid','smtp_encryption'=>'tls'];
    check(!Discovery::ready(),'Stale worker disables requests');
    db()->query('UPDATE studio_worker SET heartbeat=UTC_TIMESTAMP()');
    check(Discovery::ready(),'Recent worker and secure SMTP configuration');
    $_ENV['smtp_encryption']='none';
    check(!Discovery::ready(),'Refuse insecure mail');
    $_ENV['smtp_encryption']='tls';
    $status=route([],'GET');
    check($status->getStatusCode()===200 && $status->getHeader('Cache-Control')==='private, no-store' &&
        json_decode($status->getContent(),true)===['ready'=>true,'capacity'=>null],'Public status omits slots and private data');
    $request=['action'=>'request','email'=>'a@example.invalid'];
    check(route($request)->getStatusCode()===419,'CSRF protects booking requests');
    $_SERVER['HTTP_X_CSRF_TOKEN']=session()->token();
    check(route($request+['_hp_check'=>'spam'])->getStatusCode()===200 && !db()->fetchValue('SELECT COUNT(*) FROM studio_jobs'),'Honeypot drops requests');
    $_GET=$request;
    check(route([],'HEAD')->getStatusCode()===200 && !db()->fetchValue('SELECT COUNT(*) FROM studio_jobs'),'HEAD cannot queue mail');
    $_GET=[];
    check(route(['action'=>'view','access'=>'invalid'])->getStatusCode()===403,'Private calendar rejects unsigned visitors');
    Discovery::request('unknown@example.invalid');
    check(!db()->fetchValue('SELECT COUNT(*) FROM studio_jobs'),'No link without an inquiry');
    Discovery::request('b@example.invalid');
    db()->query("UPDATE studio_jobs SET due=UTC_TIMESTAMP()-INTERVAL 1 HOUR");
    check(StudioJobs::tick()===1 && !TestMailbox::$messages && db()->fetchValue('SELECT state FROM studio_jobs')==='skipped','Worker skips stale requests');
    Discovery::request('b@example.invalid');
    db()->insert('inbox_suppression',['address'=>App\Models\InboxDispatch::address('b@example.invalid'),'reason'=>'bounce']);
    check(StudioJobs::tick()===1 && !TestMailbox::$messages,'Worker checks suppression before dispatch');
    db()->query('DELETE FROM inbox_suppression');
    $expired=linkFor('a@example.invalid');
    db()->query('UPDATE discovery_calls SET expires=0');
    rejected(fn()=>Discovery::confirm($expired,$key),'Expired confirmation rejected');
    $access=[];
    foreach (['a@example.invalid','b@example.invalid'] as $email) {
        $token=linkFor($email);
        rejected(fn()=>Discovery::confirm($token,str_repeat('x',32)),'Reject invalid signature');
        $confirmed=route(['action'=>'confirm','token'=>$token]);
        $access[]=json_decode($confirmed->getContent(),true)['access'];
        rejected(fn()=>Discovery::confirm($token,$key),'No link replay');
    }
    Discovery::request('b@example.invalid');
    check(StudioJobs::tick()===0,'Limit email requests per address');
    $s=(intdiv(time(),1800)+50)*1800;
    foreach ([$s,$s+1800,$s+3600] as $start) Support::slots(['kind'=>'publish','starts'=>$start]);
    db()->beginTransaction();
    db()->fetchValue('SELECT starts FROM portal_slots WHERE starts=? FOR UPDATE',[$s]);
    foreach ($access as $n=>$secret) {
        $processes[$n]=proc_open([PHP_BINARY,'-d','pdo_mysql.default_socket='.$socket,__FILE__,'race'],
            [['pipe','r'],['pipe','w'],STDERR],$pipes);
        fwrite($pipes[0],json_encode([$schema,$secret,$s])."\n");
        fclose($pipes[0]);
        $readers[$n]=$pipes[1];
    }
    foreach ($readers as $reader) if (fgets($reader)!=="ready\n") throw new RuntimeException('Race worker unavailable');
    usleep(80000);
    db()->commit();
    foreach ($readers as $n=>$reader) {
        $outcomes[$n]=trim(stream_get_contents($reader));
        fclose($reader);
        if (proc_close($processes[$n])!==0) throw new RuntimeException('Race worker failed');
    }
    check(in_array('booked',$outcomes,true) && in_array('collision',$outcomes,true),'Two simultaneous claims produce one booking and one conflict');
    $staff=Support::slots(null);
    check($staff[0]['discovery_id'] && $staff[0]['topic']==='Discovery call' && $staff[0]['email'],'Staff calendar links prospect and inquiry');
    $winner=$access[array_search('booked',$outcomes,true)];
    $loser=$access[array_search('collision',$outcomes,true)];
    $response=route(['action'=>'view','access'=>$winner]);
    $event=json_decode($response->getContent(),true)['event'];
    check($response->getStatusCode()===200 && $response->getHeader('Cache-Control')==='private, no-store','Authorized calendar route disables caching');
    check($event['starts']===$s && !Discovery::calendar($loser,'view')['event'] && count(Support::openings())===2,'Isolated calendar and shared availability');
    rejected(fn()=>Support::slots(['kind'=>'withdraw','starts'=>$s]),'Staff cannot withdraw booked time');
    rejected(fn()=>Support::book(1,['starts'=>$s,'topic'=>'Test']),'Client cannot claim discovery slot');
    Support::book(1,['starts'=>$s+1800,'topic'=>'Test']);
    rejected(fn()=>Discovery::calendar($winner,'move',['starts'=>$s+1800,'revision'=>1]),'Prospect cannot claim client slot');
    check(Discovery::calendar($winner,'view')['event']===$event,'Failed move preserves appointment');
    $move=Discovery::calendar($winner,'move',['starts'=>$s+3600,'revision'=>1])['event'];
    preg_match('/UID:([^\r]+)/',$event['ics'],$matches);
    check(str_contains($move['ics'],$matches[0]) && str_contains($move['ics'],'SEQUENCE:2') &&
        str_contains($move['ics'],'DTSTART:'.gmdate('Ymd\THis\Z',$s+3600)) &&
        str_contains($move['ics'],'DTEND:'.gmdate('Ymd\THis\Z',$s+5400)),'UTC calendar update preserves UID and duration');
    rejected(fn()=>Discovery::calendar($winner,'cancel',['revision'=>1]),'Stale cancellation rejected');
    $cancel=Discovery::calendar($winner,'cancel',['revision'=>2])['event'];
    check(str_contains($cancel['ics'],'STATUS:CANCELLED') && str_contains($cancel['ics'],$matches[0]) &&
        str_contains($cancel['ics'],'SEQUENCE:3') && count(Support::openings())===2,'Cancellation updates calendar and releases slot');
    db()->query('UPDATE inquiries SET archived_at=NOW()');
    rejected(fn()=>Discovery::calendar($winner,'book',['revision'=>3,'starts'=>$s]),'Archived inquiries cannot make new bookings');
    db()->query("UPDATE inquiries SET email='changed@example.invalid'");
    rejected(fn()=>Discovery::calendar($winner,'view'),'Email changes revoke access');
    db()->query("UPDATE inquiries SET email=IF(id=1,'a@example.invalid','b@example.invalid')");
    db()->query('UPDATE discovery_calls SET access_until=0');
    rejected(fn()=>Discovery::calendar($winner,'view'),'Expired management session rejected');
    $data=['kind'=>'capacity','start_day'=>gmdate('Y-m-d',time()+86400),'expires'=>time()+300,'openings'=>3];
    check(Discovery::capacity($data)['openings']===3 && count(Support::openings())===2,'Project capacity independent of slots');
    check(!Discovery::capacity(['kind'=>'hide_capacity']),'Staff can hide capacity immediately');
    Discovery::capacity($data);
    db()->query('UPDATE project_capacity SET expires=0');
    check(!Discovery::capacity(),'Stale capacity hidden');
    rejected(fn()=>Discovery::capacity(['expires'=>0]+$data),'Reject past expiry');
} finally {
    db()->rollback();
    db()->query("DROP DATABASE $schema");
}
