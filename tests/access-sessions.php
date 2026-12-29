<?php
declare(strict_types=1);
use App\Models\{DeskSession,DeskExports,User};
use App\Helpers\DeskAccess;
require __DIR__.'/bootstrap.php';
foreach (['Models/DeskSession','Models/DeskExports','Models/User','Helpers/DeskAccess','Models/Role'] as $class) {
    require "app/$class.php";
}
function session() {
    static $session;
    return $session ??= new class {
        private array $values=[];
        public int $rotations=0;
        function has($key) {return isset($this->values[$key]);}
        function get($key,$default=null) {return $this->values[$key] ?? $default;}
        function set($key,$value) {$this->values[$key]=$value;}
        function remove($key) {unset($this->values[$key]);}
        function regenerate() {++$this->rotations;}
    };
}
function request() {return new class {function getUserAgent(){return 'local test';}};}
function auth() {return session()->get('auth_user');}
function auth_id(){return auth()['id'] ?? null;}

DeskSession::ensure();
foreach (['desk_sessions','users'] as $table) {
    $ddl=db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
db()->query('CREATE TEMPORARY TABLE desk_exports (user_id INT,section VARCHAR(40),token CHAR(32),expires DATETIME)');
$id=User::create(['name'=>'Fixture','email'=>'staff@example.invalid','role'=>'admin','status'=>'active','password'=>bin2hex(random_bytes(16))]);
$staff=User::findById($id);
check(!DeskSession::validate() && !DeskAccess::current()['permissions'],'Guests have no staff grants');
DeskSession::start($staff);
check(DeskSession::validate() && session()->rotations===1 && !isset(auth()['password']),'Rotate login and exclude password hashes');
$token=bin2hex(random_bytes(16));
db()->query("INSERT INTO desk_exports VALUES (?, 'clients', ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))",[$id,$token]);
check(DeskExports::find('clients',$token)!==null && !DeskExports::find('users',$token),'Bind download to its module');
db()->query('UPDATE desk_exports SET user_id=?',[$id+1]);
check(!DeskExports::find('clients',$token),'Reject cross-user file access');
db()->query('UPDATE desk_exports SET user_id=?,expires=NOW()',[$id]);
check(!DeskExports::find('clients',$token),'Reject expired downloads');
foreach (['idle','absolute','revoked','inactive','role changed'] as $case) {
    db()->query("UPDATE users SET status='active',role='admin' WHERE id=?",[$id]);
    DeskSession::start($staff);
    match ($case) {
        'idle'=>db()->query('UPDATE desk_sessions SET last_seen=?',[time()-1801]),
        'absolute'=>db()->query('UPDATE desk_sessions SET started=?',[time()-43201]),
        'revoked'=>db()->query('DELETE FROM desk_sessions'),
        'inactive'=>db()->query("UPDATE users SET status='inactive'"),
        'role changed'=>db()->query("UPDATE users SET role='editor'"),
    };
    check(!DeskSession::validate(true) && !auth() && !DeskAccess::can('clients.view'),"End session when $case");
}
