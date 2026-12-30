<?php
declare(strict_types=1);

// No gateway is active until explicitly configured in Studio.
return [
    'stripe'=>\App\Payments\Stripe::class,
    'jazzcash'=>\App\Payments\JazzCash::class,
    'easypaisa'=>\App\Payments\Easypaisa::class,
];
