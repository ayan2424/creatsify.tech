<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Traffic;
use App\Models\ClientReview;
use App\Models\Post;
use App\Models\Project;
use App\Models\Section;
use App\Models\Service;
use App\Models\ServicePackage;
use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Headless Public JSON API v1
 *
 * Bridges the existing Custom PHP 8.2/8.4 MVC backend & MySQL database
 * directly to the Next.js App Router frontend without altering /admin or
 * any existing server-side controllers.
 */
class PublicApiController
{
    private const IMAGE_MAP = [
        'cheetah-enterprise'         => '/assets/images/cheetah-showcase.webp',
        'cheetah-lite'               => '/assets/images/cheetah-lite-preview.webp',
        'cheezify'                   => '/assets/images/cheezify-preview.webp',
        'restromaster-kds-interface' => '/assets/images/restromaster-preview.webp',
        'viddmate-video-suite'       => '/assets/images/viddmate-preview.webp',
        'apex-retail-redesign'       => '/assets/images/apex-preview.webp',
        'lumina-fleet-app'           => '/assets/images/lumina-preview.webp',
        'kinetix-brand-system'       => '/assets/images/kinetix-preview.webp',
        'pulserank-geo-seo'          => '/assets/images/pulserank-preview.webp',
        'novagrowth-performance-ads' => '/assets/images/novagrowth-preview.webp',
    ];

    public function csrf(Request $request): Response
    {
        return Response::json([
            'success'    => true,
            'csrf_token' => csrf_token(),
        ], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function team(Request $request): Response
    {
        \App\Models\TeamMember::ensureTableExists();
        $rows = db()->fetchAll("SELECT id,name,role_title,bio,avatar,cv_url FROM team_members
            WHERE is_active=1 AND profile_public=1 ORDER BY sort_order,id");
        foreach ($rows as &$row) {
            $row['work'] = db()->fetchAll("SELECT title,summary FROM member_portfolios
                WHERE member_id=? AND is_featured=1 ORDER BY sort_order,id LIMIT 6", [$row['id']]);
            unset($row['id']);
        }
        return Response::json(['team'=>$rows]);
    }

    public function bootstrap(Request $request): Response
    {
        $reviewStats = $this->safeReviewStats();
        $footerProducts = [];
        try {
            Project::ensureColumnsExist();
            $rows = db()->fetchAll("SELECT id, slug, title, price, promo_price, promo_until_utc, sale_mode, gumroad_product_id, gumroad_verified, gumroad_url, status, is_software
                FROM projects WHERE " . Project::SOFTWARE . " AND " . Project::visible() . "
                ORDER BY featured DESC, sort_order ASC, id DESC LIMIT 4");
            $footerProducts = array_map([Project::class, 'offer'], $rows);
        } catch (\Throwable $e) {
            $footerProducts = [];
        }

        return Response::json([
            'success'         => true,
            'site'            => $this->siteConfig(),
            'csrf_token'      => csrf_token(),
            'categories'      => Project::categories(),
            'review_stats'    => $reviewStats,
            'footer_products' => $footerProducts,
            'notice'          => \App\Models\SiteNotice::visible(time()),
        ], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function home(Request $request): Response
    {
        $layout = null;
        $sections = [];
        try {
            $layout = array_map(static fn(array $block) => $block["active"] ? $block : ["key" => $block["key"], "active" => false, "title" => "", "subtitle" => ""], \App\Models\HomeLayout::current());
            foreach (Section::allActive() as $sec) {
                if (!empty($sec['metadata']) && is_string($sec['metadata'])) {
                    $sec['metadata'] = json_decode($sec['metadata'], true) ?: [];
                }
                $sections[$sec['section_key']] = $sec;
            }
        } catch (\Throwable $e) {
        }

        try {
            // The unfiltered portfolio uses exactly the same rows and order as all().
            $readyMadeProducts = array_map([$this, 'hydrateProject'], Project::readyMadeProducts());
            $projects = $portfolioWorks = array_map([$this, 'hydrateProject'], Project::all());
        } catch (\Throwable $e) {
            $portfolioWorks    = [];
            $readyMadeProducts = [];
            $projects          = [];
        }

        try {
            $services = Service::allActive();
        } catch (\Throwable $e) {
            $services = [];
        }

        try {
            $packagesByTrackRaw = ServicePackage::allActiveGroupedByTrack();
            $packagesByTrack = [];
            foreach ($packagesByTrackRaw as $track => $items) {
                $packagesByTrack[$track] = array_map([$this, 'hydratePackage'], $items);
            }
            $packageTracks = ServicePackage::tracks();
        } catch (\Throwable $e) {
            $packagesByTrack = ['dev' => [], 'design' => [], 'growth' => []];
            $packageTracks   = ServicePackage::tracks();
        }

        try {
            $posts = Post::allPublished();
        } catch (\Throwable $e) {
            $posts = [];
        }

        try {
            $reviews = ClientReview::allApproved();
        } catch (\Throwable $e) {
            $reviews = [];
        }

        return Response::json([
            'success'             => true,
            'site'                => $this->siteConfig(),
            'layout'              => $layout,
            'sections'            => $sections,
            'categories'          => Project::categories(),
            'projects'            => $projects,
            'portfolio_works'     => $portfolioWorks,
            'ready_made_products' => $readyMadeProducts,
            'services'            => $services,
            'packages_by_track'   => $packagesByTrack,
            'package_tracks'      => $packageTracks,
            'posts'               => $posts,
            'reviews'             => $reviews,
            'review_stats'        => $this->safeReviewStats(),
        ]);
    }

    public function projects(Request $request): Response
    {
        $cat = trim((string)$request->get('cat', ''));
        $softwareOnly = $request->get('software') === '1';

        try {
            if ($softwareOnly) {
                $rows = Project::readyMadeProducts();
            } elseif ($cat !== '' && $cat !== 'all') {
                $rows = Project::portfolioWorks($cat);
            } else {
                $rows = Project::portfolioWorks();
            }
            $projects = array_map([$this, 'hydrateProject'], $rows);
            $software = array_map([$this, 'hydrateProject'], Project::readyMadeProducts());
        } catch (\Throwable $e) {
            $projects = [];
            $software = [];
        }

        return Response::json([
            'success'         => true,
            'categories'      => Project::categories(),
            'active_category' => $cat !== '' ? Project::normalizeCategory($cat) : 'web-dev',
            'projects'        => $projects,
            'software'        => $software,
        ]);
    }

    public function projectShow(Request $request, string $slug): Response
    {
        try {
            $project = Project::findBySlug($slug);
        } catch (\Throwable $e) {
            $project = null;
        }

        if (!$project) {
            return Response::json(['success' => false, 'error' => 'Project not found.'], 404);
        }

        $hydrated = $this->hydrateProject($project);
        $clientReview = null;
        try {
            $clientReview = ClientReview::forProject($slug, (string)($project['category'] ?? ''));
        } catch (\Throwable $e) {
        }

        $related = [];
        try {
            $all = Project::portfolioWorks();
            foreach ($all as $item) {
                if (($item['slug'] ?? '') !== $slug) {
                    $related[] = $this->hydrateProject($item);
                }
                if (count($related) >= 3) {
                    break;
                }
            }
        } catch (\Throwable $e) {
        }

        return Response::json([
            'success'       => true,
            'project'       => $hydrated,
            'client_review' => $clientReview,
            'related'       => $related,
        ]);
    }

    public function services(Request $request): Response
    {
        try {
            $services = Service::allActive();
        } catch (\Throwable $e) {
            $services = [];
        }

        return Response::json([
            'success'  => true,
            'services' => $services,
        ]);
    }

    public function packages(Request $request): Response
    {
        try {
            $grouped = ServicePackage::allActiveGroupedByTrack();
            $hydrated = [];
            foreach ($grouped as $track => $items) {
                $hydrated[$track] = array_map([$this, 'hydratePackage'], $items);
            }
            $all = array_map([$this, 'hydratePackage'], ServicePackage::allActive());
        } catch (\Throwable $e) {
            $hydrated = ['dev' => [], 'design' => [], 'growth' => []];
            $all = [];
        }

        return Response::json([
            'success'           => true,
            'tracks'            => ServicePackage::tracks(),
            'packages_by_track' => $hydrated,
            'packages'          => $all,
            'extras'            => \App\Models\ScopeEstimate::EXTRAS,
            'identity_pilot'    => $all ? \App\Payments\IdentityPilot::current() : null,
        ]);
    }

    public function reviews(Request $request): Response
    {
        $category = trim((string)($request->get('category') ?: $request->get('cat', 'all')));
        $allowedCategories = [
            'Web Development',
            'Mobile App Development',
            'Website Redesign & UI/UX',
            'SaaS & Custom Software',
            'SEO & Social Media Ads',
            'Branding & Graphic Design',
            'White-Label Customization',
        ];
        if ($category !== 'all' && !in_array($category, $allowedCategories, true)) {
            $category = 'all';
        }

        try {
            $reviews = ClientReview::allApproved($category);
        } catch (\Throwable $e) {
            $reviews = [];
        }

        return Response::json([
            'success'         => true,
            'active_category' => $category,
            'categories'      => $allowedCategories,
            'reviews'         => $reviews,
            'stats'           => $this->safeReviewStats(),
        ]);
    }

    public function posts(Request $request): Response
    {
        try {
            $posts = Post::allPublished();
        } catch (\Throwable $e) {
            $posts = [];
        }

        return Response::json([
            'success' => true,
            'posts'   => $posts,
        ]);
    }

    public function postShow(Request $request, string $slug): Response
    {
        try {
            $post = Post::findBySlug($slug);
            if ($post && !empty($post['id'])) {
                Post::incrementViews((int)$post['id']);
            }
        } catch (\Throwable $e) {
            $post = null;
        }

        if (!$post) {
            return Response::json(['success' => false, 'error' => 'Article not found.'], 404);
        }

        return Response::json([
            'success' => true,
            'post'    => $post,
        ]);
    }

    public function policyReport(Request $request): Response
    {
        $type = strtolower(trim(explode(';',$request->getHeader('Content-Type') ?? '')[0]));
        $site = $request->getHeader('Sec-Fetch-Site');
        if ($type==='application/csp-report' && (!$site || $site==='same-origin' || $site==='none')) {
            \App\Models\PolicyReports::receive($request->getRawBody());
        }
        return Response::make('',204,['Cache-Control'=>'no-store']);
    }

    public function analyticsHit(Request $request): Response
    {
        if ($request->input('event') === 'withdraw') {
            session()->remove('traffic');
            return Response::json(['success'=>true]);
        }
        if ($request->input('event') === 'vital') {
            if (!auth() && is_string($request->input('name'))) {
                \App\Models\WebVitals::record($request->input('name'),$request->input('value'),$_SERVER,$_COOKIE);
            }
            return Response::json(['success'=>true]);
        }
        $path = trim((string)$request->input('path', '/'));
        if ($path === '' || !str_starts_with($path, '/')) {
            $path = '/';
        }
        $event = \App\Models\TrafficContext::publicEvent((string)$request->input('event','pageview'));
        if ($event===null) return Response::json(['success'=>false],422);
        if (!str_starts_with($path, '/admin')) {
            Traffic::record($event,(string)$request->input('source','direct'),$path,(array)$request->input('tags',[]));
        }

        return Response::json(['success' => true]);
    }

    private function siteConfig(): array
    {
        $asset = static function(string $key, string $fallback): string {
            $path = (string)setting($key, '');
            return preg_match('~^/(assets|uploads)/[\w./-]+\.(?:png|webp|svg|jpg)$~iD',$path)
                && !str_contains($path,'..') && is_file(dirname(__DIR__,3).'/public'.$path) ? $path : $fallback;
        };
        return \App\Helpers\PublicContact::channels() + [
            'menu'=>(string)setting('header_menu',''),
            'credit'=>(string)setting('footer_credit',''),
            'name'             => (string)setting('site_name', 'Creatsify'),
            'title'            => (string)setting('site_title', 'Creatsify — Web, Mobile & SaaS Development Agency'),
            'meta_description' => (string)setting('meta_description', 'Custom web apps, Flutter mobile apps, SaaS, website redesigns, branding and SEO — built by a senior team with fixed milestones and full source-code ownership.'),
            'logo_dark'        => $asset('site_logo','/assets/brand/creatsify-logo-dark.svg'),
            'logo_light'       => $asset('site_logo_light','/assets/brand/creatsify-logo-light.svg'),
            'icon'             => '/assets/brand/creatsify-icon.svg',
        ];
    }

    private function safeReviewStats(): array
    {
        try {
            return ClientReview::stats();
        } catch (\Throwable $e) {
            return [
                'average'      => '0.0',
                'avg_rating'   => '0.0',
                'total'        => 0,
                'five_star'    => 0,
                'four_star'    => 0,
                'three_star'   => 0,
                'two_star'     => 0,
                'one_star'     => 0,
                'distribution' => [
                    5 => ['count' => 0, 'percent' => 0],
                    4 => ['count' => 0, 'percent' => 0],
                    3 => ['count' => 0, 'percent' => 0],
                    2 => ['count' => 0, 'percent' => 0],
                    1 => ['count' => 0, 'percent' => 0],
                ],
            ];
        }
    }

    private ?array $publishedCases = null;

    private function hydrateProject(array $project): array
    {
        $slug = (string)($project['slug'] ?? '');
        $normCat = Project::normalizeCategory((string)($project['category'] ?? 'web-dev'));
        $techRaw = (string)($project['tech_stack'] ?? '');
        $techList = array_values(array_filter(array_map('trim', explode(',', $techRaw))));

        $imageUrl = $this->resolveProjectImage($slug, (string)($project['image_url'] ?? ''));

        $project['category']       = $normCat;
        $project['category_label'] = Project::categoryLabel($normCat);
        $project = Project::offer($project);
        $project['tech_list']      = $techList;
        $project['image_resolved'] = $imageUrl;
        $project['image_variants'] = \App\Helpers\Picture::variants($imageUrl);
        $project['outcome_metric'] = '';
        $this->publishedCases ??= \App\Models\ProjectCase::published();
        $project['study'] = $this->publishedCases[$project['id'] ?? 0] ?? null;

        return $project;
    }

    private function hydratePackage(array $pkg): array
    {
        $pkg['features_list'] = ServicePackage::parseFeatures((string)($pkg['features'] ?? ''));
        $pkg['is_popular']    = !empty($pkg['is_popular']);
        return $pkg;
    }

    private function resolveProjectImage(string $slug, string $rawUrl): string
    {
        if ($rawUrl !== '' && !str_contains($rawUrl, 'creatsify-icon.png')) {
            if (str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, 'https://') || str_starts_with($rawUrl, '/')) {
                return $rawUrl;
            }
            return '/assets/' . ltrim($rawUrl, '/');
        }

        if (isset(self::IMAGE_MAP[$slug])) {
            return self::IMAGE_MAP[$slug];
        }

        $assetDir = dirname(__DIR__, 3) . '/public/assets/images/';
        if (is_file($assetDir . $slug . '-preview.webp')) {
            return '/assets/images/' . $slug . '-preview.webp';
        }
        if (is_file($assetDir . $slug . '-preview.jpg')) {
            return '/assets/images/' . $slug . '-preview.jpg';
        }

        return '';
    }
}
