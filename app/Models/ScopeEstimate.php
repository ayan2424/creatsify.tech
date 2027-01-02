<?php
declare(strict_types=1);
namespace App\Models;

use DomainException;

/** Public planning estimates only. No quote, order or payment is created here. */
final class ScopeEstimate
{
    // Existing bundle builder rates, in whole USD. Package prices come from the CMS.
    public const EXTRAS = [
        'web' => ['label'=>'Website build or redesign', 'price'=>350, 'days'=>7],
        'mobile' => ['label'=>'Mobile app (Flutter)', 'price'=>750, 'days'=>14],
        'brand' => ['label'=>'Logo & brand identity', 'price'=>150, 'days'=>3],
        'seo' => ['label'=>'SEO setup', 'price'=>220, 'days'=>5],
        'ads' => ['label'=>'Social & paid ads', 'price'=>250, 'days'=>4],
    ];

    public static function selection(mixed $input): array
    {
        $id = $input['package'] ?? 0;
        $extras = $input['extras'] ?? [];
        if (!is_array($input) || !is_int($id) || $id < 0 || !is_array($extras)
            || !array_is_list($extras) || count($extras) > count(self::EXTRAS)) {
            throw new DomainException('Check your package and add-ons.', 422);
        }
        $chosen = [];
        foreach ($extras as $key) {
            if (!is_string($key) || !isset(self::EXTRAS[$key]) || isset($chosen[$key])) {
                throw new DomainException('Choose each available service only once.', 422);
            }
            $chosen[$key] = true;
        }
        if (!$id && !$chosen) throw new DomainException('Select a package or service.', 422);
        return ['package'=>$id, 'extras'=>array_keys(array_intersect_key(self::EXTRAS, $chosen))];
    }

    public static function calculate(array $selection, ?string $issued = null): array
    {
        $today = gmdate('Y-m-d');
        $issued ??= $today;
        if ($issued > $today || $issued <= gmdate('Y-m-d', time() - 14*86400)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $issued) || gmdate('Y-m-d', (int)strtotime($issued.' UTC')) !== $issued) {
            throw new DomainException('Estimate expired. Refresh to review current rates.', 409);
        }
        $expires = gmdate('Y-m-d', strtotime($issued.' UTC') + 14*86400);
        $lines = [];
        $base = 0;
        $minimum = false;
        $window = [];
        $features = [];
        if ($id = $selection['package']) {
            // While accepting an inquiry keep the rate stable until its receipt is committed.
            $row = db()->fetchOne('SELECT * FROM service_packages WHERE id=? AND is_active=1'
                .(db()->inTransaction() ? ' LOCK IN SHARE MODE' : ''), [$id]);
            if (!$row) throw new DomainException('This package is unavailable. Choose another package.', 409);
            $package = ServicePackage::normalizeRow($row);
            $label = trim($package['price']);
            $minimum = str_ends_with($label, '+');
            $price = ProposalCatalogue::parse($minimum ? substr($label, 0, -1) : $label);
            if (($price['currency'] ?? '') !== 'USD') {
                throw new DomainException('Ask the team for a custom quote for this package.', 422);
            }
            $base = $price['price'];
            $lines[] = ['label'=>$package['title'].' / '.$package['billing_cycle'], 'amount'=>$label];
            $features = ServicePackage::parseFeatures((string)$package['features']);
            $window[] = 'Package · '.$package['delivery_time'];
        }

        $extras = array_intersect_key(self::EXTRAS, array_flip($selection['extras']));
        $subtotal = 0;
        foreach ($extras as $extra) {
            $lines[] = ['label'=>$extra['label'], 'amount'=>'$'.$extra['price']];
            $subtotal += $extra['price'];
        }
        $bundle = count($extras) > 1;
        // Preserve the existing whole-dollar bundle rounding and minimum five-day estimate.
        $net = $bundle ? intdiv($subtotal*85 + 50, 100) : $subtotal;
        if ($bundle) $lines[] = ['label'=>'Bundle saving (15%)', 'amount'=>'−$'.($subtotal-$net)];
        if ($extras) {
            $days = max(5, ...array_column($extras, 'days')) + ($bundle ? 3 : 0);
            $window[] = ($base ? 'Add-ons' : 'Services').' · about '.$days.' days';
        }
        $totalCents = $base + $net*100;
        $total = ($minimum ? 'From ' : '').'$'.number_format($totalCents/100, $totalCents%100 ? 2 : 0);
        $delivery = implode('  /  ', $window);
        $exclusions = 'Excludes ad spend, third-party fees and work outside the listed scope. Recurring plans cover one billing period.';
        $result = $selection + compact('issued','expires','lines','features','totalCents','total','delivery','exclusions');
        $result['revision'] = hash_hmac('sha256', serialize($result), session_id());
        return $result;
    }

    public static function confirmed(mixed $input, mixed $scope, mixed $timing): array
    {
        $selection = self::selection($input);
        if (!is_string($scope) || mb_strlen($scope)>1200 || !is_string($timing) || mb_strlen($timing)>80) {
            throw new DomainException('Check your project scope and preferred timing.', 422);
        }
        $result = self::calculate($selection, is_string($input['issued'] ?? null) ? $input['issued'] : '');
        if (!is_string($input['revision'] ?? null) || !hash_equals($result['revision'], $input['revision'])) {
            throw new DomainException('The estimate changed. Review current rates and try again.', 409);
        }
        unset($result['revision']);
        return $result + ['scope'=>trim($scope), 'timing'=>trim($timing)];
    }
}
