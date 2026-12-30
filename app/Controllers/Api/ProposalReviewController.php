<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskAccess,Mailer};
use App\Models\{Proposal,ProposalReview};
use Core\{Request,Response};

final class ProposalReviewController
{
    private const HEADERS=['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer'];

    public function manage(Request $req): Response
    {
        try {
            if (!DeskAccess::can('proposals.send')) throw new \DomainException('Sharing access required.',403);
            Proposal::ensure();
            $version=(int)$req->input('version');
            $action=(string)$req->input('action');
            $data=ProposalReview::manage((int)$req->input('client'),$version,$action,(int)$req->input('previous'),(int)$req->input('days'));
            audit_log('proposal_'.$action,'proposal_version',$version,'Review link #'.$data['review']['id']);
            return Response::json($data,200,self::HEADERS);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }

    public function review(Request $req,string $action): Response
    {
        try {
            $body=json_decode($req->getRawBody(),true);
            if (!is_array($body)) throw new \DomainException('Invalid request.',400);
            Proposal::ensure();
            $data=ProposalReview::respond($action,$body,static fn(string $email,string $code)=>
                (new Mailer())->send($email,'Verify your proposal review',
                    "<p>Your Creatsify verification code is <strong>$code</strong>.</p><p>It expires in 10 minutes. Do not share it. If you did not request this, ignore this email.</p>"));
            return Response::json($data,200,self::HEADERS);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }
}
