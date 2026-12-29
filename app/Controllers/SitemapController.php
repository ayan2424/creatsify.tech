<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Post;
use App\Models\Project;
use App\Models\SearchSettings;
use Core\Request;
use Core\Response;

/**
 * Creatsify Digital Agency - Dynamic XML Sitemap Generator
 */
class SitemapController
{
    public function index(Request $request): Response
    {
        $baseUrl = rtrim(url('/'), '/');
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https://' : 'http://';
        if ($baseUrl === '' || str_starts_with($baseUrl, '/')) {
            $baseUrl = $protocol . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $baseUrl;
        }

        $configured = rtrim((string)env('APP_URL',''), '/');
        if (str_starts_with($configured,'https://') && filter_var($configured,FILTER_VALIDATE_URL)) $baseUrl=$configured;
        try {
            SearchSettings::ensure();
            $excluded = SearchSettings::excluded();
        } catch (\Throwable) {
            return Response::make('Sitemap temporarily unavailable.',503,['Retry-After'=>'120']);
        }
        $staticPages = [
            ['path' => '/',          'priority' => '1.0', 'changefreq' => 'weekly'],
            ['path' => '/services',  'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/packages',  'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/portfolio', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/software',  'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/reviews',   'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/about',     'priority' => '0.8', 'changefreq' => 'monthly'],
            ['path' => '/blog',      'priority' => '0.8', 'changefreq' => 'daily'],
            ['path' => '/contact',   'priority' => '0.8', 'changefreq' => 'monthly'],
            ['path' => '/support',   'priority' => '0.7', 'changefreq' => 'monthly'],
            ['path' => '/privacy',   'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        $urls = [];
        $now = date('Y-m-d');

        foreach ($staticPages as $p) {
            $urls[] = [
                'loc'        => $baseUrl . $p['path'],
                'lastmod'    => $now,
                'changefreq' => $p['changefreq'],
                'priority'   => $p['priority'],
            ];
        }

        // Dynamic Projects & Case Studies
        try {
            $projects = Project::all();
            foreach ($projects as $proj) {
                if (!empty($proj['slug'])) {
                    $urls[] = [
                        'loc'        => $baseUrl . '/portfolio/' . urlencode($proj['slug']),
                        'lastmod'    => substr($proj['updated_at'] ?? $now, 0, 10),
                        'changefreq' => 'monthly',
                        'priority'   => '0.8',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        // Dynamic Blog Posts
        try {
            $posts = Post::allPublished();
            foreach ($posts as $post) {
                if (!empty($post['slug'])) {
                    $urls[] = [
                        'loc'        => $baseUrl . '/blog/' . urlencode($post['slug']),
                        'lastmod'    => substr($post['published_at'] ?? $now, 0, 10),
                        'changefreq' => 'weekly',
                        'priority'   => '0.7',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            if (in_array(urldecode(substr($u['loc'],strlen($baseUrl))),$excluded,true)) continue;
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$u['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>";

        return Response::make($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
