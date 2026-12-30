<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Controllers\Admin\{CrmController,AgencyProjectsController};
use App\Helpers\{DeskAccess,DeskRows,DeskResult};
use App\Models\{AgencyProject,Inquiry,CrmTicket,ClientWorkspace};
use Core\{Request,Response};

final class OperationsController
{
    private const TABLES=['inquiries'=>'inquiries','clients'=>'crm_clients','tickets'=>'crm_tickets','notes'=>'crm_notes','agency-projects'=>'agency_projects'];
    private const ACTIONS=[
        'clients'=>['new'=>['create','storeClient'],'save'=>['edit','updateClient'],'delete'=>['delete','deleteClient']],
        'tickets'=>['new'=>['create','storeTicket'],'status'=>['edit','updateTicketStatus'],'reply'=>['send','replyTicket'],'delete'=>['delete','deleteTicket']],
        'notes'=>['new'=>['create','storeNote'],'pin'=>['edit','toggleNotePin'],'followup'=>['edit','toggleFollowUp'],'delete'=>['delete','deleteNote']],
        'agency-projects'=>['new'=>['create','store'],'status'=>['edit','updateStatus'],'add'=>['assign','assignMember'],
            'remove'=>['assign','removeMember'],'milestone'=>['edit','storeMilestone'],'task'=>['edit','storeTask'],
            'task-status'=>['edit','updateTaskStatus'],'milestone-status'=>['edit','updateMilestoneStatus'],'note'=>['edit','storeNote']],
        'inquiries'=>['status'=>['edit'],'archive'=>['delete'],'restore'=>['delete'],'assign'=>['assign'],'convert'=>['edit','convertInquiry']],
    ];
    private const CHILDREN=['task-status'=>'agency_project_tasks','milestone-status'=>'agency_project_milestones','remove'=>'agency_project_members'];

    private function record(string $key,int $id): ?array
    {
        $table=self::TABLES[$key];
        return db()->fetchOne("SELECT * FROM $table WHERE id=? AND ".DeskRows::where($key),[$id]);
    }

    private function denied(): Response
    {
        return Response::json(['error'=>'You do not have access to this action.'],403);
    }

    private function team(string $section): array
    {
        $rows=db()->fetchAll("SELECT u.id,u.name,u.role,r.permissions FROM users u LEFT JOIN roles r ON r.slug=u.role WHERE u.status='active' ORDER BY u.name");
        $out=[];
        foreach($rows as $u){
            if (in_array($section.'.view',DeskAccess::grants($u['role'],$u['permissions'])['permissions'],true)) {
                $out[]=['id'=>$u['id'],'name'=>$u['name']];
            }
        }
        return $out;
    }

    public function read(Request $req,string $section): Response
    {
        if(!isset(self::TABLES[$section]) || !DeskAccess::can("$section.view")) return $this->denied();
        Inquiry::ensureColumnsExist();
        $id=(int)$req->get('id');
        $record=$id?$this->record($section,$id):[];
        if($record===null) return Response::json(['error'=>'This record is unavailable.'],404);
        unset($record['ip_address']);
        $data=['record'=>$record,'scope'=>DeskAccess::scope($section)];
        if(DeskAccess::can("$section.assign")){
            if ($section==='agency-projects') {
                $data['team']=db()->fetchAll('SELECT id,name FROM team_members WHERE is_active=1 ORDER BY name');
            } else $data['staff']=$this->team($section);
        }
        if(in_array($section,['notes','tickets','agency-projects'],true) && DeskAccess::can('clients.view')){
            $term=mb_substr(trim((string)$req->get('q','')),0,80);
            $data['clients']=db()->fetchAll("SELECT id,name,company FROM crm_clients WHERE ".DeskRows::where('clients')
                ." AND (name LIKE ? OR company LIKE ?) ORDER BY name LIMIT 40",["%$term%","%$term%"]);
        }
        if (!$id && $section==='clients') {
            $data['editSummary']=DeskAccess::can('notes.create') && DeskAccess::scope('notes')==='all';
        }
        if($id){
            if($section==='inquiries'){
                $data['next']=Inquiry::NEXT[$record['status']]??[];
                $data['history']=\App\Models\LeadPipeline::timeline($id);
            }
            if($section==='tickets'){
                $data['replies']=CrmTicket::getReplies($id);
                \App\Portal\Support::ensure();
                $data['files']=\App\Portal\Support::files($id);
                $data['feedback']=db()->fetchOne('SELECT rating,feedback FROM portal_feedback WHERE ticket_id=?',[$id]);
            }
            if($section==='clients'){
                if (!ClientWorkspace::notesAllowed($record)) unset($data['record']['notes_summary'],$data['record']['notes']);
                $data['proposals']=DeskAccess::can('proposals.view') && (DeskAccess::scope('proposals')==='all'
                    || (int)$record['assigned_to']===auth_id());
                if ($data['proposals'] && DeskAccess::can('clients.delete')) {
                    \App\Models\Proposal::ensure();
                    $data['lastDraft']=(int)db()->fetchValue('SELECT MAX(id) FROM proposal_versions WHERE client_id=?',[$id]);
                }
                $data['editSummary']=ClientWorkspace::notesAllowed($record,'edit');
                if (!empty($record['inquiry_id']) && !$this->record('inquiries',(int)$record['inquiry_id'])) {
                    unset($data['record']['inquiry_id']);
                }
                if ($req->get('workspace')!=='1') foreach(['notes','tickets','agency-projects'] as $key){
                    if(!DeskAccess::can("$key.view")) continue;
                    $table=self::TABLES[$key];
                    $label=$key==='tickets'?'subject':'title';
                    $data[$key]=db()->fetchAll("SELECT id,$label AS title FROM $table WHERE client_id=? AND ".DeskRows::where($key)." ORDER BY id DESC LIMIT 20",[$id]);
                }
            }
            if($section==='agency-projects'){
                $data+=['members'=>AgencyProject::members($id),'tasks'=>AgencyProject::tasks($id),
                    'milestones'=>AgencyProject::milestones($id),'notes'=>AgencyProject::notes($id)];
            }
        }
        if ($id) \App\Models\DeskSearch::remember($section,$id);
        return Response::json($data,200,['Cache-Control'=>'private, no-store']);
    }

    public function workspace(Request $req,string $action=''): Response
    {
        if (!DeskAccess::can('clients.view')) return $this->denied();
        $id=(int)$req->input('id',$req->get('id'));
        try {
            ClientWorkspace::ensure();
            if ($req->getMethod()==='GET') {
                $activity=ClientWorkspace::activity($id,(string)$req->get('kind',''),(int)$req->get('page',1));
                return Response::json($activity,200,['Cache-Control'=>'private, no-store']);
            }
            if ($action==='purchase') {
                $link=\App\Models\ClientHistory::link($id,trim((string)$req->input('sale')),\App\Controllers\GumroadWebhookController::confirmedSale(...));
                audit_log('client_purchase','crm_client',$id,'Verified Gumroad purchase #'.$link);
                return Response::json(['id'=>$link],201,['Cache-Control'=>'private, no-store']);
            }
            if (!in_array($action,['contact','remove'],true)) return $this->denied();
            ClientWorkspace::contact($id,$req->all(),$action==='remove');
            audit_log('client_'.$action,'crm_client',$id,$action==='remove'?'Contact removed':'Contact saved');
            return Response::json(['success'=>true]);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }

    public function workload(Request $req): Response
    {
        if(!DeskAccess::can('agency-projects.view')) return $this->denied();
        $page=new \App\Models\DeskPage($req);
        $filter=DeskRows::where('agency-projects');
        $sql="FROM agency_project_tasks t JOIN agency_projects p ON t.agency_project_id=p.id
            LEFT JOIN team_members m ON m.id=t.assigned_team_member_id
            WHERE p.id IN (SELECT id FROM agency_projects WHERE $filter)";
        $params=[];
        if($req->get('mine')==='1') {
            $sql.=' AND m.user_id=?';
            $params[]=auth_id();
        }
        if($req->get('date')){
            $sql.=' AND t.due_date=?';
            $params[]=(string)$req->get('date');
        }
        $limit=$page->limit($sql,$params);
        $tasks=db()->fetchAll("SELECT t.id,t.title,t.due_date,t.priority,t.status,t.agency_project_id,
            m.name AS member,p.title AS project $sql ORDER BY t.due_date IS NULL,t.due_date,t.id $limit",$params);
        return Response::json(compact('tasks','page'));
    }

    public function write(Request $req,string $section,string $action): Response
    {
        $entry=self::ACTIONS[$section][$action]??null;
        if(!$entry || !DeskAccess::can("$section.view") || !DeskAccess::can($section.'.'.$entry[0])) return $this->denied();
        $id=(int)$req->input('id',0);
        $create=$action==='new';
        $record=$create?[]:$this->record($section,$id);
        if(!$record && !$create && $action!=='assign') return $this->denied();
        $invalid=static fn(string $e)=>Response::json(['error'=>$e],422);
        if($section==='inquiries'){
            if($action==='assign'){
                $selection=$req->input('selected',[]);
                if(!is_array($selection)||!$selection||count($selection)>100) return $invalid('Choose 1 to 100 inquiries.');
                $target=(int)$req->input('target',-1);
                if($target!==0 && !in_array($target,array_map('intval',array_column($this->team($section),'id')),true)) return $invalid('Select an active owner.');
                foreach($selection as $key=>$revision) if(!$this->record($section,(int)$key)) return $this->denied();
                $changed=0;
                foreach($selection as $key=>$revision){
                    if(Inquiry::change((int)$key,(int)$revision,'assign',(string)$target,auth_id())==='changed') $changed++;
                }
                audit_log('assign_inquiries','inquiry',null,"Updated $changed assignments");
                return Response::json(['message'=>"$changed of ".count($selection).' updated. Stale or unchanged records were skipped.']);
            }
            if($action==='convert'){
                if(!DeskAccess::can('clients.create') || DeskAccess::scope('clients')!=='all') return $this->denied();
            }else{
                $result=Inquiry::change($id,(int)$req->input('revision',-1),$action,(string)$req->input('status',''),auth_id());
                if($result!=='changed') return Response::json(['error'=>'Record changed. Reload to review its status.'],409);
                audit_log('inquiry_'.$action,'inquiry',$id,'Updated inquiry');
                return Response::json(['message'=>'Inquiry updated.']);
            }
        }
        if(in_array($section,['clients','tickets'],true) && in_array($action,['new','save','status'],true)){
            $old=(int)($record['assigned_to']??0);
            $owner=(int)$req->input('assigned_to',0);
            if($old!==$owner && (!$create || $owner!==auth_id())){
                if(!DeskAccess::can("$section.assign")) return $this->denied();
                if($owner && !in_array($owner,array_map('intval',array_column($this->team($section),'id')),true))return $invalid('Invalid owner.');
            }
            if($create && DeskAccess::scope($section)==='assigned' && $owner!==auth_id())return $this->denied();
        }
        if($section==='clients'&&$action!=='delete'){
            if ($create && $req->input('inquiry_id')) return $this->denied();
            if(!filter_var($req->input('email'),FILTER_VALIDATE_EMAIL))return $invalid('Enter a valid email.');
            if(!in_array($req->input('stage'),['lead','discovery','proposal_sent','contract_signed','active_client','retained','churned'],true))return $invalid('Choose a valid stage.');
        }
        if($create && $section!=='clients'){
            $client=(int)$req->input('client_id');
            $linked=$client && DeskAccess::can('clients.view') ? $this->record('clients',$client) : null;
            if($client && !$linked)return $this->denied();
            if($section==='notes' && DeskAccess::scope('notes')==='assigned' && (int)($linked['assigned_to']??0)!==auth_id())return $this->denied();
            if($section==='notes' && ($req->input('ticket_id')||$req->input('inquiry_id')))return $this->denied();
            if($section==='tickets' && $req->input('project_id'))return $this->denied();
            if($section==='agency-projects' && DeskAccess::scope($section)==='assigned')return $this->denied();
        }
        if($section==='tickets'){
            if($action==='new' && (!$req->input('client_id')||$req->input('client_email')) && !filter_var($req->input('client_email'),FILTER_VALIDATE_EMAIL))return $invalid('Enter a valid client email.');
            if($action==='reply' && $req->input('update_status')) return $this->denied();
            if($action==='status' && !in_array($req->input('status'),['open','in_progress','waiting_client','resolved','closed'],true))return $invalid('Choose a valid ticket status.');
        }
        if($action==='task' && $req->input('assigned_team_member_id')&&!DeskAccess::can('agency-projects.assign')) return $this->denied();
        $controller=$section==='agency-projects'?new AgencyProjectsController():new CrmController();
        $args=$create?[$req]:[$req,(string)$id];
        if(isset(self::CHILDREN[$action])){
            $child=(int)$req->input('child');
            if(!db()->fetchValue('SELECT id FROM '.self::CHILDREN[$action].' WHERE agency_project_id=? AND id=?',[$id,$child]))return $this->denied();
            $args[]=(string)$child;
        }
        $method=$entry[1];
        try {
            return DeskResult::action(fn()=>$controller->$method(...$args));
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }
}
