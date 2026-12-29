<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\DeskAccess;
use App\Helpers\DeskMfa;
use App\Models\DeskSession;
use App\Models\User;
use Core\Request;
use Core\Response;

final class DeskAuthController
{
    private const HEADERS = ['Cache-Control'=>'private, no-store'];
    private const DUMMY = '$2y$12$sqBwZ8al9jaFW3Vo5MRGBu5YWZ1XmdCjs5Q9kOqPHGXtPZmpyP8bO';

    private function error(string $message,int $status = 422): Response
    {
        if (db()->inTransaction()) db()->rollback();
        return Response::json(['error'=>$message],$status,self::HEADERS);
    }

    private function identity(bool $challenge = false): Response
    {
        $user = $challenge ? null : auth();
        return Response::json([
            'user'=>$user ? array_intersect_key($user,array_flip(['id','name','email','role'])) : null,
            'permissions'=>$user ? DeskAccess::current()['permissions'] : [],
            'csrf'=>csrf_token(),'requiresCode'=>$challenge,
        ],200,self::HEADERS);
    }

    public function session(): Response
    {
        DeskSession::validate(request()->get('activity') === '1');
        return $this->identity();
    }

    public function login(Request $request): Response
    {
        if ($request->input('_hp_check')) return $this->error('Unable to sign in.',401);
        $email = $request->input('email');
        $password = $request->input('password');
        $code = $request->input('code','');
        if (!is_string($email) || !filter_var(trim($email),FILTER_VALIDATE_EMAIL) ||
            !is_string($password) || $password==='' || strlen($password)>4096 || !is_string($code)) {
            return $this->error('Enter your email and password.');
        }
        $email = strtolower(trim($email));
        $bucket = 'login:'.$email;
        if (DeskSession::limited('remote:'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'),100) ||
            DeskSession::limited($bucket,10)) {
            return $this->error('Too many attempts. Try again in 15 minutes.',429);
        }
        $user = User::findByEmail($email);
        if (!User::verifyPassword($password,$user['password'] ?? self::DUMMY) || !$user || $user['status']!=='active') {
            audit_log('signin_denied','user',$user['id'] ?? null);
            return $this->error('Invalid email or password.',401);
        }
        $id = (int)$user['id'];
        db()->beginTransaction();
        try {
            $locked = db()->fetchOne('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);
            if (!$locked || $locked['status']!=='active' || !hash_equals(User::sessionVersion($user),User::sessionVersion($locked))) {
                return $this->error('Please sign in again.',401);
            }
            $mfa = db()->fetchOne('SELECT * FROM desk_mfa WHERE user_id=? FOR UPDATE',[$id]);
            if ($mfa && trim($code)==='') {
                db()->commit();
                return $this->identity(true);
            }
            if ($mfa && !DeskMfa::consume($mfa,trim($code))) {
                db()->rollback();
                audit_log('second_factor_denied','user',$id);
                return $this->error('Use a fresh authenticator code or an unused recovery code.',401);
            }
            if (User::needsRehash($user['password'])) {
                $user['password'] = User::hashPassword($password);
                db()->query('UPDATE users SET password=? WHERE id=?',[$user['password'],$id]);
            }
            db()->query('DELETE FROM desk_rate_limits WHERE bucket=?',[hash('sha256',$bucket)]);
            DeskSession::start($user);
            db()->commit();
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollback();
            throw $e;
        }
        audit_log('user_login','user',$id);
        return $this->identity();
    }

    public function logout(): Response
    {
        if (auth_id()) audit_log('user_logout','user',auth_id());
        DeskSession::clear();
        return $this->identity();
    }

    public function security(): Response
    {
        $sessions = db()->fetchAll('SELECT id,agent,started,last_seen FROM desk_sessions
            WHERE user_id=? AND last_seen>? AND started>? ORDER BY last_seen DESC',[auth_id(),time()-1800,time()-43200]);
        foreach ($sessions as &$item) {
            $item['current'] = hash_equals(DeskSession::id(),$item['id']);
            unset($item['id']);
        }
        $mfa = db()->fetchOne('SELECT recovery FROM desk_mfa WHERE user_id=?',[auth_id()]);
        return Response::json(['sessions'=>$sessions,'enabled'=>(bool)$mfa,'available'=>DeskMfa::available(),
            'remaining'=>$mfa ? count(json_decode($mfa['recovery'],true)) : 0]);
    }

    public function update(Request $request): Response
    {
        $id = auth_id();
        $action = $request->input('action');
        if ($action==='revoke') {
            db()->query('DELETE FROM desk_sessions WHERE user_id=? AND id<>?',[$id,DeskSession::id()]);
            audit_log('revoke_other_sessions','user',$id);
            return Response::json(['success'=>true]);
        }
        if (!in_array($action,['password','setup','enable','disable'],true)) return $this->error('Choose an action.');
        if (DeskSession::limited('security:'.$id,15)) return $this->error('Try again in 15 minutes.',429);
        $password = $request->input('password');
        $code = $request->input('code','');
        if (!is_string($password) || !is_string($code)) return $this->error('Enter your current password.');
        db()->beginTransaction();
        try {
            $user = db()->fetchOne('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);
            if (!$user || !User::verifyPassword($password,$user['password'])) return $this->error('Check your current password.');
            $mfa = db()->fetchOne('SELECT * FROM desk_mfa WHERE user_id=? FOR UPDATE',[$id]);
            if ($mfa && !DeskMfa::consume($mfa,trim($code))) return $this->error('Use a fresh code or recovery code.');
            $codes = [];
            if ($action==='password') {
                $new = $request->input('newPassword');
                if (!is_string($new) || !User::validNewPassword($new) || $new===$password) {
                    return $this->error('Choose a different password of at least 12 characters and up to 72 bytes.');
                }
                $user['password'] = User::hashPassword($new);
                db()->query('UPDATE users SET password=? WHERE id=?',[$user['password'],$id]);
            } elseif ($action==='disable') {
                if (!$mfa) return $this->error('Two-factor authentication is already off.');
                db()->query('DELETE FROM desk_mfa WHERE user_id=?',[$id]);
            } else {
                if ($mfa || !DeskMfa::available()) return $this->error('Authenticator setup unavailable.');
                if ($action==='setup') {
                    $secret = random_bytes(20);
                    session()->set('desk_enroll',['secret'=>$secret,'expires'=>time()+600]);
                    db()->commit();
                    return Response::json(['key'=>DeskMfa::base32($secret)]);
                }
                $pending = session()->get('desk_enroll');
                if (!$pending || $pending['expires']<time()) return $this->error('Setup expired. Start again.');
                $step = DeskMfa::step($pending['secret'],trim($code),time());
                if ($step===null) return $this->error('Check the code and your device clock.');
                $codes = DeskMfa::enroll($id,$pending['secret'],$step);
            }
            db()->query('DELETE FROM desk_sessions WHERE user_id=?',[$id]);
            DeskSession::start($user);
            db()->commit();
            audit_log('security_'.$action,'user',$id);
            return Response::json(['csrf'=>csrf_token(),'codes'=>$codes]);
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollback();
            throw $e;
        }
    }
}
