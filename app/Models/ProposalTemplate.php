<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\DeskAccess;

final class ProposalTemplate
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM proposal_templates LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS proposal_templates (
                id INT AUTO_INCREMENT PRIMARY KEY, series CHAR(32) NOT NULL, revision INT NOT NULL,
                latest TINYINT NOT NULL DEFAULT 1, author_id INT NOT NULL, title VARCHAR(140) NOT NULL,
                total_minor BIGINT NOT NULL, currency CHAR(3) NOT NULL, snapshot MEDIUMTEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY series_version (series,revision), INDEX current_versions(latest,id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private static function authorize(string $action): void
    {
        if (!DeskAccess::can('proposals.view') || !DeskAccess::can("proposal-templates.$action")) {
            throw new \DomainException('Template access required.',403);
        }
    }

    public static function save(array $input): int
    {
        $base=filter_var($input['base']??0,FILTER_VALIDATE_INT);
        if ($base===false || $base<0) throw new \DomainException('Select a valid template revision.');
        self::authorize($base?'edit':'create');
        // Only the fields accepted by the calculator are shared. Never copy a client snapshot.
        db()->beginTransaction();
        try {
            $snapshot=Proposal::calculate($input);
            $series=bin2hex(random_bytes(16));
            $revision=1;
            if ($base) {
                $row=db()->fetchOne('SELECT series,revision,latest FROM proposal_templates WHERE id=? FOR UPDATE',[$base]);
                if (!$row || !$row['latest']) throw new \DomainException('This template changed. Open the latest version.',409);
                $revision=1+(int)$row['revision'];
                $series=$row['series'];
                db()->query('UPDATE proposal_templates SET latest=0 WHERE id=?',[$base]);
            }
            $id=db()->insert('proposal_templates',['series'=>$series,'revision'=>$revision,'author_id'=>auth_id(),
                'title'=>$snapshot['title'],'total_minor'=>$snapshot['total'],'currency'=>$snapshot['currency'],
                'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR)]);
            db()->commit();
            return (int)$id;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function browse(int $page,string $query,bool $history): array
    {
        self::authorize('view');
        $term='%'.strtr(mb_substr(trim($query),0,100),['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $sql="FROM proposal_templates WHERE title LIKE ? ESCAPE '!'".($history?'':' AND latest=1');
        $pages=max(1,(int)ceil(db()->fetchValue('SELECT COUNT(*) '.$sql,[$term])/8));
        $page=min(max(1,$page),$pages);
        $offset=($page-1)*8;
        $rows=db()->fetchAll("SELECT id,title,revision,latest,total_minor,currency,created_at $sql ORDER BY id DESC LIMIT 8 OFFSET $offset",[$term]);
        return compact('rows','page','pages');
    }

    public static function read(int $id): array
    {
        self::authorize('view');
        $row=db()->fetchOne('SELECT snapshot,revision,latest FROM proposal_templates WHERE id=?',[$id]);
        if (!$row) throw new \DomainException('Template unavailable.',404);
        return json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR)+['revision'=>$row['revision'],'latest'=>$row['latest']];
    }

    public static function source(int $id): array
    {
        self::authorize('view');
        $row=db()->fetchOne('SELECT id,revision FROM proposal_templates WHERE id=? AND latest=1 FOR UPDATE',[$id]);
        if (!$row) throw new \DomainException('Template revised. Start from the latest version.',409);
        return $row;
    }
}
