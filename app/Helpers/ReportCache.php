<?php
declare(strict_types=1);
namespace App\Helpers;

/** Keep mPDF font caches outside the public directory, even on read-only deploys. */
final class ReportCache
{
    public static function directory(): string
    {
        $cache = dirname(__DIR__, 2).'/storage/cache/reports';
        if (!is_link($cache) && (is_dir($cache) || @mkdir($cache, 0700, true)) && is_writable($cache)) {
            return $cache;
        }

        // Never reuse a predictable cache in shared /tmp. mPDF reads PHP font metadata.
        $path = sys_get_temp_dir().'/creatsify-'.bin2hex(random_bytes(16));
        if (!@mkdir($path, 0700)) {
            throw new \RuntimeException('Report cache unavailable.');
        }
        register_shutdown_function(static fn() => self::remove($path));
        return $path;
    }

    private static function remove(string $path): void
    {
        if (is_link($path) || !is_dir($path)) {
            @unlink($path);
            return;
        }
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') self::remove($path.'/'.$entry);
        }
        @rmdir($path);
    }
}
