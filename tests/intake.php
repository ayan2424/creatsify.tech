<?php
declare(strict_types=1);

namespace App\Helpers {
    class NotificationDispatcher {
        public static int $attempts=0;
        public function dispatchNewInquiry(array $row): void {
            ++self::$attempts;
            throw new \RuntimeException('Simulated outage');
        }
        public function dispatchSupportTicket(array $row,array $client): void {
            $this->dispatchNewInquiry($row);
        }
    }
}
namespace {
    require __DIR__.'/bootstrap.php';
    foreach (['core/Request','core/Response','app/Helpers/Intake','app/Models/Inquiry','app/Models/CrmTicket',
        'app/Controllers/ContactController','app/Controllers/SupportController'] as $file) require "$file.php";
    function session() {
        return new class {
            function get($key,$fallback){return $fallback;}
            function set($key,$value){}
        };
    }
    function audit_log(...$args) {}
    if (env('TURNSTILE_SECRET','')) throw new RuntimeException('Use the isolated test environment with Turnstile off');
    foreach (['inquiries','crm_clients','crm_tickets'] as $table) {
        $ddl=db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
        db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
    }
    db()->query('CREATE TEMPORARY TABLE intake_receipts (request_key CHAR(64) PRIMARY KEY,reference VARCHAR(80)) ENGINE=InnoDB');
    $_SERVER['REQUEST_METHOD']='POST';
    $_POST=['name'=>'Test','email'=>'test@example.invalid','request_id'=>'12345678-1234-1234-1234-123456789012',
        'support_type'=>'general_support','offering_type'=>'service','offering_name'=>'Project','subject'=>'Help','message'=>'Please reply'];
    foreach (['contact'=>new App\Controllers\ContactController(),'support'=>new App\Controllers\SupportController()] as $scope=>$handler) {
        $_SERVER['REQUEST_URI']='/api/'.$scope;
        $first=$handler->submit(new Core\Request());
        $retry=$handler->submit(new Core\Request());
        check($first->getStatusCode()===200 && $retry->getStatusCode()===200,"Acknowledge $scope retries during provider outage");
    }
    foreach (['inquiries','crm_clients','crm_tickets'] as $table) {
        check((int)db()->fetchValue("SELECT COUNT(*) FROM $table")===1,"One $table record after retry");
    }
    check(App\Helpers\NotificationDispatcher::$attempts===2,'Dispatch only once per accepted record');
    $key=App\Helpers\Intake::key('contact','recovery-test-key',[]);
    App\Helpers\Intake::begin($key);
    db()->rollback();
    check(App\Helpers\Intake::begin($key)===null,'Rolled back intake can be retried');
    db()->rollback();
}
