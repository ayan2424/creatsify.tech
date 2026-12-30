<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskAccess,Mailer};
use App\Models\{Proposal,ProposalReview,Contract,ContractReview};
use Core\{Request,Response};

final class DocumentReviewController
{
    private const HEADERS=['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer'];

    public function contracts(Request $req): Response
    {
        try {
            if (!DeskAccess::can('contracts.view')) throw new \DomainException('Contract access required.',403);
            Contract::ensure();
            $client=(int)$req->input('client');
            if ($req->getMethod()==='GET') {
                return Response::json(Contract::read($client,(int)$req->get('version'),(int)$req->get('page',1)),200,self::HEADERS);
            }
            $id=Contract::save($client,$req->all());
            audit_log('contract_save','contract_version',$id,'Saved agreement revision');
            return Response::json(['id'=>$id],201,self::HEADERS);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }

    public function manageContract(Request $req): Response
    {
        return $this->manage($req,true);
    }

    public function manage(Request $req,bool $contract=false): Response
    {
        try {
            $type=$contract?'contract':'proposal';
            if (!DeskAccess::can($type.'s.send')) throw new \DomainException('Sharing access required.',403);
            $contract ? Contract::ensure() : Proposal::ensure();
            $review=$contract ? ContractReview::class : ProposalReview::class;
            $version=(int)$req->input('version');
            $action=(string)$req->input('action');
            $data=$review::manage((int)$req->input('client'),$version,$action,(int)$req->input('previous'),(int)$req->input('days'));
            audit_log($type.'_'.$action,$type.'_version',$version,'Review link #'.$data['review']['id']);
            return Response::json($data,200,self::HEADERS);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }

    public function reviewContract(Request $req,string $action): Response
    {
        return $this->review($req,$action,true);
    }

    public function review(Request $req,string $action,bool $contract=false): Response
    {
        try {
            $body=json_decode($req->getRawBody(),true);
            if (!is_array($body) || !empty($body['_hp_check'])) throw new \DomainException('Invalid request.',400);
            $contract ? Contract::ensure() : Proposal::ensure();
            $review=$contract ? ContractReview::class : ProposalReview::class;
            $data=$review::respond($action,$body,static fn(string $email,string $code)=>
                (new Mailer())->send($email,$contract?'Verify your agreement review':'Verify your proposal review',
                    "<p>Your Creatsify verification code is <strong>$code</strong>.</p><p>It expires in 10 minutes. Do not share it. If you did not request this, ignore this email.</p>"));
            return Response::json($data,200,self::HEADERS);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }
}
