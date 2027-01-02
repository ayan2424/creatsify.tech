<?php
declare(strict_types=1);
namespace App\Models;

/** Seller-only verification. Public reads never call Gumroad or return provider credentials. */
final class GumroadCheckout
{
    private static function key(array $row, string $seller): string
    {
        return hash('sha256', json_encode([$seller, $row['slug'], $row['gumroad_product_id'],
            $row['gumroad_url']], JSON_THROW_ON_ERROR));
    }

    public static function approved(array $row): bool
    {
        return trim((string)env('GUMROAD_ACCESS_TOKEN','')) !== ''
            && self::matchesSeller($row,trim((string)env('GUMROAD_SELLER_ID','')));
    }

    public static function matchesSeller(array $row, string $seller): bool
    {
        if (empty($row['gumroad_verified']) || empty($row['gumroad_product_id']) || empty($row['gumroad_url'])) return false;
        return $seller !== '' && hash_equals(self::key($row, $seller), $row['gumroad_verified']);
    }

    public static function problem(array $row): ?string
    {
        if (!isset(Project::EDITIONS[$row['slug'] ?? ''])) return 'This project is outside the public software catalogue.';
        if (empty($row['gumroad_product_id']) || !Project::checkoutUrl($row['gumroad_url'] ?? '')) {
            return 'Save the product ID and official Gumroad product link first.';
        }
        if (!trim((string)env('GUMROAD_SELLER_ID','')) || !trim((string)env('GUMROAD_ACCESS_TOKEN',''))) {
            return 'Set the seller ID and access token in the server environment.';
        }
        if (db()->fetchValue('SELECT id FROM projects WHERE id<>? AND BINARY gumroad_product_id=? LIMIT 1',
            [$row['id'], $row['gumroad_product_id']])) return 'Each edition needs a unique Gumroad product ID.';
        return null;
    }

    public static function verify(array $row): void
    {
        $problem = self::problem($row);
        if ($problem) throw new \InvalidArgumentException($problem);
        $token = trim((string)env('GUMROAD_ACCESS_TOKEN',''));
        if (preg_match('/[\r\n]/', $token)) throw new \InvalidArgumentException('Check the seller token.');
        $context = stream_context_create(['http'=>[
            'header'=>"Authorization: Bearer $token\r\nAccept: application/json",
            'timeout'=>5, 'follow_location'=>0,
        ]]);
        $read = static function (string $path, string $field) use ($context): array {
            $result = @file_get_contents('https://api.gumroad.com/v2/'.$path,false,$context,0,1000000);
            $data = json_decode($result ?: '',true);
            if (($data['success'] ?? false) !== true || !is_array($data[$field] ?? null)) {
                throw new \InvalidArgumentException('Unable to verify the Gumroad account or product. Check API access and try again.');
            }
            return $data[$field];
        };
        $seller = trim((string)env('GUMROAD_SELLER_ID',''));
        $user = $read('user','user');
        $product = $read('products/'.rawurlencode($row['gumroad_product_id']),'product');
        $key = self::matchProduct($row,$seller,$user,$product);
        Project::update((int)$row['id'],['gumroad_verified'=>$key]);
    }

    public static function matchProduct(array $row, string $seller, array $user, array $product): string
    {
        if ($seller === '' || ($user['id'] ?? null) !== $seller || ($product['id'] ?? null) !== $row['gumroad_product_id']
            || ($product['user_id'] ?? $seller) !== $seller || ($product['published'] ?? false) !== true) {
            throw new \InvalidArgumentException('The seller or published edition does not match.');
        }
        $url = rtrim((string)($product['short_url'] ?? ''), '/');
        if (!Project::checkoutUrl($url) || $url !== rtrim($row['gumroad_url'],'/')) {
            throw new \InvalidArgumentException('Use the exact public product URL from Gumroad.');
        }
        return self::key($row,$seller);
    }
}
