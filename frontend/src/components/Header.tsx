'use client';

import React, { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import { ArrowUpRight } from 'lucide-react';
import { usePathname } from 'next/navigation';
import { useTheme } from './Providers';
import { Magnetic } from '@/components/ui/Magnetic';

const NAV_ITEMS = [
  { href: '/', label: 'Home' },
  { href: '/services', label: 'Services' },
  { href: '/portfolio', label: 'Work' },
  { href: '/packages', label: 'Packages' },
  { href: '/software', label: 'Products', hot: true },
  { href: '/reviews', label: 'Reviews' },
  { href: '/about', label: 'About' },
];

export function Header({ site }: { site: import('@/types/creatsify').SiteConfig }) {
  const chosen = Array.from(new Set(site.menu?.split(',').map(key => key.trim()).filter(Boolean)))
    .flatMap(key => NAV_ITEMS.filter(item => item.href === (key === 'home' ? '/' : '/' + key)));
  const menu = chosen.length ? chosen : NAV_ITEMS;
  const pathname = usePathname() || '/';
  const { toggleTheme } = useTheme();
  const drawer = useRef<HTMLDialogElement>(null);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 20);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    setMobileOpen(false);
  }, [pathname]);

  useEffect(() => {
    const panel = drawer.current;
    if (!mobileOpen || !panel) return;
    const overflow = document.body.style.overflow;
    const desktop = window.matchMedia('(min-width: 1061px)');
    const dismiss = () => setMobileOpen(false);
    panel.showModal();
    panel.querySelector<HTMLElement>('#mobileDrawerClose')?.focus();
    document.body.style.overflow = 'hidden';
    desktop.addEventListener('change', dismiss);
    return () => {
      desktop.removeEventListener('change', dismiss);
      panel.close();
      document.body.style.overflow = overflow;
    };
  }, [mobileOpen]);

  const isActive = (href: string) => {
    if (href === '/') return pathname === '/';
    if (href === '/portfolio') {
      return pathname.startsWith('/portfolio') || pathname.startsWith('/work');
    }
    return pathname.startsWith(href);
  };

  return (
    <>
      <header className={scrolled ? 'scrolled' : undefined}>
        <div className="wrap bar">
          <Link href="/" className="brand-link" aria-label="Creatsify Home">
            <img
              className="brand-logo logo-dark"
              src={site.logo_dark}
              alt="Creatsify"
              height={40}
            />
            <img
              className="brand-logo logo-light"
              src={site.logo_light}
              alt="Creatsify"
              height={40}
            />
          </Link>

          <nav id="nav" aria-label="Main">
            {menu.map((item) => {
              const active = isActive(item.href);
              const cls = [item.hot ? 'nav-hot' : '', active ? 'act' : '']
                .filter(Boolean)
                .join(' ');
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  className={cls || undefined}
                  aria-current={active ? 'page' : undefined}
                >
                  {item.label}
                </Link>
              );
            })}
          </nav>

          <div className="header-actions">
            <button
              className="btn icon"
              id="theme"
              type="button"
              onClick={toggleTheme}
              aria-label="Switch light or dark theme"
            >
              <svg
                className="icon-sun"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <circle cx="12" cy="12" r="5" />
                <line x1="12" y1="1" x2="12" y2="3" />
                <line x1="12" y1="21" x2="12" y2="23" />
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64" />
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78" />
                <line x1="1" y1="12" x2="3" y2="12" />
                <line x1="21" y1="12" x2="23" y2="12" />
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36" />
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22" />
              </svg>
              <svg
                className="icon-moon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
              </svg>
            </button>

            <Magnetic strength={0.22}>
              <Link
                className={`btn p desktop-cta${pathname.startsWith('/contact') ? ' act' : ''}`}
                href="/contact"
              >
                <span>Let’s talk</span><ArrowUpRight size={17} />
              </Link>
            </Magnetic>

            <button
              className="btn icon mobile-menu-toggle"
              id="mobileMenuBtn"
              type="button"
              onClick={() => setMobileOpen((prev) => !prev)}
              aria-label="Toggle navigation menu"
              aria-controls="mobileDrawer"
              aria-expanded={mobileOpen}
            >
              {!mobileOpen ? (
                <svg
                  className="icon-menu-bars"
                  width="20"
                  height="20"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                >
                  <line x1="3" y1="12" x2="21" y2="12" />
                  <line x1="3" y1="6" x2="21" y2="6" />
                  <line x1="3" y1="18" x2="21" y2="18" />
                </svg>
              ) : (
                <svg
                  className="icon-menu-cross"
                  width="20"
                  height="20"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                >
                  <line x1="18" y1="6" x2="6" y2="18" />
                  <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
              )}
            </button>
          </div>
        </div>
      </header>

      <dialog
        ref={drawer}
        className="mobile-drawer-sheet open"
        id="mobileDrawer"
        aria-label="Site navigation"
        data-lenis-prevent
        onCancel={e => { e.preventDefault(); setMobileOpen(false); }}
        onClick={e => {
          if ((e.target as Element).closest('a') || e.clientX < e.currentTarget.getBoundingClientRect().left) {
            setMobileOpen(false);
          }
        }}
      >
        <div className="mobile-drawer-top">
          <Link href="/" className="brand-link" aria-label="Creatsify Home">
            <img
              className="brand-logo logo-dark"
              src={site.logo_dark}
              alt="Creatsify"
              height={36}
            />
            <img
              className="brand-logo logo-light"
              src={site.logo_light}
              alt="Creatsify"
              height={36}
            />
          </Link>
          <button
            type="button"
            className="btn icon mobile-drawer-close-btn"
            id="mobileDrawerClose"
            onClick={() => setMobileOpen(false)}
            aria-label="Close navigation menu"
          >
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
            >
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <nav className="mobile-drawer-links" aria-label="Mobile">
          {[...menu, { href: '/contact', label: 'Contact' }].map((item) => {
            const active = isActive(item.href);
            return (
              <Link
                key={item.href}
                href={item.href}
                aria-current={active ? "page" : undefined}
                className={`mobile-link${active ? ' act' : ''}`}
              >
                <span>{item.label}</span>
              </Link>
            );
          })}
          <div className="mobile-more">
            <Link href="/blog">Blog</Link>
            <Link href="/support">Support</Link>
            <Link href="/privacy">Privacy</Link>
          </div>
        </nav>

        <div className="mobile-drawer-bottom">
          <Link
            className="om-btn-gold"
            href="/contact"
            style={{ width: '100%', justifyContent: 'center' }}
          >
            <span>Start a project</span>
            <ArrowUpRight size={18} />
          </Link>
        </div>
      </dialog>
    </>
  );
}
