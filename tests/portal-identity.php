<?php
declare(strict_types=1);
use App\Portal\Identity;
require __DIR__.'/bootstrap.php';
Identity::ensure();
function denied(callable $op,string $reason): void {
    try { $op(); } catch (DomainException) { check(true,$reason);return; }
    throw new RuntimeException($reason);
}
$email=bin2hex(random_bytes(8)).'@example.invalid';
$pass=bin2hex(random_bytes(12));
$id=(int)db()->insert('crm_clients',['name'=>'Portal QA','email'=>$email]);
try {
    $contact=(int)db()->insert('crm_contacts',['client_id'=>$id,'name'=>'Reviewer','email'=>'review'.$email,'position'=>'','phone'=>'']);
    denied(fn()=>Identity::invite($id+1,$contact),'Cannot invite another client contact');
    [, $expired]=Identity::invite($id,0);
    db()->query('UPDATE portal_users SET expires=1 WHERE client_id=?',[$id]);
    denied(fn()=>Identity::password($expired,$pass),'Expired activation');
    [, $token]=Identity::invite($id,0);
    Identity::password($token,$pass);
    denied(fn()=>Identity::password($token,$pass),'Single-use activation');
    denied(fn()=>Identity::login($email,'bad','','Test'),'Incorrect password');
    $session=Identity::login($email,$pass,'','Test');
    $user=Identity::current($session);
    check($user['client_id']==$id && !isset($user['credential'],$user['proof']),'Only public identity fields returned');
    check(!Identity::current(hash('sha256',$session)),'A digest is not a session');
    check(!db()->fetchValue('SELECT id FROM users WHERE email=?',[$email]),'Staff identity separate');
    [, $token]=Identity::invite($id,$contact);
    Identity::password($token,$pass);
    $second=Identity::login('review'.$email,$pass,'','Tester');
    check(Identity::current($second)['id']!=$user['id'],'Independent contacts');
    db()->query('DELETE FROM crm_contacts WHERE id=?',[$contact]);
    check(!Identity::current($second),'Removed contact loses access');
    Identity::password(Identity::forgot($email),$pass);
    check(!Identity::current($session),'Password recovery invalidates sessions');
    $session=Identity::login($email,$pass,'','Test');
    db()->query('UPDATE crm_clients SET email=? WHERE id=?',['changed'.$email,$id]);
    check(!Identity::current($session) && !Identity::forgot($email),'Changed addresses lose access');
} finally { db()->query('DELETE FROM crm_clients WHERE id=?',[$id]); }
