<?php
declare(strict_types=1);
namespace App\Payments;

/**
 * Only registered server classes are callable. Each defines LABEL, CURRENCIES
 * and KEYS (the suffixes of PAY_{PROVIDER}_{SANDBOX|LIVE}_* variables).
 */
interface Gateway
{
    /** Return a hosted HTTPS url and, only for hosted form posts, public fields. */
    public static function checkout(array $order,array $keys): array;

    /**
     * Authenticate the raw body before extracting a normalized event.
     * Return [] for unrelated authenticated events. Successful events have
     * id, reference, kind, amount (positive minor units), currency and optionally
     * payment (the original transaction id for matching refunds).
     */
    public static function verify(string $raw,array $headers,array $keys,bool $sandbox): array;
}
