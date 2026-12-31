<?php
declare(strict_types=1);
namespace App\Models;

/** Optional AWS CLI v2 transfer. Credentials belong to the worker identity. */
final class OffsiteBackup
{
    public static function destination(string $prefix, string $name): string
    {
        $prefix=rtrim($prefix,'/');
        if (!preg_match('~^s3://[a-z0-9][a-z0-9.-]{1,61}[a-z0-9](?:/[A-Za-z0-9_-][A-Za-z0-9._-]*)*$~D',$prefix)
            || !preg_match('/^studio-\d{8}-\d{6}-[a-f0-9]{8}\.vault$/D',$name)) {
            throw new \RuntimeException('Invalid backup target.');
        }
        return $prefix.'/'.$name;
    }

    public static function copy(string $path): void
    {
        $prefix=trim((string)env('BACKUP_S3_URI',''));
        if ($prefix==='') return;
        if (PHP_SAPI!=='cli' || !function_exists('proc_open')) throw new \RuntimeException('Worker required.');
        $target=self::destination($prefix,basename($path));
        $cmd=['aws','s3','cp',$path,$target,'--no-progress','--only-show-errors','--checksum-algorithm','SHA256',
            '--sse','AES256','--cli-connect-timeout','10','--cli-read-timeout','60'];
        $null=['file','/dev/null','a'];
        $proc=proc_open($cmd,[['file','/dev/null','r'],$null,$null],$pipes,null,null,['bypass_shell'=>true]);
        if (!is_resource($proc) || proc_close($proc)!==0) {
            throw new \RuntimeException('Off-site transfer failed. Local snapshot retained.');
        }
    }
}
