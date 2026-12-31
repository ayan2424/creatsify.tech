<?php
declare(strict_types=1);
use App\Models\StudioJobs;
use App\Models\BackupVault;
if (PHP_SAPI!=='cli') exit(1);
$root = dirname(__DIR__);
require $root.'/core/App.php';
new Core\App($root);
if (env('DEMO_MODE',false)) exit(1);
umask(0077);
try {
    StudioJobs::ensure();
    $lock = fopen($root.'/storage/studio.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) exit(1);
    if (count($argv)===1) {
        try { \App\Models\PolicyReports::prune(); }
        catch (Throwable) { error_log('Policy retention failed.'); }
        try { \App\Models\WebVitals::prune(); }
        catch (Throwable) { error_log("Web vitals retention failed."); }
        if (filter_var(env('TRAFFIC_PRUNE_ENABLED',false),FILTER_VALIDATE_BOOL)) {
            try {
                \App\Models\Traffic::ensure();
                \App\Models\TrafficContext::prune();
            } catch (Throwable $e) {
                error_log('Traffic retention failed. Check database permissions.');
            }
        }
        try {
            if (\App\Models\HomeLayout::publishDue(time())) echo "Published scheduled homepage.\n";
        } catch (Throwable $error) {
            error_log('Homepage publication deferred. Check revisions and database access.');
        }
        echo 'Processed '.StudioJobs::tick()." jobs.\n";
    } elseif (($argv[1]??'')==='--restore-to-staging' && ($argv[3]??'')==='--confirm') {
        $dir = BackupVault::restoreToStaging($argv[2]);
        audit_log('backup_staged','backups',null,$argv[2]);
        echo "Verified recovery directory: $dir\n";
    } else {
        fwrite(STDERR,"Use no arguments to run jobs or --restore-to-staging <archive-name> --confirm for recovery.\n");
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR,"Studio worker stopped. Check database, storage, encryption and file permissions.\n");
    exit(1);
}
