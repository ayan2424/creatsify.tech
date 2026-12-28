<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskReport,DeskRows};
use App\Models\{DeskExports,DeskPage};
use Core\{Request,Response};

final class DeskListsController
{
    private function response(array $payload,int $status=200): Response
    {
        return Response::json($payload,$status,['Cache-Control'=>'private, no-store']);
    }

    private function denied(): Response
    {
        return $this->response(['error'=>'You do not have permission to access this data.'],403);
    }

    private function ensurePreferences(): void
    {
        db()->query("CREATE TABLE IF NOT EXISTS desk_table_settings (
            user_id INT NOT NULL, section VARCHAR(48) NOT NULL, prefs TEXT NOT NULL,
            PRIMARY KEY(user_id,section)
        ) ENGINE=InnoDB");
    }

    public function index(Request $request,string $section): Response
    {
        if (!DeskRows::allowed($section)) return $this->denied();
        $this->ensurePreferences();
        $prefs = json_decode((string)db()->fetchValue('SELECT prefs FROM desk_table_settings WHERE user_id=? AND section=?',
            [auth_id(),$section]),true);
        $list = new DeskRows($section,$request->all());
        $pager = new DeskPage($request);
        $size = $request->get('size')===null && in_array($prefs['size'] ?? 0,[10,20,50,100],true) ? $prefs['size'] : $pager->size;
        $total = $list->count();
        $pages = max(1,(int)ceil($total/$size));
        $page = min($pager->page,$pages);
        return $this->response(compact('size','page','pages','total','prefs')+[
            'rows'=>$list->rows($size,($page-1)*$size),'columns'=>$list->columns,
            'facet'=>$list->facet,'options'=>$list->options($section),
        ]);
    }

    public function settings(Request $request,string $section): Response
    {
        if (!DeskRows::allowed($section)) return $this->denied();
        $prefs = $request->input('prefs');
        if (!is_array($prefs) || strlen(json_encode($prefs))>18000) return $this->response(['error'=>'Invalid settings.'],422);
        $this->ensurePreferences();
        db()->query('INSERT INTO desk_table_settings(user_id,section,prefs) VALUES (?,?,?) ON DUPLICATE KEY UPDATE prefs=VALUES(prefs)',
            [auth_id(),$section,json_encode($prefs)]);
        return $this->response(['success'=>true]);
    }

    private function canExport(string $section): bool
    {
        return DeskRows::allowed($section) && DeskRows::allowed($section,'export') && env('DEMO_MODE',false)!==true;
    }

    public function createExport(Request $request,string $section): Response
    {
        if (!$this->canExport($section)) return $this->denied();
        $args = array_intersect_key($request->all(),array_flip(['q','dir','sort','facet','archive','ids','columns']));
        $format = (string)$request->input('format');
        $list = new DeskRows($section,$args);
        $args['columns'] = array_values(array_unique(array_intersect((array)($args['columns'] ?? []),$list->columns)));
        if (!isset(DeskReport::MIME[$format]) || !$args['columns'] || strlen(json_encode($args))>8192) {
            return $this->response(['error'=>'Choose columns and a file format.'],422);
        }
        DeskExports::ensure();
        $busy = db()->fetchValue("SELECT COUNT(*) FROM desk_exports WHERE user_id=? AND state IN ('queued','creating')", [auth_id()]);
        if ($busy>=5) return $this->response(['error'=>'Five exports already pending. Check the worker.'],429);
        $token = bin2hex(random_bytes(16));
        $total = $list->count();
        if (!$total) return $this->response(['error'=>'No matching rows to export.'],422);
        db()->query('INSERT INTO desk_exports (token,user_id,section,format,criteria,total,expires)
            VALUES (?,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))',
            [$token,auth_id(),$section,$format,json_encode($args),$total]);
        audit_log('export_requested',$section,null,compact('format','total'));
        if ($total<=100 && $format==='csv') DeskExports::generate(DeskExports::find($section,$token));
        return $this->history($request,$section);
    }

    public function history(Request $request,string $section): Response
    {
        if (!$this->canExport($section)) return $this->denied();
        DeskExports::ensure();
        return $this->response(['jobs'=>db()->fetchAll("SELECT token,format,state,processed,total,created,expires FROM desk_exports
            WHERE user_id=? AND section=? AND expires>NOW() ORDER BY created DESC LIMIT 10",[auth_id(),$section])]);
    }

    public function download(Request $request,string $section,string $token): Response
    {
        if (!$this->canExport($section)) return $this->denied();
        DeskExports::ensure();
        $job = DeskExports::find($section,$token);
        if (!$job || $job['state']!=='ready' || !is_file($path=DeskExports::path($job['token']))) {
            return $this->response(['error'=>'This export has expired.'],404);
        }
        if (!DeskExports::fresh($job)) return $this->response(['error'=>'The records have changed. Create a new export.'],409);
        audit_log('export_downloaded',$section,null,$job['format']);
        $name = 'creatsify-'.$section.'-'.substr($job['created'],0,10).'.'.$job['format'];
        return new class($path,$name,DeskReport::MIME[$job['format']]) extends Response {
            public function __construct(private string $path,string $name,string $type)
            {
                parent::__construct('',200,['Content-Type'=>$type,'Content-Disposition'=>'attachment; filename="'.$name.'"','Cache-Control'=>'private, no-store']);
            }
            public function send(): void { parent::send(); readfile($this->path); }
        };
    }
}
