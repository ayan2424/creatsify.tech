<?php
declare(strict_types=1);
namespace App\Helpers {
    final class NotificationDispatcher {
        public static int $attempts = 0;
        public function dispatchNewInquiry(array $row): void { ++self::$attempts; }
    }
}
namespace {
    use App\Controllers\Api\EstimateController;
    use App\Controllers\ContactController;
    use App\Models\ScopeEstimate;
    use Core\Request;
    require __DIR__.'/bootstrap.php';
    require 'core/Request.php';
    require 'core/Response.php';
    if (env('TURNSTILE_SECRET','')) throw new RuntimeException('Disable external verification for the isolated fixture');
    function auth() { return false; }
    function session() {
        return new class {
            function get($key,$fallback){return $fallback;}
            function set($key,$value){}
            function remove($key){}
        };
    }
    ob_start();
    session_id('local-estimate');
    foreach (['inquiries','service_packages'] as $table) {
        db()->query(str_replace("CREATE TABLE","CREATE TEMPORARY TABLE",db()->fetchOne("SHOW CREATE TABLE $table")["Create Table"]));
    }
    db()->query('CREATE TEMPORARY TABLE inquiry_history (id INT)');
    db()->query('CREATE TEMPORARY TABLE intake_receipts (request_key CHAR(64) PRIMARY KEY,reference VARCHAR(80)) ENGINE=InnoDB');
    db()->insert('service_packages',['id'=>1, 'title'=>'Launch', 'slug'=>'launch', 'features'=>"A\nB", 'price'=>'$299.50']);
    $_SERVER['REQUEST_METHOD']='POST';
    $_SERVER['REQUEST_URI']='/api/v1/estimate';
    $_POST=['estimate'=>['package'=>1,'extras'=>['brand'],'total'=>1], 'message'=>'Build a shop <img src="bad">', 'timeline'=>'Late April'];
    $api = new EstimateController();
    $preview = fn()=>$api->preview(new Request());
    $first = json_decode($preview()->getContent(),true)['estimate'];
    check($first['totalCents']===44950 && $first['features']===['A','B'], 'CMS cents and selected extras override forged total');
    check(strtotime($first['expires']) - strtotime($first['issued'])===14*86400, 'Estimate expires in fourteen days');
    $bundle = ScopeEstimate::calculate(['package'=>0,'extras'=>['web','brand']]);
    check($bundle['total']==='$425' && str_contains($bundle['delivery'],'10 days'), 'Existing discount and delivery rules');
    $_POST['estimate'] += $first;
    $_POST['pdf'] = true;
    session_id('other-session');
    check($preview()->getStatusCode()===409,'Another session cannot reuse an estimate');
    session_id('local-estimate');
    $pdf = $preview();
    check($pdf->getHeader('Cache-Control')==='private, no-store' && str_starts_with($pdf->getContent(),'%PDF-')
        && str_starts_with($pdf->getHeader('Content-Disposition'),'attachment;'), 'Private PDF without contact or signup');
    $_POST['estimate']['issued']='2020-01-01';
    check($preview()->getStatusCode()===409, 'Expired estimates require refresh');
    $_POST['estimate']['issued']=$first['issued'];
    db()->query("UPDATE service_packages SET price='$401+'");
    check($preview()->getStatusCode()===409, 'PDF refuses changed price');
    $_POST += ['name'=>'Visitor', 'email'=>'visitor@example.invalid', 'request_id'=>'local-estimate-request'];
    $_SERVER['REQUEST_URI']='/api/contact';
    $submit = fn()=>(new ContactController())->submit(new Request());
    check($submit()->getStatusCode()===409 && !(int)db()->fetchValue('SELECT COUNT(*) FROM inquiries'), 'Rate change blocks inquiry without consuming receipt');
    $_POST['pdf']=false;
    $_POST['estimate']=json_decode($preview()->getContent(),true)['estimate'];
    check($submit()->getStatusCode()===200,'Refreshed estimate can be submitted');
    db()->query('UPDATE service_packages SET is_active=0');
    check($preview()->getStatusCode()===409,'Hidden package blocked');
    check($submit()->getStatusCode()===200 && (int)db()->fetchValue('SELECT COUNT(*) FROM inquiries')===1
        && App\Helpers\NotificationDispatcher::$attempts===1, 'Lost-response retry dispatches only once');
    $snapshot=json_decode(db()->fetchValue('SELECT estimate_json FROM inquiries'),true);
    check($snapshot['total']==='From $551' && $snapshot['scope']===$_POST['message'] && $snapshot['timing']==='Late April', 'Immutable structured CRM brief preserves minimum price and timing');
    foreach (['duplicate'=>['brand','brand'],'unknown'=>['unknown'],'nested'=>[[]]] as $kind=>$extras) {
        $_POST['estimate']=['extras'=>$extras];
        check($preview()->getStatusCode()===422,"Reject $kind extras");
    }
}
