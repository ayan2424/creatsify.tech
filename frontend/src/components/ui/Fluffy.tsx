'use client';

import { useEffect, useRef, useState } from 'react';
import { gestures, gestureGate, seasonalGesture, type Feedback } from '@/lib/fluffyGestures';
import { renderingMode } from '@/lib/rendering';
import { useTheme } from '@/components/Providers';

type Placement = 'page' | 'hero' | 'services' | 'studio' | 'about' | 'footer' | 'lost' | 'launcher' | 'chat';
type Player = {
  clips: string[];
  action: string;
  play: (name: string, message?: string, duration?: number) => void;
  talk: (seconds: number) => void;
};
// Share compressed bytes only. Every player keeps its own rig, mixer and WebGL context.
// Body variants can use the web clip superset at matching texture resolution.
type PlayerFrame = HTMLIFrameElement & { bodyAsset?: (lite: boolean) => Promise<Blob> };
const bodies = new Map<boolean, Promise<Blob>>();
function loadBody(lite: boolean) {
  const cached = bodies.get(lite);
  if (cached) return cached;
  const request = fetch('/fluffy/web' + (lite ? '-lite' : '') + '.glb?v=7.3').then(response => {
    if (!response.ok) throw new Error('Fluffy model unavailable');
    return response.blob();
  }).catch(error => {
    bodies.delete(lite);
    throw error;
  });
  bodies.set(lite, request);
  return request;
}

type PlayerWindow = Window & { Fluffy?: Player };
type Props = {
  placement: Placement;
  cue?: string | number;
  gesture?: string;
  feedback?: Feedback;
  busy?: boolean;
  reply?: string;
  className?: string;
};

const greetings: Record<Placement, string> = {
  page: 'Wave', hero: 'Wave', services: 'Think', studio: 'Look', about: 'Wave', footer: 'Wave',
  lost: 'Think', launcher: 'EarWiggle', chat: 'Nod',
};
const serviceActions: Record<string, string> = {
  web: 'Think', mobile: 'HighFive', brand: 'Giggle', growth: 'Cheer',
};

function react(player: Player, action: string) {
  if (player.clips.includes(action)) player.play(action, '');
}

export function Fluffy({ placement, cue, gesture, feedback, busy, reply, className = '' }: Props) {
  const { theme } = useTheme();
  const [allow] = useState(() => gestureGate());
  const previousTheme = useRef(theme);
  const frame = useRef<PlayerFrame>(null);
  const host = useRef<HTMLSpanElement>(null);
  const [live, setLive] = useState(false);
  const [ready, setReady] = useState(false);
  const [requested, setRequested] = useState(false);
  const [failed, setFailed] = useState(false);
  const [reduced, setReduced] = useState(false);
  const [unsupported, setUnsupported] = useState(false);
  const [standby, setStandby] = useState(false);
  const [background, setBackground] = useState(false);
  const [still, setStill] = useState(false);
  const lastCue = useRef(cue);
  const chat = placement === 'launcher' || placement === 'chat';
  const main = placement === 'hero';
  const think = placement === 'lost' || placement === 'services';
  const mode = chat ? 'chat' : main || placement === 'studio' ? 'pro' : 'hero';
  const poster = feedback ? (feedback === 'error' ? 'think' : 'wave') : chat ? 'face' : ((think || (placement === 'studio' && cue === 'Think')) !== still) ? 'think' : 'wave';

  useEffect(() => {
    const el = host.current;
    if (!el) return;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const visibility = () => setBackground(document.hidden);
    visibility();
    document.addEventListener('visibilitychange', visibility);
    const check = () => {
      setReduced(motion.matches);
      if (motion.matches) setRequested(false);
    };
    setReduced(motion.matches);
    motion.addEventListener('change', check);
    const connection = (navigator as Navigator & {connection?: {saveData?: boolean}}).connection;
    // Avoid downloading extra scenes when a visitor scrolls past a section.
    let pending = 0;
    const observer = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) setStandby(false);
      const automatic = !connection?.saveData && placement !== 'launcher' && !motion.matches
        && renderingMode() === 'accelerated';
      if (entry.isIntersecting && !chat && !motion.matches) {
        setStandby(!connection?.saveData);
        setUnsupported(renderingMode() === 'unavailable');
      }
      clearTimeout(pending);
      // The player suspends rendering offscreen. Allow a short scroll reversal
      // without destroying and recreating its WebGL context.
      if (!entry.isIntersecting) pending = window.setTimeout(() => setLive(false), main ? 6500 : 1800);
      else if (!(automatic || requested)) setLive(false);
      else if (main || chat || requested) setLive(true);
      else pending = window.setTimeout(() => setLive(true), 350);
    });
    observer.observe(el);
    return () => {
      clearTimeout(pending);
      document.removeEventListener('visibilitychange', visibility);
      observer.disconnect();
      motion.removeEventListener('change', check);
    };
  }, [placement, requested, main, chat, reduced]);

  // A page trick can be requested before the model is ready or on a data-saving connection.
  useEffect(() => {
    if (!gesture || !cue) return;
    if (renderingMode() !== 'unavailable') setRequested(true);
    setStill(value => !value);
  }, [cue, gesture]);

  const mount = live && !failed && (!reduced || requested);
  const loop = standby && !background && !failed && !reduced && !still &&
    !matchMedia('(pointer:coarse)').matches && renderingMode() === 'software' && !live;
  // Only the software-rendered hero needs a full-size loop. Never race the
  // live GLB with an HD preview on hardware-accelerated devices.
  const hdLoop = main && loop;

  useEffect(() => {
    const changed = previousTheme.current !== theme;
    previousTheme.current = theme;
    if (!changed || !ready || !main) return;
    const player = (frame.current?.contentWindow as PlayerWindow | null)?.Fluffy;
    if (player) react(player, theme === 'light' ? 'Stretch' : 'Yawn');
  }, [theme, ready, main]);
  useEffect(() => {
    if (!mount) {
      setReady(false);
      return;
    }
    const el = frame.current;
    if (!el) return;
    if (!chat) el.bodyAsset = loadBody;
    const nav = navigator as Navigator & { deviceMemory?: number; connection?: { saveData?: boolean } };
    const lite = matchMedia('(pointer:coarse)').matches || nav.connection?.saveData ||
      (nav.deviceMemory ?? 8) <= 4 || renderingMode() === 'software';
    let win: PlayerWindow | null = null;
    let timer = 0;
    let lost = false;
    const fail = () => {
      clearTimeout(timer);
      setReady(false);
      setFailed(true);
    };
    const onLoss = (event: Event) => {
      event.preventDefault();
      lost = true;
      setReady(false);
      clearTimeout(timer);
      timer = window.setTimeout(fail, 8000);
    };
    const onRestore = () => {
      lost = false;
      reactWhenReady();
    };
    const reactWhenReady = () => {
      if (!win?.Fluffy || lost) return;
      clearTimeout(timer);
      const player = win.Fluffy;
      if (main) react(player, seasonalGesture() || 'Wave');
      else if (gesture) react(player, gesture);
      else if (mode === 'pro' || chat) react(player, greetings[placement]);
      if (think) react(player, 'Think');
      // Wait for the first rendered frame before removing the transparent poster.
      win.requestAnimationFrame(() => win?.requestAnimationFrame(() => { if (win && !lost) setReady(true); }));
    };
    const loaded = () => {
      win = el.contentWindow;
      if (!win || win.location.pathname.endsWith('review.html')) {
        setFailed(true);
        return;
      }
      win.addEventListener('webglcontextlost', onLoss, true);
      win.addEventListener('webglcontextrestored', onRestore, true);
      win.addEventListener('fluffy:failed', fail);
      if (win.Fluffy) reactWhenReady();
      else win.addEventListener('fluffy:ready', reactWhenReady, { once: true });
    };
    timer = window.setTimeout(() => setFailed(true), 55000);
    el.addEventListener('load', loaded);
    const params = new URLSearchParams({ embed: '1', mode });
    if (main) params.set('paws', '1');
    if (lite || (mode === 'hero' && placement !== 'about')) params.set('quality', 'lite');
    el.src = '/fluffy/index.html?v=7.3&' + params;
    return () => {
      clearTimeout(timer);
      delete el.bodyAsset;
      win?.removeEventListener('webglcontextlost', onLoss, true);
      win?.removeEventListener('webglcontextrestored', onRestore, true);
      win?.removeEventListener('fluffy:failed', fail);
      el.removeEventListener('load', loaded);
      win?.removeEventListener('fluffy:ready', reactWhenReady);
      win = null;
    };
  }, [mount, mode, placement, think, chat, gesture, main]);

  useEffect(() => {
    if (!ready) return;
    const win = frame.current?.contentWindow as PlayerWindow | null;
    const player = win?.Fluffy;
    if (!win || !player) return;
    const sparkle = (event: Event) => {
      if (!main || !['Cheer','Flip','HighFive','HighFiveR','Celebrate','Giggle'].includes((event as CustomEvent).detail)) return;
      const stars = host.current?.parentElement?.querySelectorAll('.sky-trail use');
      stars?.forEach((star, index) => {
        star.animate([{ opacity: 1 }, { opacity: .1 }, { opacity: 1 }], { duration: 500, delay: index * 110, iterations: 2 });
      });
    };
    win.addEventListener('fluffy:action', sparkle);
    const tags = main ? host.current?.parentElement?.querySelectorAll<HTMLElement>('.paw-link') : null;
    const positionTags = (event: Event) => {
      const points = (event as CustomEvent<{x: number; y: number}[]>).detail;
      tags?.forEach((tag, i) => {
        if (tag.matches(':hover, :focus-visible, :active')) return;
        const { x, y } = points[i];
        const height = Math.min(64, Math.max(37, y * 100 - 8));
        const inset = Math.max(0, Math.min(9, (i ? 1 - x : x) * 100 - 29));
        tag.style.setProperty('--paw-height', height.toFixed(1) + '%');
        tag.style.setProperty('--paw-edge', inset.toFixed(1) + '%');
      });
    };
    if (tags?.length) win.addEventListener('fluffy:paws', positionTags);
    const follow = (e: PointerEvent) => {
      if (e.pointerType !== 'mouse' || !frame.current) return;
      const rect = frame.current.getBoundingClientRect();
      if (chat || e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom) {
        win.dispatchEvent(new PointerEvent('pointermove', {
          clientX: e.clientX - rect.x, clientY: e.clientY - rect.y, pointerType: 'mouse',
        }));
      }
    };
    window.addEventListener('pointermove', follow, { passive: true });
    return () => {
      window.removeEventListener('pointermove', follow);
      win.removeEventListener('fluffy:action', sparkle);
      win.removeEventListener('fluffy:paws', positionTags);
      tags?.forEach(tag => {
        tag.style.removeProperty('--paw-edge');
        tag.style.removeProperty('--paw-height');
      });
    };
  }, [ready, chat, main]);

  useEffect(() => {
    if (!ready) return;
    const player = (frame.current?.contentWindow as PlayerWindow | null)?.Fluffy;
    if (!player) return;
    if (feedback) {
      const name = gestures[feedback];
      if (allow(name, performance.now())) react(player, player.clips.includes(name) ? name : 'Nod');
      return;
    }
    if (busy) { react(player, 'Think'); return; }
    if (placement === 'chat' && reply) {
      player.talk(Math.min(5, Math.max(1.4, reply.length * 0.04)));
    } else if (cue !== lastCue.current) {
      const action = gesture || (typeof cue === 'string' ? (placement === 'studio' ? cue : serviceActions[cue]) : main ? 'Cheer' : greetings[placement]);
      if (action && allow(action, performance.now())) react(player, action);
    }
    lastCue.current = cue;
  }, [cue, busy, reply, ready, placement, main, gesture, feedback, allow]);

  return (
    <span ref={host} data-fluffy={placement} data-ready={ready} data-response={feedback} className={'fluffy ' + className}
      onPointerEnter={event => { if (placement === 'launcher' && event.pointerType === 'mouse' && !reduced && renderingMode() === 'accelerated') { setFailed(false); setRequested(true); } }}>
      {!ready && <img className="fluffy-poster" src={loop ? '/fluffy/welcome.webp?v=7.3' : '/fluffy/poster-' + poster + '.webp?v=7.3'}
        srcSet={hdLoop ? '/fluffy/welcome.webp?v=7.3 520w, /fluffy/welcome-hd.webp?v=7.3 896w' : undefined}
        sizes={hdLoop ? '(max-width: 760px) 84vw, (max-width: 1120px) 45vw, 590px' : undefined}
        alt={chat ? '' : 'Fluffy, the Creatsify kitten'} decoding="async" loading={main || chat ? 'eager' : 'lazy'} fetchPriority={main ? 'high' : 'auto'} />}
      {mount && <iframe ref={frame} title={chat ? 'Fluffy, chat assistant' : 'Fluffy — drag to turn, tap to play, Enter to wave'}
        aria-hidden={chat} tabIndex={chat ? -1 : 0} style={{opacity: ready ? 1 : 0, pointerEvents: chat || !ready ? 'none' : 'auto'}} />}
      {!chat && !ready && <button type="button" className="fluffy-activate" aria-label={failed ? 'Retry Fluffy in 3D' : 'Play with Fluffy'}
        onClick={() => {
          if (renderingMode() !== 'unavailable') {
            setFailed(false);
            setRequested(true);
          }
          if (!main || unsupported || reduced) setStill(value => !value);
        }} />}
      {main && !unsupported && !ready && !reduced && <span className="fluffy-loading" role="status">
        {failed ? 'Retry 3D' : live ? 'Loading 3D…' : 'Tap Fluffy for 3D'}
      </span>}
    </span>
  );
}
