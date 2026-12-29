<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\Project;
use App\Models\ServicePackage;

final class ChatGuide
{
    public static function wantsPerson(string $message): bool
    {
        return (bool)preg_match('/\b(human|real person|live agent|talk to (a )?(person|specialist)|call me|phone number|whatsapp me|operator|support rep|insaan|agent se)\b/i',$message);
    }

    public static function topic(string $query): string
    {
        return match (true) {
            (bool)preg_match('/\b(packages?|pricing|prices?|costs?|quote|rates?|budget|qeemat|kitn[aiye])\b/i',$query) => 'pricing',
            (bool)preg_match('/\b(logo|brand|branding|graphic|ui|ux)\b/i',$query) => 'branding-logo-graphic-design',
            (bool)preg_match('/\b(redesign|revamp)\b/i',$query) => 'website-redesign-modernization',
            (bool)preg_match('/\b(seo|ranking)\b/i',$query) => 'search-engine-optimization-seo',
            (bool)preg_match('/\b(marketing|ads|social media)\b/i',$query) => 'social-media-marketing-ads',
            (bool)preg_match('/\b(store|e-?commerce|shop)\b/i',$query) => 'ecommerce-online-stores',
            (bool)preg_match('/\b(apps?|mobile|android|ios|flutter)\b/i',$query) => 'mobile-app-development',
            (bool)preg_match('/\b(saas)\b/i',$query) => 'saas-product-engineering',
            (bool)preg_match('/\b(web|websites?|development|stack)\b/i',$query) => 'custom-web-development',
            default => 'brief'
        };
    }

    public static function answer(string $query): string
    {
        $topic = self::topic($query);
        if ($topic==='pricing') {
            foreach (Project::readyMadeProducts() as $row) {
                $name = str_replace('-', ' ', $row['slug']);
                if (stripos($query, $name) === false && stripos($query, $row['title']) === false) continue;
                $offer = Project::offer($row);
                $price = $offer['available'] ? ($offer['price'] ?? 'Request a quote') : 'Currently unavailable';
                return $row['title'].' — '.$price."\n/portfolio/".$row['slug'];
            }
            return ServicePackage::chatPrices($query);
        }
        if ($topic!=='brief') {
            $service = db()->fetchOne('SELECT title,short_description FROM services WHERE is_active=1 AND slug=?',[$topic]);
            if ($service) return $service['title']."\n".strip_tags($service['short_description'])."\nExplore /services or tell us about your project.";
        }
        return 'What are you building, who is it for, and when would you like to launch? You can also share a brief at /contact.';
    }
}
