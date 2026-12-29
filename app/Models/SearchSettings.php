<?php
declare(strict_types=1);
namespace App\Models;

final class SearchSettings
{
    public const STATIC_PAGES = ['/','/services','/packages','/portfolio','/software','/reviews','/about','/blog','/contact','/support','/privacy'];
    public const SITE = [
        'title'=>'','description'=>'','image'=>'','verification'=>'','siteInstall'=>true,'adminInstall'=>true,
    ];
    public const PAGE = [
        'title'=>'','description'=>'','image'=>'','alt'=>'','canonical'=>'','noindex'=>false,'nofollow'=>false,'redirect'=>'',
    ];

    public static function ensure(bool $temporary=false): void
    {
        if (!$temporary) {
            try {
                db()->query('SELECT revision FROM studio_search LIMIT 0');
                return;
            } catch (\PDOException $e) {
                if ($e->getCode()!=='42S02') throw $e;
            }
        }
        $type = $temporary?'TEMPORARY ':'';
        db()->query("CREATE {$type}TABLE IF NOT EXISTS studio_search (
            path VARCHAR(300) PRIMARY KEY, options TEXT NOT NULL,
            revision INT NOT NULL DEFAULT 1, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin");
    }

    public static function read(string $path): array
    {
        $row = db()->fetchOne('SELECT options,revision FROM studio_search WHERE path=?',[$path]);
        $defaults = $path==='site'?self::SITE:self::PAGE;
        if (!$row) return $defaults+['revision'=>0];
        return array_intersect_key(json_decode($row['options'],true)?:[],$defaults)+$defaults+['revision'=>(int)$row['revision']];
    }

    public static function paths(): array
    {
        $paths = self::STATIC_PAGES;
        foreach (db()->fetchAll("SELECT slug FROM projects WHERE slug<>''") as $p) $paths[] = '/portfolio/'.$p['slug'];
        foreach (db()->fetchAll("SELECT slug FROM posts WHERE is_published=1 AND slug<>''") as $p) $paths[] = '/blog/'.$p['slug'];
        return $paths;
    }

    /** The sitemap excludes redirects, noindex and canonical aliases. */
    public static function excluded(): array
    {
        $excluded = [];
        foreach (db()->fetchAll("SELECT path,options FROM studio_search WHERE path<>'site'") as $row) {
            $o = json_decode($row['options'],true)+self::PAGE;
            if ($o['noindex'] || $o['redirect'] || ($o['canonical'] && $o['canonical']!==$row['path'])) {
                $excluded[] = $row['path'];
            }
        }
        return $excluded;
    }

    public static function save(string $path,array $input,int $revision,array $paths): void
    {
        if ($path!=='site' && !in_array($path,$paths,true)) throw new \DomainException('Choose a published page.');
        $options = $path==='site'?self::SITE:self::PAGE;
        foreach ($options as $field=>$default) {
            $value = $input[$field] ?? $default;
            if (is_bool($default)) {
                $options[$field] = $value===true;
                continue;
            }
            if (!is_string($value) || mb_strlen($value)>match ($field) {
                'title'=>150,'description'=>350,'alt'=>160,default=>300,
            } || preg_match('/[<>\x00-\x1F]/',$value)) throw new \DomainException("Invalid $field.");
            $options[$field] = trim($value);
        }
        $image = $options['image'];
        if ($image!=='' && (!preg_match('~^/(?:assets|uploads)/[a-z0-9/_.-]+\.(?:jpe?g|png|webp)$~iD',$image)
            || str_contains($image,'..') || !is_file(dirname(__DIR__,2).'/public'.$image))) {
            throw new \DomainException('Use an existing JPG, PNG or WebP in /uploads/ or /assets/.');
        }
        if (!empty($options['verification']) && !preg_match('/^[\w-]+$/D',$options['verification'])) {
            throw new \DomainException('Paste the verification token only.');
        }
        foreach (['canonical','redirect'] as $field) {
            if (empty($options[$field])) continue;
            $destination = $options[$field];
            if (!in_array($destination,$paths,true) || !preg_match('~^/(?:[a-z0-9_-]+/?)*$~iD',$destination)
                || ($field==='redirect' && ($destination===$path || $path==='/'))) {
                throw new \DomainException('Choose a valid internal destination.');
            }
        }
        db()->beginTransaction();
        try {
            $entries = db()->fetchAll('SELECT path,options FROM studio_search FOR UPDATE');
            foreach ($entries as $row) {
                $existing = json_decode($row['options'],true);
                if ((!empty($options['redirect']) && $options['redirect']===$row['path'] && !empty($existing['redirect']))
                    || (!empty($options['redirect']) && ($existing['redirect']??'')===$path)) {
                    throw new \DomainException('Redirect chains and loops are not supported.');
                }
            }
            $json = json_encode($options,JSON_THROW_ON_ERROR);
            $statement = $revision===0
                ? db()->query('INSERT IGNORE INTO studio_search(path,options) VALUES(?,?)',[$path,$json])
                : db()->query('UPDATE studio_search SET options=?,revision=revision+1 WHERE path=? AND revision=?',[$json,$path,$revision]);
            if (!$statement->rowCount()) throw new \DomainException('Settings have changed. Reload before saving.');
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }
}
