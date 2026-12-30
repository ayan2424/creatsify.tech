<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class ProposalProject
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM proposal_projects LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            AgencyProject::ensureSchema();
            db()->query("CREATE TABLE IF NOT EXISTS proposal_projects (
                version_id INT PRIMARY KEY, project_id INT NOT NULL UNIQUE,
                created_by INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (version_id) REFERENCES proposal_versions(id) ON DELETE RESTRICT,
                FOREIGN KEY (project_id) REFERENCES agency_projects(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private static function allowed(): bool
    {
        return DeskAccess::can('proposals.view') && DeskAccess::can('proposals.edit')
            && DeskAccess::can('agency-projects.view') && DeskAccess::can('agency-projects.create')
            && DeskAccess::scope('agency-projects')==='all';
    }

    /** Called after the parent proposal has passed its client and revision access checks. */
    public static function action(int $client,int $version): array
    {
        if (!DeskAccess::can('agency-projects.view')) return [];
        self::ensure();
        $id=db()->fetchValue('SELECT project_id FROM proposal_projects WHERE version_id=?',[$version]);
        if (!$id) return ['can_convert'=>self::allowed()];
        $visible=db()->fetchValue('SELECT id FROM agency_projects WHERE id=? AND client_id=? AND '
            .DeskRows::where('agency-projects'),[$id,$client]);
        return $visible ? ['project_id'=>(int)$visible] : [];
    }

    public static function convert(int $client,int $version): int
    {
        if (!self::allowed()) throw new \DomainException('Project creation requires full project access and proposal editing.',403);
        // Finish schema checks before locking records. MySQL DDL would commit the conversion.
        Proposal::ensure();
        AgencyProject::ensureSchema();
        self::ensure();
        db()->beginTransaction();
        try {
            $account=Proposal::client($client,'edit',true);
            [$snapshot,$revision]=ProposalReview::accepted($client,$version,$account['email']??'');
            if (db()->fetchValue('SELECT project_id FROM proposal_projects WHERE version_id=? FOR UPDATE',[$version])) {
                throw new \DomainException('A project already exists. Reopen this proposal to view it.',409);
            }
            $minor=$snapshot['total'];
            if (!is_int($minor) || $minor<0 || $minor>999999999999) {
                throw new \DomainException('The approved amount exceeds the project limit.',422);
            }
            $notes=["Proposal #$version · Revision $revision"];
            foreach ($snapshot['lines'] as $line) $notes[]=$line['qty'].' × '.$line['description'];
            foreach (['exclusions','revisions','milestones','timeline'] as $key) {
                if ($snapshot[$key]!=='') $notes[]="\n".ucfirst($key)."\n".$snapshot[$key];
            }
            $id=AgencyProject::create([
                'project_code'=>'PR-'.$version.'-'.strtoupper(bin2hex(random_bytes(5))),
                'client_id'=>$client,'title'=>$snapshot['title'],'project_type'=>'Custom project',
                'summary'=>$snapshot['scope'],'scope_notes'=>implode("\n",$notes),
                'status'=>'planning','priority'=>'medium','currency'=>$snapshot['currency'],
                'deal_value'=>sprintf('%d.%02d',intdiv($minor,100),$minor%100),'created_by'=>auth_id(),
            ]);
            db()->insert('proposal_projects',['version_id'=>$version,'project_id'=>$id,'created_by'=>auth_id()]);
            db()->commit();
            return $id;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }
}
