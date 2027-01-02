<?php
declare(strict_types=1);
use App\Helpers\DeskAccess;
use App\Models\{AgencyProject,CrmClient,DeliveryQueue,DeskPage,DeskSearch,Inquiry,Notification,Traffic};
use Core\{Request,Response,Router,CsvResponse};

require __DIR__.'/desk-auth.php';
require __DIR__.'/desk-lists.php';
require __DIR__.'/desk-growth.php';
require __DIR__.'/desk-operations.php';
require __DIR__.'/desk-billing.php';
require __DIR__.'/desk-payments.php';
require __DIR__.'/desk-delivery.php';
require __DIR__.'/desk-seo.php';
require __DIR__.'/desk-cms.php';
require __DIR__.'/desk-inbox.php';
require __DIR__.'/desk-settings.php';

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']], function(Router $r) {
    $r->get('/assistant',[\App\Controllers\Api\StaffAssistantController::class,'handle']);
    $r->post('/assistant',[\App\Controllers\Api\StaffAssistantController::class,'handle']);
    $r->get('/traffic',static function(Request $request){
        if (!DeskAccess::can('analytics.view')) return Response::json(['error'=>'Analytics access required.'],403);
        $from = (string)$request->get('from','');
        $until = (string)$request->get('to','');
        $days = (int)$request->get('days',7);
        if (!in_array($days,[7,14,30],true)) $days=7;
        $end = new DateTimeImmutable('today');
        if ($from!=='' || $until!=='') {
            $a=DateTimeImmutable::createFromFormat('!Y-m-d',$from);
            $b=DateTimeImmutable::createFromFormat('!Y-m-d',$until);
            if (!$a || !$b || $a->format('Y-m-d')!==$from || $b->format('Y-m-d')!==$until ||
                $b<$a || $b>$end || $a->diff($b)->days>=366) {
                return Response::json(['error'=>'Choose a date range of up to 366 days ending by today.'],422);
            }
            $end=$b;
            $days=(int)$a->diff($b)->days+1;
        }
        $source=(string)$request->get('source','');
        $device=(string)$request->get('device','');
        $pulse=$request->get('pulse')==='1';
        $dimension=(string)$request->get('dimension','');
        $current=Traffic::report($days,$source,$device,$pulse,$end,$dimension!=='' || $request->get('detail')==='1');
        if ($pulse) return $current;
        if ($request->get('format')==='csv') {
            if (!DeskAccess::can('analytics.export')) return Response::json(['error'=>'Export access required.'],403);
            if ($dimension!=='') {
                if (!isset($current['groups'][$dimension])) return Response::json(['error'=>'Invalid report.'],422);
                return new CsvResponse('traffic-'.$dimension.'.csv',['label','sessions','inquiries'],$current['groups'][$dimension]);
            }
            return new CsvResponse('traffic-'.date('Y-m-d').'.csv',['day','observed',...array_keys($current['totals'])],$current['daysList']);
        }
        $current['previous']=Traffic::report($days,$source,$device,false,$end->modify("-$days days"))['totals'];
        if ($request->get('detail')==='1') {
            $current['outcomes']=\App\Models\TrafficContext::verifiedOutcomes(
                $end->modify('-'.($days-1).' days'),
                $end->modify('+1 day')
            );
        }
        return $current;
    });
    $overview=static function($req,$next){
        return DeskAccess::can('overview.view')?$next($req):Response::json(['error'=>'Overview access required.'],403);
    };
    $r->get('/business',static function(Request $request){
        $period=(string)$request->get('period','week');
        if (!in_array($period,['week','month'],true)) return Response::json(['error'=>'Invalid period.'],422);
        Inquiry::ensureColumnsExist();
        AgencyProject::ensureSchema();
        if ($request->get('format')==='csv') {
            if (!DeskAccess::can('analytics.export') && !DeskAccess::can('billing.export')) {
                return Response::json(['error'=>'Export access required.'],403);
            }
            $export=\App\Models\BusinessReport::exportRows($period);
            return new CsvResponse('business-'.$period.'-'.date('Y-m-d').'.csv',$export['columns'],$export['rows']);
        }
        return \App\Models\BusinessReport::performance($period);
    },[$overview]);
    $r->get('/actions',static function(Request $request){
        if (!DeskAccess::can('agency-projects.view') && !DeskAccess::can('chat.view')
            && !(DeskAccess::can('clients.view') && DeskAccess::can('billing.view'))) {
            return Response::json(['error'=>'Workspace access required.'],403);
        }
        return Response::json(\App\Models\StudioActions::queue(new DeskPage($request),new DateTimeImmutable()),200,['Cache-Control'=>'private, no-store']);
    });
    $r->get('/overview',static function(Request $request){
        Inquiry::ensureColumnsExist();
        $projects=AgencyProject::metrics();
        $clients=CrmClient::stageCounts()['counts'];
        $cards=[
            'inbox'=>Inquiry::countByStatus('new'),
            'ticket'=>(int)db()->fetchValue("SELECT COUNT(*) FROM crm_tickets WHERE status NOT IN ('resolved','closed')"),
            'tasks'=>$projects['open_tasks'],
            'clients'=>$clients['all'],
            'project'=>$projects['counts']['active']??0,
            'discuss'=>(int)db()->fetchValue("SELECT COUNT(*) FROM chat_sessions WHERE status='handoff' AND owner_id IS NULL")
        ];
        $health = null;
        if (DeskAccess::can('jobs.view')) {
            DeliveryQueue::ensure();
            $health = [
                'enabled'=>DeliveryQueue::enabled(),
                'heartbeat'=>db()->fetchValue('SELECT heartbeat FROM delivery_worker WHERE id=1') ?: null,
                'review'=>(int)db()->fetchValue("SELECT COUNT(*) FROM delivery_jobs WHERE state IN ('uncertain','paused','rejected')"),
            ];
        }
        $activity = DeskAccess::can('audit-logs.view')
            ? db()->fetchAll("SELECT id,action,created_at FROM audit_logs ORDER BY id DESC LIMIT 4") : null;
        return ['health'=>$health,'activity'=>$activity,'capacity'=>DeskSearch::capacity(),'cards'=>$cards,'trends'=>DeskSearch::weeklyActivity(),'projects'=>$projects['counts'],
            'clients'=>$clients,'priorities'=>DeskSearch::priorities((string)$request->get('due','all'),new DeskPage($request)),
            'notifications'=>Notification::unread()];
    },[$overview]);
    $r->get('/search',static fn(Request $request)=>Response::json(
        ['results'=>DeskSearch::find((string)$request->get('q',''))],200,['Cache-Control'=>'private, no-store']
    ));
    $r->get('/notifications',static fn()=>['items'=>Notification::unread()],[$overview]);
    $r->post('/notifications/read',static function(){
        Notification::markAllRead();
        return ['success'=>true];
    },[$overview]);
});
