<?php
declare(strict_types=1);
namespace App\Models;

final class ProposalReview
{
    private const UNAVAILABLE='This review is no longer available. Ask the studio for a new link.';

    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM proposal_reviews LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS proposal_reviews (
                id INT AUTO_INCREMENT PRIMARY KEY, version_id INT NOT NULL, staff_id INT NOT NULL,
                token_digest CHAR(64) NOT NULL UNIQUE, snapshot_digest CHAR(64) NOT NULL,
                email VARCHAR(254) NOT NULL, issued BIGINT NOT NULL, expires BIGINT NOT NULL,
                state VARCHAR(24) NOT NULL DEFAULT 'pending', closed BIGINT NULL,
                sent BIGINT NULL, sends INT NOT NULL DEFAULT 0, attempts INT NOT NULL DEFAULT 0,
                code_digest CHAR(64) NULL, proof_digest CHAR(64) NULL, verified BIGINT NULL,
                signer VARCHAR(150) NULL, feedback TEXT NULL,
                INDEX version_history(version_id,id),
                FOREIGN KEY (version_id) REFERENCES proposal_versions(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public static function status(int $version): ?array
    {
        $row=db()->fetchOne('SELECT id,state,issued,expires,closed,verified,signer,feedback FROM proposal_reviews WHERE version_id=? ORDER BY id DESC LIMIT 1',[$version]);
        if ($row && $row['state']==='pending' && $row['expires']<=time()) $row['state']='expired';
        return $row;
    }

    public static function invalidate(int $version): void
    {
        if (db()->fetchValue("SELECT id FROM proposal_reviews WHERE version_id=? AND state='accepted'",[$version])) {
            throw new \DomainException('An approved proposal is locked. Create a separate proposal.',409);
        }
        db()->query("UPDATE proposal_reviews SET state='superseded',closed=?,code_digest=NULL,proof_digest=NULL WHERE version_id=? AND state='pending'",[time(),$version]);
    }

    private static function version(int $client,int $version): array
    {
        $row=db()->fetchOne('SELECT id,series,revision,snapshot FROM proposal_versions WHERE client_id=? AND id=? FOR UPDATE',[$client,$version]);
        if (!$row || db()->fetchValue('SELECT id FROM proposal_versions WHERE series=? AND revision>? LIMIT 1 FOR UPDATE',[$row['series'],$row['revision']])) {
            throw new \DomainException(self::UNAVAILABLE,410);
        }
        return $row;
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

    public static function manage(int $client,int $version,string $action,int $previous,int $days): array
    {
        if (!in_array($action,['issue','revoke'],true) || ($action==='issue' && !in_array($days,[1,3,7,14,30],true))) {
            throw new \DomainException('Select a valid review action and expiry.');
        }
        db()->beginTransaction();
        try {
            $account=Proposal::client($client,'send',true);
            $row=self::version($client,$version);
            $last=self::status($version);
            if ((int)($last['id']??0)!==$previous || ($last && !in_array($last['state'],['pending','expired','revoked'],true))) {
                throw new \DomainException('Review status changed. Reopen this proposal.',409);
            }
            if ($action==='revoke' && (!$last || $last['state']!=='pending')) throw new \DomainException('There is no active link.',409);
            db()->query("UPDATE proposal_reviews SET state='revoked',closed=?,proof_digest=NULL,code_digest=NULL WHERE version_id=? AND state='pending'",[time(),$version]);
            $result=[];
            if ($action==='issue') {
                $email=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR)['client']['email']??'';
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || $email!==$account['email']) {
                    throw new \DomainException('Save a new revision with the current client email first.',409);
                }
                $token=bin2hex(random_bytes(32));
                db()->insert('proposal_reviews',['version_id'=>$version,'staff_id'=>auth_id(),'email'=>$email,
                    'token_digest'=>hash('sha256',$token),'snapshot_digest'=>hash('sha256',$row['snapshot']),
                    'issued'=>time(),'expires'=>time()+$days*86400]);
                $result['token']=$token;
            }
            $result['review']=self::status($version);
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    // Always acquire locks in the same order as staff edits and deletion.
    private static function lock(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new \DomainException(self::UNAVAILABLE,410);
        $digest=hash('sha256',$token);
        $ref=db()->fetchOne('SELECT v.client_id,v.id FROM proposal_versions v JOIN proposal_reviews r ON r.version_id=v.id WHERE r.token_digest=?',[$digest]);
        if (!$ref) throw new \DomainException(self::UNAVAILABLE,410);
        $email=db()->fetchValue('SELECT email FROM crm_clients WHERE id=? FOR UPDATE',[$ref['client_id']]);
        $row=self::version((int)$ref['client_id'],(int)$ref['id']);
        $review=db()->fetchOne("SELECT * FROM proposal_reviews WHERE token_digest=? AND state='pending' FOR UPDATE",[$digest]);
        if (!$review || $review['expires']<=time() || $review['email']!==$email ||
            !hash_equals($review['snapshot_digest'],hash('sha256',$row['snapshot']))) {
            throw new \DomainException(self::UNAVAILABLE,410);
        }
        return [$review,$row];
    }

    /** A link only begins verification. No address or proposal is disclosed before email proof. */
    public static function respond(string $action,array $input,callable $deliver): array
    {
        $token=$input['token']??'';
        if (!is_string($token)) throw new \DomainException(self::UNAVAILABLE,410);
        db()->beginTransaction();
        try {
            [$r,$v]=self::lock($token);
            $now=time();
            $id=$r['id'];
            if ($action==='code') {
                if ($r['sent']>$now-60 || $r['sends']>=5) {
                    throw new \DomainException($r['sends']>=5?'Request a new link from the studio.':'Wait one minute before requesting another code.',429);
                }
                $code=(string)random_int(100000,999999);
                $hash=hash_hmac('sha256',$code,$token);
                db()->query('UPDATE proposal_reviews SET code_digest=?,sent=?,attempts=0,sends=sends+1 WHERE id=?',[$hash,$now,$id]);
                $out=['sent'=>true];
            } elseif ($action==='verify') {
                $code=$input['code']??'';
                if (!$r['code_digest'] || $r['attempts']>=5 || $r['sent']<=$now-600) {
                    throw new \DomainException('Request a fresh code to continue.',422);
                }
                if (!is_string($code) || !hash_equals($r['code_digest'],hash_hmac('sha256',$code,$token))) {
                    db()->query('UPDATE proposal_reviews SET attempts=attempts+1 WHERE id=?',[$id]);
                    $invalid=true;
                    $out=[];
                } else {
                    $proof=bin2hex(random_bytes(32));
                    db()->query('UPDATE proposal_reviews SET code_digest=NULL,verified=?,proof_digest=? WHERE id=?',[$now,hash('sha256',$proof),$id]);
                    $snapshot=json_decode($v['snapshot'],true,512,JSON_THROW_ON_ERROR);
                    unset($snapshot['template'],$snapshot['client']['email']);
                    foreach ($snapshot['lines'] as $i=>$line) unset($snapshot['lines'][$i]['catalogue']);
                    $out=['proof'=>$proof,'version'=>$v['id'],'revision'=>$v['revision'],'proposal'=>$snapshot,'expires'=>min($r['expires'],$now+1800)];
                }
            } elseif ($action==='decide') {
                $proof=$input['proof']??'';
                if (!is_string($proof) || !$r['proof_digest'] || $r['verified']<=$now-1800 ||
                    !hash_equals($r['proof_digest'],hash('sha256',$proof)) || ($input['version']??null)!==$v['id']) {
                    throw new \DomainException('Verify this version again before submitting.',403);
                }
                $state=$input['decision']??'';
                $name=is_string($input['name']??null)?trim($input['name']):'';
                $note=is_string($input['feedback']??null)?trim($input['feedback']):'';
                if (!in_array($state,['accepted','declined','changes'],true) || ($input['confirmed']??false)!==true ||
                    $name==='' || mb_strlen($name)>150 || mb_strlen($note)>2000 || ($state==='changes' && $note==='')) {
                    throw new \DomainException('Confirm your decision, enter your name and describe any requested changes.',422);
                }
                db()->query('UPDATE proposal_reviews SET state=?,signer=?,feedback=?,closed=?,code_digest=NULL,proof_digest=NULL WHERE id=?',[$state,$name,$note,$now,$id]);
                $out=['decision'=>$state,'version'=>$v['id']];
            } else throw new \DomainException('Unknown review action.',404);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
        if (isset($invalid)) throw new \DomainException('Incorrect verification code.',422);
        // Release record locks before talking to SMTP. Invalidate only this failed delivery.
        if ($action==='code') {
            try { $sent=$deliver($r['email'],$code); } catch (\Throwable) { $sent=false; }
            if (!$sent) {
                db()->query('UPDATE proposal_reviews SET code_digest=NULL WHERE id=? AND code_digest=?',[$id,$hash]);
                throw new \DomainException('Email delivery failed. Contact the studio or retry in one minute.',503);
            }
        }
        return $out;
    }
}
