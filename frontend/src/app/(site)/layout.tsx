import { SiteNotice } from '@/components/SiteNotice';
import { InstallApp } from '@/components/InstallApp';
import { publicOrigin, searchSettings } from '@/lib/siteMetadata';
import { PageMotion } from '@/components/ui/PageMotion';
import type { Metadata, Viewport } from 'next';
import './globals.css';
import './cinema.css';
import './studio.css';
import './work.css';
import './journey.css';
import './inside.css';
import './stories.css';
import { Providers } from '@/components/Providers';
import { Header } from '@/components/Header';
import { Footer } from '@/components/Footer';
import { LiveChatWidget } from '@/components/LiveChatWidget';
import { ScrollProgress } from '@/components/ScrollProgress';
import { AmbientCursorHalo } from '@/components/ui/AmbientCursorHalo';
import { getBootstrap } from '@/lib/api';

export const viewport: Viewport = {
  width: 'device-width',
  initialScale: 1,
  viewportFit: 'cover',
  themeColor: [
    { media: '(prefers-color-scheme: light)', color: '#F6F9FE' },
    { media: '(prefers-color-scheme: dark)', color: '#07080A' },
  ],
};

export async function generateMetadata(): Promise<Metadata> {
  const boot = await getBootstrap();
  const baseUrl = publicOrigin;
  const site = await searchSettings('site');

  return {
    verification: site.verification ? { google:site.verification } : undefined,
    metadataBase: new URL(baseUrl),
    title: {
      default: site.title || boot.site.title,
      template: `%s | ${boot.site.name}`,
    },
    description: site.description || boot.site.meta_description,
    applicationName: boot.site.name,
    authors: [{ name: 'Creatsify Digital Agency' }],
    robots: { index: true, follow: true },
    openGraph: {
      type: 'website',
      siteName: boot.site.name,
      title: site.title || boot.site.title,
      description: site.description || boot.site.meta_description,
      url: baseUrl,
      images: [{ url: '/assets/brand/og-image.png', width: 1200, height: 630, alt: 'Creatsify Digital Agency' }],
    },
    twitter: {
      card: 'summary_large_image',
      title: site.title || boot.site.title,
      description: site.description || boot.site.meta_description,
      images: ['/assets/brand/og-image.png'],
    },
    icons: {
      icon: [
        { url: '/favicon.ico', sizes: '32x32' },
        { url: '/favicon.svg', type: 'image/svg+xml' },
      ],
      apple: '/apple-touch-icon.png',
    },
    manifest: '/creatsify.webmanifest',
  };
}




export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const boot = await getBootstrap();
  if (boot.notice?.mode==='maintenance') {
    return <main id="top"><SiteNotice key={boot.notice.version} slot={boot.notice} /></main>;
  }

  return (
    <>

        <link rel="preload" href="/fonts/plus-jakarta-sans.woff2" as="font" type="font/woff2" crossOrigin="anonymous" />
        <link rel="preload" href="/fonts/sora.woff2" as="font" type="font/woff2" crossOrigin="anonymous" />
        <link rel="stylesheet" href="/studio-base.css" />



        <div className="bg" aria-hidden="true" />
        <div className="vg" aria-hidden="true" />
        <AmbientCursorHalo />
        <Providers>
          <a href="#top" className="skip-content">Skip to content</a>
          <ScrollProgress />
          <PageMotion />
          <Header site={boot.site} />
          <main id="top" tabIndex={-1} className="relative">
            {boot.notice && <SiteNotice key={boot.notice.version} slot={boot.notice} />}
            {children}
          </main>
          <Footer
            contact={boot.site}
            footerProducts={boot.footer_products}
          />
          <LiveChatWidget />
          <InstallApp />
        </Providers>

    </>
  );
}
