<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{DeskMfa,Mailer};
use App\Models\{ClientHistory,DeskSession,Discovery};
use App\Portal\{Identity,Overview,Projects,Accounts,Library,PackageDownload,Support};
use Core\{Request,Response};
use DomainException;

final class PortalController
{
    private const HEADERS=['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer'];
    private const COOKIE='creatsify_client';

    private function mail(string $email,string $token,bool $reset=false): void
    {
        $origin=rtrim((string)env('APP_URL',''),'/');
        if (!filter_var($origin,FILTER_VALIDATE_URL) || !str_starts_with($origin,'https://') ||
            !setting('smtp_host') || !in_array(strtolower((string)setting('smtp_encryption','tls')),['ssl','tls'],true)) {
            throw new DomainException('Configure HTTPS and secure SMTP first.',503);
        }
        $link=$origin.'/client#access='.$token;
        $action=$reset?'Reset your client password within 15 minutes':'Activate your client account within 24 hours';
        $sent=(new Mailer())->send($email,'Creatsify client access',
            '<p><a href="'.e($link).'">'.$action.'</a></p><p>If this was unexpected, ignore this email.</p>',"$action at $link");
        if (!$sent) throw new DomainException('Email could not be sent. Check SMTP and retry.',503);
    }

    private function download(array $file,bool $preview=false): Response
    {
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($file['content']);
        $inline=$preview && in_array($mime,['image/png','image/jpeg','image/webp'],true);
        return new Response($file['content'],200,self::HEADERS+[
            'Content-Type'=>$inline?$mime:'application/octet-stream',
            'Content-Security-Policy'=>"default-src 'none'; sandbox",
            'Content-Disposition'=>($inline?'inline':'attachment')."; filename*=UTF-8''".rawurlencode($file['name']),
        ]);
    }

    public function calendar(Request $r): Response
    {
        try {
            Identity::ensure();
            Support::ensure();
            if ($r->getMethod()==='GET' && $r->get('file')!==null) {
                return $this->download(Support::attachment((int)$r->get('file'),null));
            }
            if (!has_role('super_admin')) throw new DomainException('Super Admin required.',403);
            $post=$r->getMethod()==='POST';
            $capacityChange=$post && in_array($r->input('kind'),['capacity','hide_capacity'],true);
            $capacity=Discovery::capacity($capacityChange?$r->all():null);
            $slots=Support::slots($post && !$capacityChange?$r->all():null);
            if ($post) audit_log('portal_availability','booking',(int)$r->input('starts'),'Updated studio availability');
            return Response::json(['slots'=>$slots,'capacity'=>$capacity,'ready'=>Discovery::ready()],200,self::HEADERS);
        } catch (DomainException $e) { return $this->error($e); }
    }

    public function project(Request $r): Response
    {
        try {
            $id=(int)$r->input('project');
            $post=$r->getMethod()==='POST';
            $data=Projects::staff($id,$post?$r->all():null);
            if ($post) audit_log('portal_project','agency_project',$id,'Updated client-facing workspace');
            return Response::json($data,200,self::HEADERS);
        } catch (DomainException $e) { return $this->error($e); }
    }

    public function staff(Request $r): Response
    {
        try {
            if (!has_role('super_admin')) throw new DomainException('Super Admin required.',403);
            Identity::ensure();
            $id=(int)$r->input('client');
            $contact=(int)$r->input('contact',-1);
            if ($r->getMethod()==='POST') {
                if ($contact<0 || $id<1) throw new DomainException('Select a contact.');
                if ($r->input('action')==='invite') {
                    [$email,$token]=Identity::invite($id,$contact);
                    $this->mail($email,$token);
                } elseif ($r->input('action')==='revoke') {
                    db()->query('DELETE FROM portal_users WHERE client_id=? AND COALESCE(contact_id,0)=? AND id=?',[$id,$contact,(int)$r->input('account')]);
                } else throw new DomainException('Invalid action.');
                audit_log('portal_'.$r->input('action'),'client',$id,"Contact $contact");
            }
            return Response::json(['people'=>Identity::contacts($id)],200,self::HEADERS);
        } catch (DomainException $e) { return $this->error($e); }
    }

    private function error(DomainException $e): Response
    {
        return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,self::HEADERS);
    }

    public function handle(Request $r,string $action): Response
    {
        try {
            Identity::ensure();
            $token=$_COOKIE[self::COOKIE]??'';
            $user=Identity::current($token);
            $post=$r->getMethod()==='POST';
            $data=$r->all();
            foreach ($data as $value) if (!is_scalar($value)) throw new DomainException('Invalid form.');
            $email=strtolower(trim($data['email']??''));
            $pass=$data['password']??'';
            $code=trim($data['code']??'');
            $signup=env('PORTAL_REGISTRATION','off');
            $options=['path'=>'/api/v1/client/','secure'=>$r->isSecure(),'httponly'=>true,'samesite'=>'Lax'];
            if ($post && in_array($action,['login','forgot','password','security','request'],true)) {
                $key=$action==='security'?($user['id']??0):$email;
                if (DeskSession::limited('portal-ip:'.($_SERVER['REMOTE_ADDR']??''),100) ||
                    ($action!=='password' && DeskSession::limited("portal:$action:$key",in_array($action,['forgot','request'],true)?3:12))) {
                    throw new DomainException('Please wait 15 minutes before trying again.',429);
                }
            }
            if (!$post && $action==='session') {
                return Response::json(['user'=>$user,'csrf'=>csrf_token(),'registration'=>in_array($signup,['approval','purchase'],true)?$signup:'off'],200,self::HEADERS);
            }
            if ($post && $action==='login') {
                $next=Identity::login($email,$pass,$code,$r->getUserAgent());
                setcookie(self::COOKIE,$next,$options);
            } elseif ($post && $action==='password') {
                Identity::password($data['token']??'',$pass);
            } elseif ($post && ($action==='forgot' || ($action==='request' && $signup==='purchase'))) {
                $sale=$data['sale']??'';
                register_shutdown_function(function() use($email,$action,$sale) {
                    session_write_close();
                    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
                    try {
                        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) return;
                        if ($action==='forgot') {
                            $proof=Identity::forgot($email);
                            if ($proof) $this->mail($email,$proof,true);
                        } else {
                            ClientHistory::ensure();
                            $client=db()->fetchValue('SELECT p.client_id FROM client_purchases p JOIN gumroad_sales s ON s.sale_id=p.sale_id JOIN crm_clients c ON c.id=p.client_id WHERE s.revoked=0 AND p.sale_id=? AND BINARY LOWER(c.email)=?',[$sale,$email]);
                            if ($client) $this->mail(...Identity::invite((int)$client,0));
                        }
                    } catch (\Throwable) { error_log('Client access request unavailable.'); }
                });
            } elseif (!$user) throw new DomainException('Sign in to your client account.',401);
            elseif (in_array($action,['support','ticket','attachment','booking','seen'],true)) {
                Support::ensure();
                $client=(int)$user['client_id'];
                if (!$post && $action==='attachment') return $this->download(Support::attachment((int)$r->get('file'),$client));
                if (!$post && $action==='support') return Response::json(Support::inbox($user,(int)$r->get('page',1)),200,self::HEADERS);
                if ($post && DeskSession::limited('portal-support:'.$user['id'],60)) throw new DomainException('Please wait before sending again.',429);
                if ($action==='ticket') {
                    $id=$post?Support::write($user,$data,$r->file('upload')):(int)$r->get('ticket');
                    return Response::json(Support::ticket($client,$id),200,self::HEADERS);
                }
                if ($post && $action==='booking') Support::book($client,$data);
                elseif ($post && $action==='seen') {
                    db()->query('INSERT INTO portal_seen(user_id,reply_id,alert_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE
                        reply_id=GREATEST(reply_id,VALUES(reply_id)),alert_id=GREATEST(alert_id,VALUES(alert_id))',
                        [$user['id'],(int)$r->input('reply'),(int)$r->input('alert')]);
                } else throw new DomainException('Unknown action.',404);
            } elseif (in_array($action,['software','download'],true)) {
                Library::ensure();
                $client=(int)$user['client_id'];
                if ($action==='software' && !$post) return Response::json(['orders'=>Library::read($client)],200,self::HEADERS);
                $key='portal_download_'.hash('sha256',$token);
                if ($action==='software' && $post) {
                    $grant=Library::authorize($client,(int)($data['purchase']??0),$data['version']??'');
                    $ticket=bin2hex(random_bytes(24));
                    session()->set($key,[$ticket,$grant]);
                    return Response::json(['ticket'=>$ticket],200,self::HEADERS);
                }
                $entry=session()->get($key);
                if (!$entry || $post || !hash_equals($entry[0],(string)$r->get('ticket'))) throw new DomainException('Request another download.',410);
                session()->remove($key);
                return new PackageDownload(...Library::open($client,$entry[1]));
            } elseif (!$post && $action==='billing') {
                Accounts::ensure();
                $client=(int)$user['client_id'];
                if ($id=(int)$r->get('pdf')) {
                    $receipt=(int)$r->get('receipt');
                    $file=\App\Helpers\BillingPdf::render(Accounts::invoice($client,$id),$receipt);
                    return $this->download(['name'=>$receipt?"receipt-$receipt.pdf":"invoice-$id.pdf",'content'=>$file]);
                }
                return Response::json(Accounts::read($client,(int)$r->get('page',1)),200,self::HEADERS);
            } elseif (in_array($action,['project','file'],true)) {
                Projects::ensure();
                $client=(int)$user['client_id'];
                $project=(int)$r->input('project');
                if ($action==='file' && !$post) return $this->download(Projects::file($client,(int)$r->get('file')),(bool)$r->get('preview'));
                if ($post) Projects::respond($user,$project,$data['kind']??'',(int)($data['file']??0),$data['body']??'');
                return Response::json(Projects::read($client,$project),200,self::HEADERS);
            } elseif (!$post && $action==='overview') {
                return Response::json(Overview::read((int)$user['client_id']),200,self::HEADERS);
            } elseif ($post && $action==='welcome') {
                db()->query('UPDATE portal_users SET welcome=0 WHERE id=?',[$user['id']]);
            } elseif ($post && $action==='logout') {
                db()->query('DELETE FROM portal_devices WHERE digest=?',[hash('sha256',$token)]);
                setcookie(self::COOKIE,'',$options+['expires'=>1]);
            } elseif ($post && $action==='remove') {
                db()->query('DELETE FROM portal_devices WHERE user_id=? AND id=?',[$user['id'],(int)$r->input('device')]);
            } elseif ($post && $action==='setup' && !$user['mfa'] && $user['available']) {
                $secret=random_bytes(20);
                session()->set('portal_key',[$user['id'],hash('sha256',$token),time()+600,$secret]);
                return Response::json(['key'=>DeskMfa::base32($secret)],200,self::HEADERS);
            } elseif ($post && $action==='security') {
                $key=session()->get('portal_key');
                $secret=$key && $key[0]===$user['id'] && $key[1]===hash('sha256',$token) && $key[2]>time()?$key[3]:null;
                $codes=Identity::security((int)$user['id'],$pass,$code,$secret);
                session()->remove('portal_key');
                db()->query('DELETE FROM portal_devices WHERE user_id=? AND digest<>?',[$user['id'],hash('sha256',$token)]);
                return Response::json(['codes'=>$codes],200,self::HEADERS);
            } else throw new DomainException('Unknown action.',404);
            return Response::json(['ok'=>true],200,self::HEADERS);
        } catch (DomainException $e) { return $this->error($e); }
    }
}
