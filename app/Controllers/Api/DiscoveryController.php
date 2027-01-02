<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Models\{Discovery,Inquiry,StudioJobs};
use App\Portal\Support;
use Core\{Request,Response};
use DomainException;

final class DiscoveryController
{
    private const HEADERS=['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer'];

    public function handle(Request $r): Response
    {
        try {
            if ($r->getMethod()!=='POST') {
                return Response::json(['ready'=>Discovery::ready(),'capacity'=>Discovery::capacity()],200,self::HEADERS);
            }
            if ($r->get('token')!==null || $r->get('access')!==null || $r->get('email')!==null) throw new DomainException('Use a private link.',403);
            if ($r->input('_hp_check')) return Response::json(['success'=>true],200,self::HEADERS);
            $action=$r->input('action');
            if (env('DISCOVERY_ENABLED',false)!==true) throw new DomainException('Scheduling is paused. Contact the studio for help.',503);
            if ($action==='request') {
                if (!Discovery::ready()) throw new DomainException('Email links are temporarily unavailable.',503);
                $email=strtolower(trim((string)$r->input('email')));
                if (strlen($email)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter your inquiry email.');
                if (!StudioJobs::rate('discovery-ip:'.($_SERVER['REMOTE_ADDR']??''),20)) throw new DomainException('Please try later.',429);
                Inquiry::ensureColumnsExist();
                Discovery::ensure();
                Discovery::request($email);
                return Response::json(['success'=>true],200,self::HEADERS);
            }
            if (!in_array($action,['confirm','view','book','move','cancel'],true)) throw new DomainException('Unknown action.');
            Support::ensure();
            Discovery::ensure();
            $access=$action==='confirm'?Discovery::confirm((string)$r->input('token'),(string)env('DISCOVERY_KEY')):(string)$r->input('access');
            $data=Discovery::calendar($access,$action==='confirm'?'view':$action,$r->all());
            if ($action==='book') \App\Models\Traffic::record('booked');
            return Response::json($data+['access'=>$access],200,self::HEADERS);
        } catch (DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
        }
    }
}
