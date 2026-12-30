<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskAccess,ProposalPdf};
use App\Models\{Proposal,ProposalTemplate,ProposalCatalogue,ProposalProject,ProposalReview};
use Core\{Request,Response};

final class ProposalController
{
    public function catalogue(Request $req): Response
    {
        try {
            $items=ProposalCatalogue::browse((string)$req->get('q',''),(string)$req->get('currency',''),(int)$req->get('page',1));
            return Response::json($items,200,['Cache-Control'=>'private, no-store']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }

    public function templates(Request $req): Response
    {
        $headers=['Cache-Control'=>'private, no-store'];
        try {
            if (!DeskAccess::can('proposals.view') || !DeskAccess::can('proposal-templates.view')) {
                throw new \DomainException('Template access required.',403);
            }
            ProposalTemplate::ensure();
            if ($req->getMethod()==='POST') {
                $id=ProposalTemplate::save($req->all());
                audit_log('template_save','proposal_template',$id,'Saved shared proposal template');
                return Response::json(['id'=>$id],201,$headers);
            }
            $id=(int)$req->get('version');
            $result=$id ? ProposalTemplate::read($id)
                : ProposalTemplate::browse((int)$req->get('page',1),(string)$req->get('q',''),$req->get('history')==='1');
            return Response::json($result,200,$headers);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }

    public function project(Request $req): Response
    {
        $headers=['Cache-Control'=>'private, no-store'];
        try {
            $client=filter_var($req->input('client'),FILTER_VALIDATE_INT);
            $version=filter_var($req->input('version'),FILTER_VALIDATE_INT);
            if ($client<1 || $version<1) throw new \DomainException('Select a client and proposal revision.');
            $id=ProposalProject::convert($client,$version);
            audit_log('proposal_convert','agency_project',$id,"Created from proposal version #$version");
            return Response::json(['project_id'=>$id],201,$headers);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }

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
            if (!$pdf) {
                $review=ProposalReview::status($id);
                $project=($review['state']??'')==='accepted' ? ProposalProject::action($client,$id) : [];
                return Response::json($draft+['review'=>$review]+$project,200,$headers);
            }
            $file=ProposalPdf::render($id,$draft);
            audit_log('proposal_pdf','proposal_version',$id,'Downloaded internal revision');
            return new Response($file,200,$headers+['Content-Type'=>'application/pdf',
                'Content-Disposition'=>'attachment; filename="creatsify-draft-'.$id.'.pdf"']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }
}
