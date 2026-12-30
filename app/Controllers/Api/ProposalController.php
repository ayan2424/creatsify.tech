<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskAccess,ProposalPdf};
use App\Models\Proposal;
use Core\{Request,Response};

final class ProposalController
{
    public function handle(Request $req): Response
    {
        $headers=['Cache-Control'=>'private, no-store'];
        try {
            if (!DeskAccess::can('clients.view') || !DeskAccess::can('proposals.view')) {
                throw new \DomainException('Proposal access required.',403);
            }
            Proposal::ensure();
            $client=(int)$req->input('client');
            if ($req->getMethod()==='POST') {
                $id=Proposal::save($client,$req->all());
                audit_log('proposal_draft','proposal_version',$id,'Saved internal revision');
                return Response::json(['id'=>$id],201,$headers);
            }
            $id=(int)$req->get('version');
            if (!$id) return Response::json(Proposal::history($client,(int)$req->get('page',1)),200,$headers);
            $pdf=$req->get('format')==='pdf';
            $draft=Proposal::read($client,$id,$pdf);
            if (!$pdf) return Response::json($draft,200,$headers);
            $file=ProposalPdf::render($id,$draft);
            audit_log('proposal_pdf','proposal_version',$id,'Downloaded internal revision');
            return new Response($file,200,$headers+['Content-Type'=>'application/pdf',
                'Content-Disposition'=>'attachment; filename="creatsify-draft-'.$id.'.pdf"']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }
}
