<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\DeskAccess;
use App\Models\Role;
use App\Models\User;
use Core\Request;
use Core\Response;

final class DeskStaffController
{
    private function error(string $error='Owner access required.',int $status=403): Response
    {
        return Response::json(['error'=>$error],$status);
    }

    private function value(Request $request,string $key): string
    {
        $value = $request->input($key);
        return is_string($value) ? trim($value) : '';
    }

    /** Serialize assignment with role changes so stale edits cannot leave an orphaned user. */
    private function write(callable $change): Response
    {
        db()->beginTransaction();
        try {
            db()->fetchAll('SELECT id FROM roles ORDER BY id FOR UPDATE');
            $actor = db()->fetchOne('SELECT role,status FROM users WHERE id=? FOR UPDATE',[auth_id()]);
            $response = ($actor && $actor['role']==='super_admin' && $actor['status']==='active')
                ? $change() : $this->error();
            if ($response->getStatusCode()===200) db()->commit();
            else db()->rollback();
            return $response;
        } catch (\Throwable $e) {
            if (db()->inTransaction()) db()->rollback();
            if ($e instanceof \PDOException && $e->getCode()==='23000') {
                return $this->error('That email, role or team link is already in use.',409);
            }
            throw $e;
        }
    }

    public function roles(): Response
    {
        if (!DeskAccess::can('roles.view')) return $this->error();
        $roles = [];
        foreach (Role::all() as $row) {
            $roles[] = [
                'id'=>(int)$row['id'],'slug'=>$row['slug'],'name'=>$row['name'],
                'builtin'=>in_array($row['slug'],DeskAccess::BUILTINS,true),
            ] + DeskAccess::grants($row['slug'],$row['permissions']);
        }
        return Response::json(['roles'=>$roles,'catalog'=>DeskAccess::catalog(),'assignable'=>DeskAccess::ASSIGNABLE]);
    }

    public function saveRole(Request $request): Response
    {
        if (!DeskAccess::can('roles.edit')) return $this->error();
        return $this->write(function() use ($request) {
            $slug = $this->value($request,'slug');
            $name = $this->value($request,'name');
            $role = $slug!=='' ? Role::findBySlug($slug) : null;
            if ($slug!=='' && (!$role || $role['slug']!==$slug || in_array($slug,DeskAccess::BUILTINS,true))) {
                return $this->error('Choose a custom role.',422);
            }
            if ($request->input('remove')) {
                if (!$role) return $this->error('Choose a role.',422);
                if (db()->fetchValue('SELECT 1 FROM users WHERE role=? LIMIT 1',[$slug])) {
                    return $this->error('Reassign all staff using this role first.',409);
                }
                Role::delete((int)$role['id']);
                audit_log('delete_role','role',(int)$role['id'],$slug);
                return Response::json(['success'=>true]);
            }
            if ($name==='' || mb_strlen($name)>50) return $this->error('Use a name up to 50 characters.',422);
            if (db()->fetchValue('SELECT 1 FROM roles WHERE name=? AND slug<>?',[$name,$slug])) {
                return $this->error('That role name is taken.',409);
            }
            $slug = $slug ?: 'custom_'.bin2hex(random_bytes(8));
            $config = ['permissions'=>$request->input('permissions'),'scopes'=>$request->input('scopes')];
            $grants = DeskAccess::grants($slug,json_encode($config,JSON_THROW_ON_ERROR));
            if (!$grants['permissions'] || !is_array($config['permissions']) ||
                count($grants['permissions'])!==count($config['permissions'])) {
                return $this->error('Choose supported actions, including View for each enabled module.',422);
            }
            $data = ['name'=>$name,'permissions'=>json_encode($grants,JSON_THROW_ON_ERROR)];
            if ($role) {
                $id = (int)$role['id'];
                Role::update($id,$data);
                db()->query('DELETE FROM desk_sessions WHERE user_id IN (SELECT id FROM users WHERE role=?)',[$slug]);
            } else {
                $id = Role::create($data+['slug'=>$slug]);
            }
            audit_log($role?'update_role':'create_role','role',$id,['role'=>$slug]+$grants);
            return Response::json(['success'=>true]);
        });
    }

    public function users(): Response
    {
        if (!DeskAccess::can('users.view')) return $this->error();
        return Response::json([
            'users'=>User::all(),
            'roles'=>db()->fetchAll('SELECT slug,name FROM roles ORDER BY id'),
            'members'=>db()->fetchAll('SELECT id,name,user_id FROM team_members ORDER BY name'),
        ]);
    }

    public function saveUser(Request $request): Response
    {
        if (!DeskAccess::can('users.edit')) return $this->error();
        return $this->write(function() use ($request) {
            $id = (int)$request->input('id',0);
            $user = $id ? db()->fetchOne('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]) : null;
            if ($id && !$user) return $this->error('No such account.',404);
            if ($request->input('remove')) {
                if (!$user || $id===auth_id() || $user['role']==='super_admin') {
                    return $this->error('Cannot delete this account.',403);
                }
                db()->query('UPDATE team_members SET user_id=NULL WHERE user_id=?',[$id]);
                db()->query('DELETE FROM desk_mfa WHERE user_id=?',[$id]);
                db()->query('DELETE FROM desk_sessions WHERE user_id=?',[$id]);
                User::delete($id);
                audit_log('delete_user','user',$id);
                return Response::json(['success'=>true]);
            }
            $name = $this->value($request,'name');
            $phone = $this->value($request,'phone');
            $email = strtolower($this->value($request,'email'));
            $role = $this->value($request,'role');
            $status = $this->value($request,'status');
            $password = $request->input('password','');
            $member = (int)$request->input('member',0);
            if ($name==='' || mb_strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) ||
                strlen($email)>150 || mb_strlen($phone)>50 || !in_array($status,['active','inactive','suspended'],true) ||
                (Role::findBySlug($role)['slug'] ?? null)!==$role) {
                return $this->error('Check the name, email, role and status.',422);
            }
            if (!is_string($password) || ((!$user || $password!=='') && !User::validNewPassword($password))) {
                return $this->error('Use at least 12 characters and no more than 72 bytes.',422);
            }
            if ($id===auth_id() && ($role!=='super_admin' || $status!=='active' || $password!=='' ||
                $email!==strtolower($user['email']))) {
                return $this->error('Your own login and owner access are protected.',403);
            }
            if ($member && !db()->fetchValue('SELECT id FROM team_members WHERE id=? AND (user_id IS NULL OR user_id=?) FOR UPDATE',[$member,$id])) {
                return $this->error('Choose an available team profile.',409);
            }
            $data = compact('name','email','phone','role','status','password');
            if ($id) {
                User::update($id,$data);
                if ($id!==auth_id()) db()->query('DELETE FROM desk_sessions WHERE user_id=?',[$id]);
            } else {
                $id = User::create($data);
            }
            db()->query('UPDATE team_members SET user_id=NULL WHERE user_id=?',[$id]);
            if ($member) db()->query('UPDATE team_members SET user_id=? WHERE id=?',[$id,$member]);
            audit_log($user?'update_user':'create_user','user',$id,compact('role','status','member'));
            return Response::json(['success'=>true]);
        });
    }
}
