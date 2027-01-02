<?php

namespace App\Models;

/**
 * Creatsify Studio - Portfolio Projects & Ready-Made Software Model
 *
 * Core Work Categories (7 Official Disciplines):
 * - web-dev           => Web Design & Development
 * - mobile-app        => Mobile App Development
 * - saas-crm          => SaaS & CRM
 * - software-eng      => Software & Product Engineering
 * - seo-geo           => SEO & GEO
 * - digital-marketing => Digital Marketing
 * - ui-ux-branding    => UI/UX Design & Branding
 *
 * Ready-Made Software is maintained strictly as an attribute tag (`is_software = 1`),
 * enabling dual-surface showcase on both /software (#products) and /portfolio (#work).
 */
class Project
{
    public const CATEGORIES = [
        'web-dev'           => 'Web Design & Development',
        'mobile-app'        => 'Mobile App Development',
        'saas-crm'          => 'SaaS & CRM',
        'software-eng'      => 'Software & Product Engineering',
        'seo-geo'           => 'SEO & GEO',
        'digital-marketing' => 'Digital Marketing',
        'ui-ux-branding'    => 'UI/UX Design & Branding',
    ];

    private static bool $checked = false;

    public static function categories(): array
    {
        return self::CATEGORIES;
    }

    public static function categoryLabel(string $key): string
    {
        $normalized = self::normalizeCategory($key);
        return self::CATEGORIES[$normalized] ?? ucfirst(str_replace('-', ' ', $key));
    }

    public static function normalizeCategory(?string $cat): string
    {
        if (empty($cat)) {
            return 'all';
        }
        $cat = strtolower(trim($cat));
        if (isset(self::CATEGORIES[$cat])) {
            return $cat;
        }

        return match ($cat) {
            'saas', 'crm'                               => 'saas-crm',
            'apps', 'mobile', 'flutter'                 => 'mobile-app',
            'stores', 'redesign', 'web', 'web-saas'     => 'web-dev',
            'software', 'engineering', 'eng', 'courier' => 'software-eng',
            'seo', 'geo'                                => 'seo-geo',
            'growth', 'marketing', 'ads'                => 'digital-marketing',
            'branding', 'design', 'ui-ux', 'ui/ux'      => 'ui-ux-branding',
            default                                     => $cat,
        };
    }

    // Public merchandising only. Historical orders and staff lookups still use the original IDs.
    public const EDITIONS = ['cheetah-enterprise' => 'Cheetah', 'cheetah-lite' => 'Cheetah Lite'];
    public const SOFTWARE = "(COALESCE(is_software,0) = 1 OR COALESCE(status,'') = 'For sale')";

    public static function visible(): string
    {
        // Only fixed application constants enter the query, never CMS or request input.
        $editions = implode("','", array_keys(self::EDITIONS));
        return "slug <> 'sawi-store' AND (NOT " . self::SOFTWARE . " OR slug IN ('$editions')) AND " .
            "COALESCE(sale_mode,'') <> 'hidden' AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('draft','hidden','archived','discontinued')";
    }

    public static function ensureColumnsExist(): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        try {
            db()->query("SELECT `gumroad_url`, `price` FROM `projects` LIMIT 1");
        } catch (\Throwable $e) {
            try {
                db()->query("ALTER TABLE `projects` 
                    ADD COLUMN `gumroad_url` VARCHAR(255) NULL, 
                    ADD COLUMN `price` VARCHAR(50) NULL DEFAULT NULL");
            } catch (\Throwable $e2) {}
        }

        // Ensure is_software & subcategory columns exist for unified Work & Software architecture
        try {
            db()->query("SELECT `is_software`, `subcategory` FROM `projects` LIMIT 1");
        } catch (\Throwable $e) {
            try {
                db()->query("ALTER TABLE `projects` 
                    ADD COLUMN `is_software` TINYINT(1) NOT NULL DEFAULT 0, 
                    ADD COLUMN `subcategory` VARCHAR(100) NULL");
            } catch (\Throwable $e2) {}
        }

        // Catalogue reads must never reseed deleted products or overwrite CMS changes.
        foreach (['promo_price'=>50, 'promo_until_utc'=>16, 'gumroad_product_id'=>128, 'gumroad_verified'=>64,
            'image_alt'=>255, 'license_options'=>255, 'license_terms'=>2000, 'sale_mode'=>16] as $column=>$length) {
            try {
                db()->query("SELECT `$column` FROM projects LIMIT 0");
            } catch (\Throwable) {
                db()->query("ALTER TABLE projects ADD COLUMN `$column` VARCHAR($length) NULL");
            }
        }
    }

    public static function checkoutUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) &&
            preg_match('~^https://(?:[a-z0-9-]+\\.)?gumroad\\.com/l/[a-z0-9_-]+/?(?:\\?[^#\\s]*)?$~iD', $url) === 1;
    }

    /** Resolve a public offer without mutating the CMS row or historical agreements. */
    public static function offer(array $row, ?int $now = null): array
    {
        $row['is_software'] = !empty($row['is_software']) || ($row['status'] ?? '') === 'For sale';
        $edition = self::EDITIONS[$row['slug'] ?? ''] ?? null;
        if ($edition && $row['is_software']) $row['title'] = $edition;
        $mode = $row['sale_mode'] ?? 'direct';
        $available = $edition !== null && !in_array($mode,['hidden','unavailable'],true) && $row['is_software'] && !in_array(strtolower(trim($row['status'] ?? '')),
            ['unavailable','archived','discontinued','draft','hidden','sold out'], true);
        $promo = trim($row['promo_price'] ?? '');
        $end = strtotime(($row['promo_until_utc'] ?? '1970-01-01') . ' UTC');
        $price = $promo !== '' && $end > ($now ?? time()) ? $promo : trim($row['price'] ?? '');
        unset($row['promo_price'], $row['promo_until_utc']);
        $row['price'] = $available && $price !== '' ? $price : null;
        $row['available'] = $available;
        $direct = $mode === 'direct' && $available && !empty($row['gumroad_product_id'])
            && self::checkoutUrl($row['gumroad_url'] ?? '') && GumroadCheckout::approved($row);
        $row['gumroad_url'] = $direct ? $row['gumroad_url'] : null;
        unset($row['gumroad_product_id'], $row['gumroad_verified']);
        $row['checkout_mode'] = !$available ? 'unavailable' : ($row['gumroad_url'] ? 'direct' : 'inquiry');
        return $row;
    }

    public static function all(): array
    {
        self::ensureColumnsExist();
        return db()->fetchAll("SELECT * FROM `projects` WHERE " . self::visible() . " ORDER BY `sort_order` ASC, `id` DESC");
    }

    public static function readyMadeProducts(): array
    {
        self::ensureColumnsExist();
        return db()->fetchAll("SELECT * FROM `projects` 
            WHERE " . self::SOFTWARE . "
            AND " . self::visible() . "
            ORDER BY `sort_order` ASC, `id` DESC");
    }

    public static function portfolioWorks(?string $category = null): array
    {
        self::ensureColumnsExist();
        $sql = "SELECT * FROM `projects` WHERE " . self::visible();
        $params = [];

        if ($category && $category !== 'all') {
            $norm = self::normalizeCategory($category);
            if (isset(self::CATEGORIES[$norm])) {
                $sql .= " AND (`category` = :cat";
                $params['cat'] = $norm;

                // Also support legacy aliases in case any rows haven't updated
                if ($norm === 'web-dev') {
                    $sql .= " OR `category` IN ('stores', 'redesign', 'web')";
                } elseif ($norm === 'mobile-app') {
                    $sql .= " OR `category` IN ('apps', 'mobile')";
                } elseif ($norm === 'saas-crm') {
                    $sql .= " OR `category` = 'saas'";
                } elseif ($norm === 'digital-marketing') {
                    $sql .= " OR `category` IN ('growth', 'ads')";
                } elseif ($norm === 'ui-ux-branding') {
                    $sql .= " OR `category` = 'branding'";
                }
                $sql .= ")";
            }
        }
        $sql .= " ORDER BY `sort_order` ASC, `id` DESC";
        return db()->fetchAll($sql, $params);
    }

    public static function allByCategory(?string $category = null): array
    {
        self::ensureColumnsExist();
        if ($category === 'software') {
            return self::readyMadeProducts();
        }
        if ($category === 'client-work') {
            return db()->fetchAll("SELECT * FROM `projects` WHERE (`is_software` = 0 OR `is_software` IS NULL) AND `status` != 'For sale' AND " . self::visible() . " ORDER BY `sort_order` ASC, `id` DESC");
        }
        return self::portfolioWorks($category);
    }

    public static function categoryCounts(): array
    {
        self::ensureColumnsExist();
        $all = (int)(db()->fetchOne("SELECT COUNT(*) as cnt FROM `projects` WHERE " . self::visible())['cnt'] ?? 0);
        $software = (int)(db()->fetchOne("SELECT COUNT(*) as cnt FROM `projects` WHERE " . self::SOFTWARE . " AND " . self::visible())['cnt'] ?? 0);
        $clientWork = (int)(db()->fetchOne("SELECT COUNT(*) as cnt FROM `projects` WHERE (`is_software` = 0 OR `is_software` IS NULL) AND `status` != 'For sale' AND " . self::visible())['cnt'] ?? 0);

        $counts = [
            'all'         => $all,
            'software'    => $software,
            'client_work' => $clientWork,
        ];

        foreach (self::CATEGORIES as $key => $name) {
            $cnt = (int)(db()->fetchOne("SELECT COUNT(*) as cnt FROM `projects` WHERE " . self::visible() . " AND `category` = :cat", ['cat' => $key])['cnt'] ?? 0);
            $counts[$key] = $cnt;
        }

        return $counts;
    }

    public static function toggleFeatured(int $id): bool
    {
        self::ensureColumnsExist();
        $project = self::findById($id);
        if (!$project) return false;
        $newStatus = $project['featured'] ? 0 : 1;
        self::update($id, ['featured' => $newStatus]);
        return (bool)$newStatus;
    }

    public static function findBySlug(string $slug): ?array
    {
        self::ensureColumnsExist();
        return db()->fetchOne("SELECT * FROM `projects` WHERE `slug` = :slug AND " . self::visible() . " LIMIT 1", ['slug' => $slug]);
    }

    public static function findById(int $id): ?array
    {
        self::ensureColumnsExist();
        return db()->fetchOne("SELECT * FROM `projects` WHERE `id` = :id LIMIT 1", ['id' => $id]);
    }

    public static function getFeatured(): array
    {
        self::ensureColumnsExist();
        return db()->fetchAll("SELECT * FROM `projects` WHERE `featured` = 1 AND " . self::visible() . " ORDER BY `sort_order` ASC");
    }

    public static function create(array $data): int
    {
        self::ensureColumnsExist();
        $data['created_at'] = date('Y-m-d H:i:s');
        return (int)db()->insert('projects', $data);
    }

    public static function update(int $id, array $data): int
    {
        self::ensureColumnsExist();
        $data['updated_at'] = date('Y-m-d H:i:s');
        return db()->update('projects', $data, '`id` = :id', ['id' => $id]);
    }

    public static function delete(int $id): int
    {
        self::ensureColumnsExist();
        return db()->delete('projects', '`id` = :id', ['id' => $id]);
    }
}
