<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Creatsify Digital Agency - Client Reviews & Star Feedback Model
 * Publication requires staff evidence and consent.
 */
class ClientReview
{
    public static function ensureTableExists(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            db()->query("SELECT `id`, `outcome_metric`, `is_featured` FROM `client_reviews` LIMIT 1");
        } catch (\Throwable $e) {
            try {
                db()->query("CREATE TABLE IF NOT EXISTS `client_reviews` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `client_name` VARCHAR(120) NOT NULL,
                    `client_email` VARCHAR(150) NULL,
                    `client_role` VARCHAR(120) NULL,
                    `company_name` VARCHAR(150) NULL,
                    `service_category` VARCHAR(100) NOT NULL DEFAULT 'Web Development',
                    `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                    `review_title` VARCHAR(200) NOT NULL,
                    `review_text` TEXT NOT NULL,
                    `outcome_metric` VARCHAR(120) NULL,
                    `project_url` VARCHAR(255) NULL,
                    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                    `ip_address` VARCHAR(45) NULL,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_reviews_status` (`status`),
                    INDEX `idx_reviews_category` (`service_category`),
                    INDEX `idx_reviews_featured` (`is_featured`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } catch (\Throwable $e2) {
                return;
            }
        }

        foreach (['evidence_ref'=>180, 'case_slug'=>200, 'video_url'=>500, 'photo_path'=>255] as $field=>$size) {
            try {
                db()->query("SELECT `$field` FROM client_reviews LIMIT 0");
            } catch (\Throwable) {
                db()->query("ALTER TABLE client_reviews ADD COLUMN `$field` VARCHAR($size) NULL");
            }
        }
    }

    // Legacy and sample approvals remain privately available for re-review.
    private const PUBLISHED = "status='approved' AND is_verified=1 AND COALESCE(evidence_ref,'') <> ''";
    private const PUBLIC_FIELDS = 'id,client_name,client_role,company_name,service_category,rating,review_title,
        review_text,outcome_metric,is_verified,is_featured,created_at,case_slug,video_url,photo_path';

    public static function allApproved(?string $category = null): array
    {
        self::ensureTableExists();
        $filter = $category && $category !== 'all';
        return db()->fetchAll('SELECT '.self::PUBLIC_FIELDS.' FROM client_reviews WHERE '.self::PUBLISHED
            .($filter ? ' AND service_category=?' : '').' ORDER BY is_featured DESC,id DESC', $filter ? [$category] : []);
    }

    public static function forProject(string $slug, string $category = ''): ?array
    {
        self::ensureTableExists();
        return db()->fetchOne('SELECT '.self::PUBLIC_FIELDS.' FROM client_reviews WHERE '.self::PUBLISHED
            .' AND case_slug=? ORDER BY is_featured DESC,id DESC LIMIT 1',[$slug]);
    }

    public static function featured(int $limit = 6): array
    {
        return array_slice(self::allApproved(), 0, max(0,$limit));
    }

    public static function allAdmin(): array
    {
        self::ensureTableExists();
        return db()->fetchAll("SELECT * FROM `client_reviews` ORDER BY `id` DESC");
    }

    public static function findById(int $id): ?array
    {
        self::ensureTableExists();
        return db()->fetchOne("SELECT * FROM `client_reviews` WHERE `id` = :id LIMIT 1", ['id' => $id]);
    }

    public static function stats(): array
    {
        self::ensureTableExists();
        $rows = db()->fetchAll('SELECT rating, COUNT(*) AS cnt FROM client_reviews WHERE '.self::PUBLISHED.' GROUP BY rating');
        $total = 0;
        $sum = 0;
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($rows as $r) {
            $star = max(1, min(5, (int)$r['rating']));
            $c = (int)$r['cnt'];
            $counts[$star] += $c;
            $total += $c;
            $sum += ($star * $c);
        }

        $avg = $total > 0 ? round($sum / $total, 1) : 0.0;
        $distribution = [];
        for ($s = 5; $s >= 1; $s--) {
            $pct = $total > 0 ? (int)round(($counts[$s] / $total) * 100) : 0;
            $distribution[$s] = [
                'count'   => $counts[$s],
                'percent' => $pct,
            ];
        }

        return [
            'average'      => number_format((float)$avg, 1),
            'avg_rating'   => number_format((float)$avg, 1),
            'total'        => $total,
            'five_star'    => $counts[5],
            'four_star'    => $counts[4],
            'three_star'   => $counts[3],
            'two_star'     => $counts[2],
            'one_star'     => $counts[1],
            'distribution' => $distribution,
        ];
    }

    public static function create(array $data): int
    {
        self::ensureTableExists();
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        return (int)db()->insert('client_reviews', $data);
    }

    public static function updateStatus(int $id, string $status, array $fields = []): bool
    {
        self::ensureTableExists();
        if (!in_array($status, ['approved','pending','rejected'], true)) return false;
        $data = ['status'=>$status,'is_verified'=>(int)($status === 'approved')];
        if ($status === 'approved') {
            $ref = trim((string)($fields['evidence_ref'] ?? ''));
            $slug = trim((string)($fields['case_slug'] ?? ''));
            $video = trim((string)($fields['video_url'] ?? ''));
            $photo = trim((string)($fields['photo_path'] ?? ''));
            if (mb_strlen($ref)<3 || mb_strlen($ref)>180 || ($fields['consent'] ?? 0)!==1) {
                throw new \InvalidArgumentException('Record evidence and confirm permission to publish the review and media.');
            }
            if ($slug !== '' && !db()->fetchValue('SELECT id FROM projects WHERE slug=?',[$slug])) {
                throw new \InvalidArgumentException('Select an existing project slug.');
            }
            if ($video !== '' && (!filter_var($video,FILTER_VALIDATE_URL) || !str_starts_with($video,'https://') || strlen($video)>500)) {
                throw new \InvalidArgumentException('Enter an HTTPS video link.');
            }
            if ($photo !== '' && (strlen($photo)>255 || !preg_match('~^/(?:assets/)?uploads/[a-zA-Z0-9/_-]+\.(?:webp|png|jpe?g)$~D',$photo))) {
                throw new \InvalidArgumentException('Enter an uploaded image path.');
            }
            $data += ['evidence_ref'=>$ref,'case_slug'=>$slug,'video_url'=>$video,'photo_path'=>$photo];
        } else {
            $data += ['is_featured'=>0,'photo_path'=>null,'video_url'=>null];
        }
        return db()->update('client_reviews',$data,'id=:id',['id'=>$id]) >= 0;
    }

    public static function toggleFeatured(int $id): bool
    {
        self::ensureTableExists();
        $rev = self::findById($id);
        if (!$rev) {
            return false;
        }
        $new = ((int)$rev['is_featured'] === 1) ? 0 : 1;
        db()->update('client_reviews', ['is_featured' => $new], '`id` = :id', ['id' => $id]);
        return (bool)$new;
    }

    public static function delete(int $id): int
    {
        self::ensureTableExists();
        return db()->delete('client_reviews', '`id` = :id', ['id' => $id]);
    }
}
