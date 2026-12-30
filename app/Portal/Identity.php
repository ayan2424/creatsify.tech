<?php
declare(strict_types=1);
namespace App\Portal;

use App\Helpers\DeskMfa;
use App\Models\ClientWorkspace;
use DomainException;

final class Identity
{
    public static function ensure(): void
    {
        ClientWorkspace::ensure();
        try {
            db()->query('SELECT 1 FROM portal_users,portal_devices,portal_mfa LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS portal_users (
                id INT AUTO_INCREMENT PRIMARY KEY,client_id INT NOT NULL,contact_id INT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,credential VARCHAR(255) NULL,
                proof CHAR(64) NULL UNIQUE,expires BIGINT NULL,welcome INT DEFAULT 1,
                FOREIGN KEY(client_id) REFERENCES crm_clients(id) ON DELETE CASCADE,
                FOREIGN KEY(contact_id) REFERENCES crm_contacts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS portal_devices (
                id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,digest CHAR(64) UNIQUE NOT NULL,
                agent VARCHAR(160) NOT NULL,started BIGINT NOT NULL,seen BIGINT NOT NULL,
                FOREIGN KEY(user_id) REFERENCES portal_users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS portal_mfa (
                user_id INT PRIMARY KEY, secret VARBINARY(180) NOT NULL, recovery TEXT NOT NULL,
                used_step BIGINT NOT NULL, FOREIGN KEY(user_id) REFERENCES portal_users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB");
        }
    }

    public static function transaction(callable $callback): mixed
    {
        db()->beginTransaction();
        try {
            $result=$callback();
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function contacts(int $client): array
    {
        return db()->fetchAll("SELECT p.*,u.id AS account,IF(u.credential IS NULL,'Invited','Active') AS state
            FROM (SELECT id AS client_id,0 AS contact,name,email FROM crm_clients WHERE id=?
            UNION ALL SELECT client_id,id,name,email FROM crm_contacts WHERE client_id=?) p
            LEFT JOIN portal_users u ON u.client_id=p.client_id AND COALESCE(u.contact_id,0)=p.contact
            ORDER BY contact",[$client,$client]);
    }

    public static function invite(int $client,int $contact): array
    {
        return self::transaction(function() use($client,$contact) {
            $person=$contact?db()->fetchOne('SELECT email FROM crm_contacts WHERE client_id=? AND id=? FOR UPDATE',[$client,$contact])
                :db()->fetchOne('SELECT email FROM crm_clients WHERE id=? FOR UPDATE',[$client]);
            $email=strtolower(trim($person['email']??''));
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Select a valid contact.');
            $row=db()->fetchOne('SELECT * FROM portal_users WHERE email=? OR (client_id=? AND COALESCE(contact_id,0)=?) FOR UPDATE',[$email,$client,$contact]);
            if ($row && ($row['credential'] || $row['client_id']!=$client || (int)$row['contact_id']!==$contact || $email!==$row['email'])) {
                throw new DomainException('This address or contact already has portal access. Revoke it first.',409);
            }
            $id=$row['id']??db()->insert('portal_users',['client_id'=>$client,'contact_id'=>$contact?:null,'email'=>$email]);
            return [$email,self::issue((int)$id,86400)];
        });
    }

    private static function issue(int $id,int $life): string
    {
        $token=bin2hex(random_bytes(32));
        db()->query('UPDATE portal_users SET proof=?,expires=? WHERE id=?',[hash('sha256',$token),time()+$life,$id]);
        return $token;
    }

    private const ACCOUNT=" FROM portal_users u JOIN crm_clients c ON c.id=u.client_id
        LEFT JOIN crm_contacts t ON t.id=u.contact_id AND t.client_id=c.id
        WHERE BINARY u.email=LOWER(TRIM(IF(u.contact_id IS NULL,c.email,t.email))) AND ";

    public static function forgot(string $email): ?string
    {
        return self::transaction(function() use($email) {
            $id=db()->fetchValue('SELECT u.id'.self::ACCOUNT.'u.email=? AND u.credential IS NOT NULL FOR UPDATE',[$email]);
            return $id?self::issue((int)$id,900):null;
        });
    }

    public static function password(string $token,string $password): void
    {
        if (strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) throw new DomainException('Use 12 to 72 bytes for your password.');
        self::transaction(function() use($token,$password) {
            $id=db()->fetchValue('SELECT u.id'.self::ACCOUNT.'u.proof=? AND u.expires>? FOR UPDATE',[hash('sha256',$token),time()]);
            if (!$id) throw new DomainException('This link has expired or was already used.',410);
            db()->query('UPDATE portal_users SET credential=?,proof=NULL,expires=NULL WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
            db()->query('DELETE FROM portal_devices WHERE user_id=?',[$id]);
        });
    }

    public static function login(string $email,string $password,string $code,string $agent): string
    {
        return self::transaction(function() use($email,$password,$code,$agent) {
            $row=db()->fetchOne('SELECT u.id,u.credential'.self::ACCOUNT.'u.email=? FOR UPDATE',[$email]);
            $hash=$row['credential']??'$2y$12$O5Rcpv7FWlBfRcNDa6ttDuizZZCFKiuu2On8pIaCrN6Ym2PePPGGm';
            if (strlen($password)>72 || str_contains($password,"\0") || !password_verify($password,$hash) || empty($row['credential'])) {
                throw new DomainException('Check your client email and password.',401);
            }
            $id=(int)$row['id'];
            $mfa=db()->fetchOne('SELECT * FROM portal_mfa WHERE user_id=? FOR UPDATE',[$id]);
            if ($mfa && !DeskMfa::consume($mfa,$code,true)) throw new DomainException('Enter a fresh authenticator or recovery code.',403);
            $token=bin2hex(random_bytes(32));
            db()->query('DELETE FROM portal_devices WHERE user_id=? AND (seen<? OR started<?)',[$id,time()-1800,time()-43200]);
            db()->insert('portal_devices',['user_id'=>$id,'digest'=>hash('sha256',$token),'agent'=>mb_substr($agent,0,160),'started'=>time(),'seen'=>time()]);
            return $token;
        });
    }

    public static function current(string $token): ?array
    {
        if ($token==='') return null;
        $row=db()->fetchOne('SELECT u.id,u.client_id,u.email,u.welcome,COALESCE(t.name,c.name) AS name,c.company,
            EXISTS(SELECT 1 FROM portal_mfa WHERE user_id=u.id) AS mfa'.self::ACCOUNT.'
            EXISTS(SELECT 1 FROM portal_devices WHERE user_id=u.id AND digest=? AND seen>? AND started>?)',
            [hash('sha256',$token),time()-1800,time()-43200]);
        if (!$row) return null;
        db()->query('UPDATE portal_devices SET seen=? WHERE digest=?',[time(),hash('sha256',$token)]);
        $row['devices']=db()->fetchAll('SELECT id,agent,seen,digest=? AS current FROM portal_devices WHERE user_id=? AND seen>? AND started>? ORDER BY seen DESC',
            [hash('sha256',$token),$row['id'],time()-1800,time()-43200]);
        $row['available']=DeskMfa::available();
        return $row;
    }

    public static function security(int $id,string $password,string $code,?string $secret): array
    {
        return self::transaction(function() use($id,$password,$code,$secret) {
            $hash=db()->fetchValue('SELECT credential FROM portal_users WHERE id=? FOR UPDATE',[$id]);
            if (!$hash || !password_verify($password,$hash)) throw new DomainException('Confirm your password.');
            $row=db()->fetchOne('SELECT * FROM portal_mfa WHERE user_id=? FOR UPDATE',[$id]);
            if ($row) {
                if (!DeskMfa::consume($row,$code,true)) throw new DomainException('Check your code.');
                db()->query('DELETE FROM portal_mfa WHERE user_id=?',[$id]);
                return [];
            }
            if (!$secret || !DeskMfa::available() || !($step=DeskMfa::step($secret,$code,time()))) throw new DomainException('Check your setup key and code.');
            return DeskMfa::enroll($id,$secret,$step,true);
        });
    }
}
