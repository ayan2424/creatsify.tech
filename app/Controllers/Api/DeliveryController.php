<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\DeskAccess;
use App\Models\{AgencyProject,Delivery,DeliveryFiles};
use Core\{Request,Response};

final class DeliveryController
{
    public function handle(Request $req,string $action=''): Response
    {
        $headers=['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        try {
            if (!DeskAccess::can('agency-projects.view')) throw new \DomainException('Project access required.',403);
            $id=filter_var($req->input('project'),FILTER_VALIDATE_INT);
            if ($id<1) throw new \DomainException('Select a project.');
            AgencyProject::ensureSchema();
            Delivery::ensure();
            if ($req->getMethod()==='POST') {
                if (in_array($action,['task-status','project-status'],true)) throw new \DomainException('Use the project status action.',404);
                $entry=Delivery::write($id,$action,$req->all(),$req->file('upload'));
                audit_log('delivery_'.$action,'agency_project',$id,"Delivery record #$entry");
                return Response::json(['id'=>$entry],200,$headers);
            }
            if ($req->get('file')!==null) {
                $fileId=(int)$req->get('file');
                $file=DeliveryFiles::download($id,$fileId);
                audit_log('delivery_download','agency_project',$id,"File revision #$fileId");
                return new Response($file['content'],200,$headers+[
                    'Content-Type'=>'application/octet-stream',
                    'Content-Security-Policy'=>"default-src 'none'; sandbox",
                    'Content-Disposition'=>"attachment; filename*=UTF-8''".rawurlencode($file['name']),
                ]);
            }
            $data=Delivery::read($id,(string)$req->get('section','tasks'),(int)$req->get('page',1));
            return Response::json($data,200,$headers);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }
}
