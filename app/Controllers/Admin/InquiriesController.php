<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Models\DeskPage;
use App\Models\Inquiry;
use Core\CsvResponse;
use Core\Request;
use Core\Response;

final class InquiriesController
{
    private function filters(Request $request): array
    {
        $status = (string)$request->get('status','');
        $owner = (string)$request->get('owner','');
        $search = trim(mb_substr((string)$request->get('search',''),0,120));
        $archive = $request->get('archive')==='1'?'1':'';
        if (!isset(Inquiry::STATES[$status])) $status='';
        if (!ctype_digit($owner) && $owner!=='unassigned') $owner='';
        return array_filter(compact('status','search','owner','archive'),fn($v)=>$v!=='');
    }

    private function context(Request $request): array
    {
        $page = new DeskPage($request);
        return $this->filters($request)+['page'=>$page->page,'size'=>$page->size];
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $pager = new DeskPage($request);
        $inquiries = Inquiry::page($filters,$pager);
        $owners = array_column(Inquiry::owners(),'name','id');
        $context = http_build_query($filters+['page'=>$pager->page,'size'=>$pager->size]);
        return view('admin/inquiries/index',compact('filters','pager','inquiries','owners','context')+['meta_title'=>'Inquiries']);
    }

    public function export(Request $request): Response
    {
        $filters = $this->filters($request);
        audit_log('export_inquiries','inquiry',null,'Filtered CSV export');
        return new CsvResponse('inquiries-'.date('Y-m-d').'.csv',
            ['id','name','email','company','project_type','status','owner_id','created_at'],Inquiry::export($filters));
    }

    public function show(Request $request, string $id): Response
    {
        $inquiry = Inquiry::findById((int)$id);
        if (!$inquiry) {
            flash('error','Inquiry unavailable.');
            return Response::redirect('/admin/inquiries');
        }
        $history = db()->fetchAll('SELECT h.*,u.name FROM inquiry_history h LEFT JOIN users u ON h.actor_id=u.id
            WHERE h.inquiry_id=? ORDER BY h.revision DESC LIMIT 50',[(int)$id]);
        return view('admin/inquiries/show',[
            'inquiry'=>$inquiry,'history'=>$history,'context'=>http_build_query($this->context($request)),
            'meta_title'=>'Inquiry from '.$inquiry['name'],
        ]);
    }

    public function assign(Request $request): Response
    {
        $selection = $request->post('selected',[]);
        $target = (string)$request->post('target','');
        $results = [];
        if (is_array($selection) && count($selection)<=100 && ctype_digit($target)) {
            foreach ($selection as $id=>$revision) {
                if (!is_scalar($revision) || !ctype_digit((string)$revision)) continue;
                $reason = Inquiry::change((int)$id,(int)$revision,'assign',$target,auth_id());
                $results[$reason] = ($results[$reason] ?? 0)+1;
            }
        }
        $summary = [];
        foreach (['changed'=>'updated','finished'=>'closed or converted','stale'=>'changed elsewhere',
            'unchanged'=>'already assigned','invalid'=>'invalid owner'] as $key=>$label) {
            if (isset($results[$key])) $summary[] = $results[$key].' '.$label;
        }
        flash(empty($results['changed'])?'error':'success',$summary?implode(', ',$summary).'.':'Choose up to 100 inquiries and an owner.');
        return Response::redirect('/admin/inquiries?'.http_build_query($this->context($request)));
    }

    public function updateStatus(Request $request,string $id): Response
    {
        return $this->change($request,(int)$id,'status');
    }

    public function delete(Request $request,string $id): Response
    {
        return $this->change($request,(int)$id,'archive');
    }

    public function restore(Request $request,string $id): Response
    {
        return $this->change($request,(int)$id,'restore');
    }

    private function change(Request $request,int $id,string $action): Response
    {
        $result = Inquiry::change($id,(int)$request->post('revision',-1),$action,(string)$request->post('status',''),auth_id());
        if ($result==='changed') {
            audit_log('inquiry_'.$action,'inquiry',$id,'Inquiry updated');
            flash('success',match($action) {
                'archive'=>'Inquiry moved to the archive.', 'restore'=>'Inquiry restored.',default=>'Status updated.',
            });
        } else flash('error','No change. Check the current status and try again.');
        return Response::redirect('/admin/inquiries'.($action==='status'?'/'.$id:'').'?'.http_build_query($this->context($request)));
    }
}
