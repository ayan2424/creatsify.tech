import path from 'node:path';
import type { NextConfig } from 'next';

const PHP_BACKEND = process.env.PHP_BACKEND_URL || 'http://127.0.0.1:8090';

const nextConfig: NextConfig = {
  reactStrictMode: true,
  poweredByHeader: false,
  outputFileTracingRoot: path.join(__dirname),
  images: {
    unoptimized: true,
  },
  async headers() {
    return [
      ...['/fluffy/:asset*', '/fonts/:asset*'].map(source => ({
        source,
        headers: [{ key: 'Cache-Control', value: 'public, max-age=86400, stale-while-revalidate=604800' }],
      })),
      ...['/release', '/studio-sw.js', '/studio.webmanifest', '/creatsify.webmanifest', '/offline.html'].map(source => ({
        source,
        headers: [{ key: 'Cache-Control', value: 'no-cache, max-age=0, must-revalidate' }],
      })),
    ];
  },
  async rewrites() {
    return [
      ...["/android-chrome-192x192.png", "/android-chrome-512x512.png", "/maskable-512x512.png", "/favicon.png", "/favicon-16x16.png", "/favicon-32x32.png", "/favicon-48x48.png"].map(source => ({ source, destination: PHP_BACKEND + source })),
      {
        source: '/api/:path*',
        destination: `${PHP_BACKEND}/api/:path*`,
      },
      {
        source: '/assets/:path*',
        destination: `${PHP_BACKEND}/assets/:path*`,
      },
      {
        source: '/uploads/:path*',
        destination: `${PHP_BACKEND}/uploads/:path*`,
      },
      {
        source: '/sitemap.xml',
        destination: `${PHP_BACKEND}/sitemap.xml`,
      },
      {
        source: '/favicon.ico',
        destination: `${PHP_BACKEND}/favicon.ico`,
      },
      {
        source: '/favicon.svg',
        destination: `${PHP_BACKEND}/favicon.svg`,
      },
      {
        source: '/apple-touch-icon.png',
        destination: `${PHP_BACKEND}/apple-touch-icon.png`,
      },
      {
        source: '/site.webmanifest',
        destination: `${PHP_BACKEND}/site.webmanifest`,
      },
    ];
  },
};

export default nextConfig;
