<?php
declare(strict_types=1);
namespace App\Helpers;

final class DeskMfa
{
    private static function key(): ?string
    {
        $key = (string)env('DESK_MFA_KEY','');
        return function_exists('sodium_crypto_secretbox') && preg_match('/^[a-f0-9]{64}$/iD',$key)
            ? hex2bin($key) : null;
    }

    public static function available(): bool
    {
        return self::key()!==null;
    }

    /** Manual setup key for an offline authenticator. A secret is always 160 bits. */
    public static function base32(string $secret): string
    {
        $bits = '';
        foreach (unpack('C*',$secret) as $byte) $bits .= sprintf('%08b',$byte);
        $out = '';
        foreach (str_split($bits,5) as $group) $out .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec($group)];
        return $out;
    }

    /** RFC 6238, six digits, SHA-1 and a 30-second step. */
    public static function step(string $secret,string $code,int $now): ?int
    {
        if (!preg_match('/^\d{6}$/D',$code)) return null;
        $current = intdiv($now,30);
        foreach ([$current,$current-1,$current+1] as $counter) {
            $mac = hash_hmac('sha1',pack('J',$counter),$secret,true);
            $offset = ord($mac[19]) & 15;
            $number = unpack('N',substr($mac,$offset,4))[1] & 0x7fffffff;
            if (hash_equals(sprintf('%06d',$number % 1000000),$code)) return $counter;
        }
        return null;
    }

    public static function enroll(int $id,string $secret,int $step,bool $portal=false): array
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox(pack('N',$id).$secret,$nonce,self::key());
        $codes = array_map(fn()=>bin2hex(random_bytes(10)),range(1,8));
        db()->insert($portal?'portal_mfa':'desk_mfa',[
            'user_id'=>$id,'secret'=>$nonce.$cipher,'used_step'=>$step,
            'recovery'=>json_encode(array_map(fn($code)=>hash('sha256',$code),$codes)),
        ]);
        return $codes;
    }

    /** Caller holds the user's MFA row lock until the authentication transaction completes. */
    public static function consume(array $row,string $code,bool $portal=false): bool
    {
        $id = (int)$row['user_id'];
        if (preg_match('/^[a-f0-9]{20}$/iD',$code)) {
            $codes = json_decode($row['recovery'],true);
            $index = array_search(hash('sha256',strtolower($code)),$codes,true);
            if ($index===false) return false;
            unset($codes[$index]);
            db()->query('UPDATE '.($portal?'portal_mfa':'desk_mfa').' SET recovery=? WHERE user_id=?',[json_encode(array_values($codes)),$id]);
            return true;
        }
        if (!self::available()) return false;
        $size = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $plain = sodium_crypto_secretbox_open(substr($row['secret'],$size),substr($row['secret'],0,$size),self::key());
        if (!$plain || substr($plain,0,4)!==pack('N',$id)) return false;
        $step = self::step(substr($plain,4),$code,time());
        if ($step===null || $step<=(int)$row['used_step']) return false;
        db()->query('UPDATE '.($portal?'portal_mfa':'desk_mfa').' SET used_step=? WHERE user_id=?',[$step,$id]);
        return true;
    }
}
