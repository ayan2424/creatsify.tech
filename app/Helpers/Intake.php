<?php
declare(strict_types=1);
namespace App\Helpers;

use Core\Request;

/** One durable receipt and one write in the same transaction. No personal data in the receipt. */
final class Intake
{
    public static function verify(Request $request): bool
    {
        $secret = trim((string)env('TURNSTILE_SECRET', ''));
        if ($secret === '') return true;
        $token = $request->input('turnstile_token');
        if (!is_string($token) || $token === '' || strlen($token)>2048) return false;
        $context = stream_context_create(['http'=>[
            'method'=>'POST','timeout'=>5,'follow_location'=>0,
            'header'=>'Content-Type: application/x-www-form-urlencoded',
            'content'=>http_build_query(['secret'=>$secret,'response'=>$token]),
        ]]);
        $result = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify',false,$context);
        return (json_decode($result ?: '',true)['success'] ?? false) === true;
    }

    public static function key(string $scope, mixed $nonce, array $fields): string
    {
        // Compatibility with older clients without a nonce. Deduplicate within this session.
        if (!is_string($nonce) || !preg_match('/^[a-zA-Z0-9-]{16,80}$/D',$nonce)) {
            $nonce = session_id().':'.intdiv(time(),600);
        }
        return hash('sha256',serialize([$scope,$nonce,$fields]));
    }

    /** Start a transaction or return an already committed receipt. */
    public static function begin(string $key): ?string
    {
        db()->query("CREATE TABLE IF NOT EXISTS intake_receipts (
            request_key CHAR(64) PRIMARY KEY, reference VARCHAR(80) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(created_at)
        ) ENGINE=InnoDB");
        db()->beginTransaction();
        try {
            db()->query('INSERT INTO intake_receipts (request_key) VALUES (?)
                ON DUPLICATE KEY UPDATE request_key=request_key',[$key]);
            $saved = db()->fetchValue('SELECT reference FROM intake_receipts WHERE request_key=? FOR UPDATE',[$key]);
            if ($saved !== null) {
                db()->rollback();
                return (string)$saved;
            }
            return null;
        } catch (\Throwable $error) {
            db()->rollback();
            throw $error;
        }
    }

    public static function finish(string $key, string $reference): void
    {
        if (!db()->inTransaction() || $reference === '') throw new \LogicException('Incomplete intake transaction');
        db()->query('UPDATE intake_receipts SET reference=? WHERE request_key=?',[$reference,$key]);
        db()->commit();
    }
}
