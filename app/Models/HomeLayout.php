<?php
declare(strict_types=1);

namespace App\Models;

final class HomeLayout
{
    public const BLOCKS = [
        'hero'=>'Hero', 'marquee_tech'=>'Technology strip', 'services'=>'Services', 'work'=>'Selected work',
        'products'=>'Software', 'workflow'=>'Process', 'packages'=>'Pricing', 'reviews'=>'Client reviews',
        'plan'=>'Project guide', 'contact'=>'Contact form',
    ];

    public static function current(): array
    {
        $saved = array_column(Section::all(), null, 'section_key');
        $rows = [];
        foreach (self::BLOCKS as $key => $label) {
            $row = $saved[$key] ?? [];
            $meta = json_decode($row['metadata'] ?? '{}', true);
            // Legacy order belongs to the retired PHP homepage. Keep the Next.js defaults
            // until an editor publishes the full layout for the first time.
            $managed = !empty($meta['next_layout']);
            $rows[] = [
                'key'=>$key, 'active'=>(bool)($row['is_active'] ?? true),
                'title'=>$managed ? (string)$row['title'] : '',
                'subtitle'=>$managed ? (string)$row['subtitle'] : '',
                'order'=>$managed ? (int)$row['sort_order'] : count($rows),
            ];
        }
        usort($rows, fn($a,$b) => $a['order'] <=> $b['order']);
        return $rows;
    }

    public static function normalize(array $blocks): array
    {
        $keys = array_keys($blocks);
        if (array_diff_key(self::BLOCKS,$blocks) || array_diff_key($blocks,self::BLOCKS)
            || $keys[0] !== 'hero' || end($keys) !== 'contact'
            || array_search('work',$keys,true) < array_search('services',$keys,true)) {
            throw new \InvalidArgumentException('Keep Hero first, Contact last and Services before Work.');
        }
        $rows = [];
        foreach ($blocks as $key=>$row) {
            $title = trim((string)($row['title'] ?? ''));
            $subtitle = trim((string)($row['subtitle'] ?? ''));
            if (mb_strlen($title) > 64 || mb_strlen($subtitle) > 180) {
                throw new \InvalidArgumentException('Shorten the title or description.');
            }
            $rows[] = ['key'=>$key,'title'=>$title,'subtitle'=>$subtitle,
                'active'=>!empty($row['active']),'order'=>count($rows)];
        }
        if (!array_filter($rows, fn($row)=>$row['active'])) {
            throw new \InvalidArgumentException('Choose at least one visible section.');
        }
        return $rows;
    }

    public static function history(): array
    {
        try {
            return db()->fetchAll('SELECT * FROM homepage_revisions ORDER BY id DESC LIMIT 25');
        } catch (\Throwable) {
            db()->query("CREATE TABLE IF NOT EXISTS homepage_revisions (
                id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(16) NOT NULL,
                layout_json LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            return [];
        }
    }

    // Only the latest revision can run. A newer edit supersedes the pending slot.
    public static function publishDue(int $now): bool
    {
        $latest = self::history()[0] ?? null;
        if (!$latest || $latest['kind'] !== 'scheduled') return false;
        $job = json_decode($latest['layout_json'], true, 512, JSON_THROW_ON_ERROR);
        if (empty($job['due']) || $job['due'] > $now) return false;
        self::save(array_column($job['blocks'], null, 'key'), true, (int)$latest['id']);
        return true;
    }

    public static function save(array $blocks, bool $publish, int $version, ?int $due = null): void
    {
        if ($due !== null && ($publish || $due <= time() || $due > time()+366*86400)) {
            throw new \InvalidArgumentException('Choose a future time within one year.');
        }
        $rows = self::normalize($blocks);
        self::history();
        db()->beginTransaction();
        try {
            $latest = (int)db()->fetchValue('SELECT id FROM homepage_revisions ORDER BY id DESC LIMIT 1 FOR UPDATE');
            if ($latest !== $version) throw new \InvalidArgumentException('A newer revision exists. Reload before saving.');
            if (!$latest) {
                db()->insert('homepage_revisions', ['kind'=>'original','layout_json'=>json_encode(self::current(), JSON_THROW_ON_ERROR)]);
            }
            if ($publish) {
                foreach ($rows as $row) {
                    $before = Section::findByKey($row['key']);
                    $meta = json_decode($before['metadata'] ?? '{}', true);
                    $meta = is_array($meta) ? $meta : [];
                    $meta['next_layout'] = true;
                    $fields = ['title'=>$row['title'],'subtitle'=>$row['subtitle'],'sort_order'=>$row['order'],
                        'is_active'=>(int)$row['active'],'metadata'=>json_encode($meta, JSON_THROW_ON_ERROR)];
                    if ($before) Section::updateByKey($row['key'], $fields);
                    else db()->insert('sections', ['section_key'=>$row['key']] + $fields);
                }
            }
            $kind = $due ? 'scheduled' : ($publish ? 'published' : 'draft');
            $payload = $due ? ['due'=>$due, 'blocks'=>$rows] : $rows;
            db()->insert('homepage_revisions', ['kind'=>$kind,'layout_json'=>json_encode($payload, JSON_THROW_ON_ERROR)]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }
}
