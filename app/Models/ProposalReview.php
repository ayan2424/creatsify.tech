<?php
declare(strict_types=1);
namespace App\Models;

final class ProposalReview extends DocumentReview
{
    protected const REVIEWS='proposal_reviews', VERSIONS='proposal_versions', DOCUMENT=Proposal::class;
    public static function invalidate(int $version): void
    {
        if (db()->fetchValue("SELECT id FROM proposal_reviews WHERE version_id=? AND state='accepted'",[$version])) {
            throw new \DomainException('An approved proposal is locked. Create a separate proposal.',409);
        }
        db()->query("UPDATE proposal_reviews SET state='superseded',closed=?,code_digest=NULL,proof_digest=NULL WHERE version_id=? AND state='pending'",[time(),$version]);
    }

    /** Read approved terms inside a transaction holding the client row lock. */
    public static function accepted(int $client,int $version,string $email): array
    {
        $row=self::version($client,$version);
        $review=db()->fetchOne('SELECT * FROM proposal_reviews WHERE version_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$version]);
        if (!$review || $review['state']!=='accepted' || !$review['verified'] || !$review['closed']
            || !$review['signer'] || $review['email']!==$email
            || !hash_equals($review['snapshot_digest'],hash('sha256',$row['snapshot']))) {
            throw new \DomainException('A verified approval for this client and revision is required.',409);
        }
        return [json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR),(int)$row['revision']];
    }

}
