<?php
declare(strict_types=1);
use App\Models\DeliveryQueue;
use App\Helpers\StaffAlerts;

if (PHP_SAPI!=='cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
require $root.'/core/App.php';
new Core\App($root);
if (!DeliveryQueue::enabled()) {
    echo "Staff alerts use inline dispatch. Worker disabled.\n";
    exit;
}
try {
    $count = DeliveryQueue::tick([StaffAlerts::class,'send']);
    echo "Processed $count internal alerts.\n";
} catch (Throwable) {
    fwrite(STDERR,"Staff worker failed. Check database permissions and availability.\n");
    exit(1);
}
