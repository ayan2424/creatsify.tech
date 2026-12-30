<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Payments\{Settings,Orders,Cycles,Settlement};
use App\Models\Billing;
use Core\{Request,Response};

final class PaymentsController
{
    private function run(callable $action): Response
    {
        $headers=['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer'];
        try {
            return Response::json($action(),200,$headers);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }

    public function settings(Request $req): Response
    {
        return $this->run(static function() use ($req) {
            $save=$req->getMethod()==='POST';
            $result=Settings::admin($save?$req->all():null);
            if ($save) audit_log('payments_settings','payment_options',1,'Changed payment policy to '.$result['policy']);
            return $result;
        });
    }

    public function invoice(Request $req): Response
    {
        return $this->run(static function() use ($req) {
            $id=filter_var($req->input('invoice'),FILTER_VALIDATE_INT);
            if ($id<1) throw new \DomainException('Select an invoice.');
            Billing::ensure();
            Orders::ensure();
            $result=[];
            if ($req->getMethod()==='POST') {
                $action=$req->input('action');
                $result=in_array($action,['schedule','toggle','renew'],true)
                    ? Cycles::change($id,$req->all()) : Orders::manage($id,$req->all());
                audit_log('payment_'.$action,'billing_invoice',$id,'Updated invoice payment options');
            }
            return $result+Orders::history($id);
        });
    }

    public function pay(Request $req,string $action): Response
    {
        return $this->run(static function() use ($req,$action) {
            $token=$req->input('token');
            if (!is_string($token) || !in_array($action,['preview','start'],true) || $req->input('_hp_check','')!=='') {
                throw new \DomainException('Invalid payment link.',400);
            }
            Orders::ensure();
            return Orders::checkout($token,$action==='start');
        });
    }

    public function callback(Request $req,string $gateway,string $mode): Response
    {
        $response=$this->run(static function() use ($req,$gateway,$mode) {
            $headers=function_exists('getallheaders')?array_change_key_case(getallheaders(),CASE_LOWER):[];
            $headers['stripe-signature']??=$req->getHeader('Stripe-Signature');
            $status=Settlement::callback($gateway,$mode,$req->getRawBody(),$headers);
            if ($status==='review') throw new \DomainException('Settlement requires review.',409);
            return ['status'=>$status];
        });
        // Only browser returns need a landing page. Server notifications retain JSON.
        if ($response->getStatusCode()===200 && in_array($gateway,['jazzcash','easypaisa'],true)
            && str_contains(strtolower((string)$req->getHeader('Accept')),'text/html')) {
            return new Response('',303,['Location'=>'/pay?returned=1','Cache-Control'=>'private, no-store',
                'Referrer-Policy'=>'no-referrer']);
        }
        return $response;
    }
}
