<?php
declare(strict_types=1);
namespace App\Portal;

use App\Models\{AgencyProject,Delivery};
use DomainException;

final class Projects
{
    public static function ensure(): void
    {
        AgencyProject::ensureSchema();
        Delivery::ensure();
        try { db()->query('SELECT 1 FROM portal_shares,portal_updates LIMIT 0'); }
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS portal_shares (
                file_id INT PRIMARY KEY, client_id INT NOT NULL, visible INT NOT NULL,
                FOREIGN KEY(file_id) REFERENCES delivery_files(id) ON DELETE CASCADE
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS portal_updates (
                id INT AUTO_INCREMENT PRIMARY KEY,project_id INT NOT NULL,client_id INT NOT NULL,
                author VARCHAR(160) NOT NULL, account_id INT NULL, file_id INT NULL,
                kind VARCHAR(20) NOT NULL,body TEXT NOT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX(project_id,client_id), FOREIGN KEY(project_id) REFERENCES agency_projects(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private const FILES=" FROM delivery_files f JOIN portal_shares s ON s.file_id=f.id
        JOIN agency_projects p ON p.id=f.project_id AND p.client_id=s.client_id
        WHERE s.visible=1 AND f.decision='approved' AND p.status<>'archived' AND p.client_id=?";

    public static function recent(int $client): array
    {
        self::ensure();
        return db()->fetchAll('SELECT f.name,f.revision'.self::FILES.' ORDER BY f.id DESC LIMIT 5',[$client]);
    }

    public static function file(int $client,int $file): array
    {
        $row=db()->fetchOne('SELECT f.name,f.content,f.digest'.self::FILES.' AND f.id=?',[$client,$file]);
        if (!$row || !hash_equals($row['digest'],hash('sha256',$row['content']))) throw new DomainException('File unavailable.',404);
        return $row;
    }

    public static function read(int $client,int $project): array
    {
        $record=db()->fetchOne("SELECT title,status,target_date FROM agency_projects WHERE client_id=? AND id=? AND status<>'archived'",[$client,$project]);
        if (!$record) throw new DomainException('Project unavailable.',404);
        $milestones=db()->fetchAll('SELECT title,due_date,status FROM agency_project_milestones WHERE agency_project_id=? ORDER BY sort_order,id',[$project]);
        $files=db()->fetchAll("SELECT f.id,f.revision,f.name,
            NOT EXISTS (SELECT 1 FROM delivery_files n JOIN portal_shares ns ON ns.file_id=n.id WHERE n.project_id=f.project_id
                AND n.series=f.series AND n.revision>f.revision AND ns.client_id=s.client_id AND ns.visible=1) latest,
            (SELECT u.kind FROM portal_updates u WHERE u.file_id=f.id AND u.client_id=s.client_id AND u.kind IN ('approved','revision') LIMIT 1) decision"
            .self::FILES.' AND f.project_id=? ORDER BY f.id DESC',[$client,$project]);
        $updates=db()->fetchAll("SELECT u.author,u.kind,u.body,u.created_at,f.name,f.revision FROM portal_updates u
            LEFT JOIN portal_shares s ON s.file_id=u.file_id AND s.client_id=u.client_id AND s.visible=1
            LEFT JOIN delivery_files f ON f.id=s.file_id
            WHERE u.client_id=? AND u.project_id=? AND (u.file_id IS NULL OR s.file_id IS NOT NULL) ORDER BY u.id DESC",[$client,$project]);
        return $record+compact('files','updates','milestones');
    }

    public static function staff(int $project,?array $input): array
    {
        self::ensure();
        $row=Delivery::project($project);
        $client=(int)$row['client_id'];
        if (!$client) throw new DomainException('Link a client first.');
        if ($input) Delivery::locked($project,function($locked) use($client,$project,$input) {
            if ($locked['client_id']!=$client) throw new DomainException('Client changed.',409);
            $file=(int)($input['file']??0);
            $kind=$input['kind']??'';
            if ($kind==='update') {
                self::add($client,$project,null,'Creatsify',null,'update',$input['body']??'');
            } elseif (in_array($kind,['share','hide'],true) && db()->fetchValue("SELECT id FROM delivery_files WHERE id=? AND project_id=? AND decision='approved'",[$file,$project])) {
                db()->query('INSERT INTO portal_shares(file_id,client_id,visible) VALUES(?,?,?) ON DUPLICATE KEY UPDATE visible=VALUES(visible),client_id=VALUES(client_id)',[$file,$client,(int)($kind==='share')]);
            } else throw new DomainException('Select an approved revision.');
            return $project;
        },true);
        return self::read($client,$project);
    }

    private static function add(int $client,int $project,?int $user,string $author,?int $file,string $kind,string $body): void
    {
        if (mb_strlen($body)>3000 || (!trim($body) && !in_array($kind,['approved','received'],true))) throw new DomainException('Write up to 3,000 characters.');
        db()->insert('portal_updates',['client_id'=>$client,'project_id'=>$project,'account_id'=>$user,'author'=>$author,
            'file_id'=>$file,'kind'=>$kind,'body'=>trim($body)]);
    }

    public static function respond(array $user,int $project,string $kind,int $file,string $body): void
    {
        Identity::transaction(function() use($user,$project,$kind,$file,$body) {
            $client=(int)$user['client_id'];
            db()->fetchValue('SELECT id FROM agency_projects WHERE id=? FOR UPDATE',[$project]);
            $data=self::read($client,$project);
            if ($kind==='received') {
                if ($data['status']!=='delivered' || db()->fetchValue("SELECT id FROM portal_updates WHERE project_id=? AND client_id=? AND kind='received'",[$project,$client])) throw new DomainException('Delivery unavailable.',409);
                $file=0;
            } elseif (in_array($kind,['approved','revision'],true)) {
                $row=array_column($data['files'],null,'id')[$file]??null;
                if (!$row || !$row['latest'] || $row['decision']) throw new DomainException('Choose the latest shared revision awaiting a decision.',409);
            } elseif ($kind!=='comment' || $file) throw new DomainException('Invalid response.');
            self::add($client,$project,(int)$user['id'],$user['name'],$file?:null,$kind,$body);
        });
    }
}
