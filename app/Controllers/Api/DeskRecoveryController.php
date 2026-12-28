<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\Mailer;
use App\Models\DeskSession;
use App\Models\User;
use Core\Request;
use Core\Response;

final class DeskRecoveryController
{
    public function forgot(Request $request): Response
    {
        $ok = Response::json(['success'=>true]);
        $email = $request->input('email');
        if (!is_string($email) || $request->input('_hp_check')) return $ok;
        $email = strtolower(trim($email));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) ||
            DeskSession::limited('forgot-ip:'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'),30) ||
            DeskSession::limited('forgot:'.$email,3)) return $ok;

        $base = rtrim((string)env('APP_URL',''),'/');
        if (!filter_var($base,FILTER_VALIDATE_URL) || !str_starts_with($base,'https://') ||
            !setting('smtp_host') || setting('smtp_host')==='localhost' ||
            !in_array(strtolower((string)setting('smtp_encryption','tls')),['ssl','tls'],true)) return $ok;

        // On PHP-FPM, return the same response before doing account lookup or sending mail.
        register_shutdown_function(static function() use ($email,$base) {
            session_write_close();
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            try {
                $user = User::findByEmail($email);
                if (!$user || $user['status']!=='active') return;
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256',$token);
                db()->query('INSERT INTO desk_password_resets(user_id,token_hash,version,expires)
                    VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),
                    version=VALUES(version),expires=VALUES(expires)',
                    [$user['id'],$hash,User::sessionVersion($user),time()+900]);
                $url = $base.'/admin/login#reset='.$token;
                $sent = (new Mailer())->send($user['email'],'Reset your Creatsify password',
                    '<p>Use this link within 15 minutes to choose a new staff password.</p><p><a href="'.e($url).'">Reset password</a></p><p>If you did not request this, ignore this email.</p>',
                    "Reset your staff password within 15 minutes at $url. If you did not request this, ignore this email.");
                if (!$sent) db()->query('DELETE FROM desk_password_resets WHERE token_hash=?',[$hash]);
            } catch (\Throwable) {
                error_log('Staff recovery submission unavailable.');
            }
        });
        return $ok;
    }

    public function reset(Request $request): Response
    {
        $token = $request->input('token');
        $password = $request->input('password');
        $invalid = Response::json(['error'=>'This link is invalid or expired. Request another.'],422);
        if ($request->input('_hp_check') || !is_string($token) || !preg_match('/^[0-9a-f]{64}$/D',$token) ||
            DeskSession::limited('reset:'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'),30)) return $invalid;
        if (!is_string($password) || !User::validNewPassword($password)) {
            return Response::json(['error'=>'Use at least 12 characters and no more than 72 bytes.'],422);
        }
        $hash = hash('sha256',$token);
        db()->beginTransaction();
        try {
            $reset = db()->fetchOne('SELECT * FROM desk_password_resets WHERE token_hash=? FOR UPDATE',[$hash]);
            $user = $reset ? db()->fetchOne('SELECT * FROM users WHERE id=? FOR UPDATE',[$reset['user_id']]) : null;
            if (!$user || $user['status']!=='active' || (int)$reset['expires']<=time() ||
                !hash_equals($reset['version'],User::sessionVersion($user))) {
                db()->rollback();
                return $invalid;
            }
            $id = (int)$user['id'];
            db()->query('DELETE FROM desk_password_resets WHERE user_id=?',[$id]);
            User::update($id,['password'=>$password]);
            db()->query('DELETE FROM desk_sessions WHERE user_id=?',[$id]);
            db()->query('DELETE FROM desk_rate_limits WHERE bucket=?',[hash('sha256','login:'.strtolower($user['email']))]);
            db()->commit();
            audit_log('password_recovered','user',$id);
            return Response::json(['success'=>true]);
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollback();
            throw $e;
        }
    }
}
