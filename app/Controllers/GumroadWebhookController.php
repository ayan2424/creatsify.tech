<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\Project;
use Core\Request;
use Core\Response;

/** Webhook data is only a lookup hint. Never issue credentials from a ping. */
final class GumroadWebhookController
{
    public function handle(Request $request): Response
    {
        $token = trim((string)env('GUMROAD_ACCESS_TOKEN', ''));
        $seller = trim((string)env('GUMROAD_SELLER_ID', ''));
        if ($token === '' || $seller === '') return Response::json(['success'=>false], 503);
        $id = $request->post('sale_id', $request->post('id'));
        if (!is_string($id) || !preg_match('~^[a-zA-Z0-9_=+-]{1,128}$~D', $id)
            || $request->post('seller_id') !== $seller) {
            return Response::json(['success'=>false], 400);
        }
        try {
            self::confirmedSale($id);
            return Response::json(['success'=>true]);
        } catch (\DomainException $e) {
            return Response::json(['success'=>false],$e->getCode());
        }
    }

    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM gumroad_sales LIMIT 0');
            return;
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
        }
        db()->query("CREATE TABLE IF NOT EXISTS gumroad_sales (
            sale_id VARBINARY(128) PRIMARY KEY, product_id VARBINARY(128) NOT NULL,
            project_id BIGINT UNSIGNED NOT NULL, amount_minor BIGINT UNSIGNED NOT NULL,
            currency CHAR(3) NOT NULL, revoked TINYINT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
    }

    /** Called only after staff scope checks or an authenticated seller lookup hint. */
    public static function confirmedSale(string $id): array
    {
        $token=trim((string)env('GUMROAD_ACCESS_TOKEN',''));
        $seller=trim((string)env('GUMROAD_SELLER_ID',''));
        if ($token==='' || $seller==='') throw new \DomainException('Configure Gumroad seller verification first.',503);
        $context = stream_context_create(['http'=>[
            'header'=>"Authorization: Bearer $token\r\nAccept: application/json",
            'timeout'=>6, 'follow_location'=>0,
        ]]);
        $result = @file_get_contents('https://api.gumroad.com/v2/sales/'.rawurlencode($id), false, $context, 0, 1000000);
        $data=json_decode($result?:'',true);
        if (empty($data['success']) || !is_array($data['sale']??null)) {
            throw new \DomainException('Seller verification unavailable.',503);
        }
        if (!self::record($data['sale'],$id,$seller)) throw new \DomainException('Sale not verified against this catalogue.',409);
        return $data['sale'];
    }

    public static function record(array $sale, string $id, string $seller): bool
    {
        $product = $sale['product_id'] ?? '';
        if (($sale['id'] ?? null) !== $id || ($sale['seller_id'] ?? null) !== $seller
            || !is_string($product) || $product === '' || !empty($sale['test'])
            || !is_int($sale['price'] ?? null) || $sale['price'] < 0
            || !preg_match('/^[a-z]{3}$/iD', $sale['currency'] ?? '')) return false;

        Project::ensureColumnsExist();
        self::ensure();
        $revoked = !empty($sale['refunded']) || !empty($sale['chargebacked'])
            || (!empty($sale['disputed']) && empty($sale['dispute_won']));
        // Refunds must continue working even if the catalogue entry was retired.
        $existing = db()->fetchOne('SELECT product_id FROM gumroad_sales WHERE sale_id = ?', [$id]);
        if ($existing) {
            if ($existing['product_id'] !== $product) return false;
            if ($revoked) db()->query('UPDATE gumroad_sales SET revoked=1 WHERE sale_id=?', [$id]);
            return true;
        }
        $matches = db()->fetchAll('SELECT id FROM projects WHERE BINARY gumroad_product_id = ? LIMIT 2', [$product]);
        if (count($matches) !== 1) return false;
        db()->query('INSERT INTO gumroad_sales (sale_id,product_id,project_id,amount_minor,currency,revoked)
            VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE revoked=GREATEST(revoked,VALUES(revoked))',
            [$id,$product,$matches[0]['id'],$sale['price'],strtoupper($sale['currency']),(int)$revoked]);
        return true;
    }
}
