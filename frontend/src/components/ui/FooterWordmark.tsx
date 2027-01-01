'use client';

import Link from 'next/link';
import type { PointerEvent } from 'react';

const artwork = '/assets/brand/creatsify-logo-dark.svg';

function illuminate(event: PointerEvent<HTMLAnchorElement>) {
  const link = event.currentTarget;
  const box = link.getBoundingClientRect();
  link.style.setProperty('--reveal-x', (event.clientX - box.left) / box.width * 100 + '%');
  link.style.setProperty('--reveal-y', (event.clientY - box.top) / box.height * 100 + '%');
  link.dataset.lit = 'true';
}

function clear(event: PointerEvent<HTMLAnchorElement>) {
  delete event.currentTarget.dataset.lit;
}

export function FooterWordmark() {
  return (
    <Link className="footer-wordmark" href="/" aria-label="Creatsify home"
      onPointerEnter={illuminate} onPointerMove={illuminate} onPointerDown={illuminate}
      onPointerLeave={clear} onPointerCancel={clear}
      onPointerUp={event => { if (event.pointerType === 'touch') clear(event); }}>
      <img src={artwork} width="4935" height="1645" loading="lazy" alt="Creatsify" />
      <img className="wordmark-color" src={artwork} width="4935" height="1645" loading="lazy" alt="" />
    </Link>
  );
}
