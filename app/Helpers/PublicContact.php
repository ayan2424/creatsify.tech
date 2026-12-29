<?php
declare(strict_types=1);
namespace App\Helpers;

final class PublicContact
{
    public static function phone(string $number): string
    {
        $digits = preg_replace('/[ ()-]/', '', trim($number));
        if (!preg_match('/^\+?([1-9]\d{6,14})$/D', $digits, $match)) return '';
        return $match[1] === '923000000000' ? '' : $match[1];
    }

    public static function social(string $url): string
    {
        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_USER) === null ? $url : '';
    }

    public static function channels(): array
    {
        $number = self::phone((string)setting('whatsapp_number', ''));
        $email = trim((string)setting('site_email', ''));
        return [
            'whatsapp_number'=>setting('whatsapp_visibility', 'hidden') === 'confirmed' ? $number : '',
            'email'=>filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'hours'=>trim((string)setting('business_hours', '')),
            'location'=>trim((string)setting('site_location', '')),
            'linkedin'=>self::social((string)setting('studio_linkedin', '')),
            'instagram'=>self::social((string)setting('studio_instagram', '')),
        ];
    }
}
