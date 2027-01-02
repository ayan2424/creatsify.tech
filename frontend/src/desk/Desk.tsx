'use client';
import { useEffect, useState, useCallback, useRef, type ComponentType } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import {
  type LucideIcon,
  FilePenLine,
  LayoutGrid,
  ChartSpline,
  Inbox as InboxIcon,
  Contact,
  Ticket,
  Notebook,
  Folder,
  Users,
  MessagesSquare,
  Smartphone,
  MessageCircle,
  PanelsTopLeft,
  BriefcaseBusiness,
  Boxes,
  PackageOpen,
  BookOpen,
  Star,
  Images,
  Search,
  ShieldCheck,
  UserRoundCog,
  History,
  Settings as SettingsIcon,
  Plug,
  Mail,
  Workflow,
  DatabaseBackup,
  Timer,
  Sun,
  Moon,
  PanelLeft,
  LogOut,
  Bell,
  ChevronDown,
  ArrowUpRight,
  X,
} from 'lucide-react';
import { api, DeskContext, type Session } from './client';
import { Modal, Skeleton, Failure, Empty, Toast, WorkspaceBoundary } from './Controls';
import Login from './Login';
import dynamic from 'next/dynamic';
const Operations = dynamic(() => import('./Operations'), { loading: () => <Skeleton /> });
const Cms = dynamic(() => import('./Cms'), { loading: () => <Skeleton /> });
const Inbox = dynamic(() => import('./Inbox'), { loading: () => <Skeleton /> });
const SEO = dynamic(() => import('./SEO'), { loading: () => <Skeleton /> });
const Settings = dynamic(() => import('./Settings'), { loading: () => <Skeleton /> });
const Security = dynamic(() => import('./Security'), { loading: () => <Skeleton /> });
const Table = dynamic(() => import('./DataTable'), { loading: () => <Skeleton /> });
const Growth = dynamic(() => import('./Growth'), { loading: () => <Skeleton /> });
import { ActionQueue } from './ActionQueue';
import Dashboard from './Dashboard';
import { StaffAssistant } from './StaffAssistant';
import { WorkspaceSearch } from './WorkspaceSearch';

type Item = [string, string, LucideIcon];
const groups: [string, Item[]][] = [
  [
    'Workspace',
    [
      ['overview', 'Overview', LayoutGrid],
      ['analytics', 'Analytics', ChartSpline],
      ['actions', 'Action queue', Notebook],
    ],
  ],
  [
    'CRM',
    [
      ['inquiries', 'Inquiries', InboxIcon],
      ['clients', 'Clients', Contact],
      ['tickets', 'Support tickets', Ticket],
      ['notes', 'Notes', Notebook],
    ],
  ],
  ['Delivery', [['agency-projects', 'Projects', Folder]]],
  [
    'Communication',
    [
      ['inbox', 'Unified inbox', InboxIcon],
      ['chat', 'Live chat', MessagesSquare],
      ['whatsapp', 'WhatsApp', MessageCircle],
      ['sms', 'SMS', Smartphone],
    ],
  ],
  [
    'CMS',
    [
      ['sections', 'Homepage', PanelsTopLeft],
      ['team', 'Team', Users],
      ['projects', 'Work & software', BriefcaseBusiness],
      ['services', 'Services', Boxes],
      ['packages', 'Packages', PackageOpen],
      ['posts', 'Blog', BookOpen],
      ['reviews', 'Reviews', Star],
      ['media', 'Media', Images],
      ['seo', 'SEO & PWA', Search],
    ],
  ],
  [
    'Marketing',
    [
      ['newsletter', 'Newsletter', Mail],
      ['automations', 'Automations', Workflow],
    ],
  ],
  [
    'Administration',
    [
      ['users', 'Users', Users],
      ['roles', 'Roles & access', UserRoundCog],
      ['audit-logs', 'Activity log', History],
      ['security', 'My security', ShieldCheck],
    ],
  ],
  [
    'System',
    [
      ['settings', 'Settings', SettingsIcon],
      ['integrations', 'Integrations', Plug],
      ['backups', 'Backup & restore', DatabaseBackup],
      ['jobs', 'Scheduled jobs', Timer],
    ],
  ],
];
const href = (id: string) =>
  '/admin' +
  (id === 'overview' ? '' : '/' + (['clients', 'tickets', 'notes'].includes(id) ? 'crm/' : '') + id);
const modules: Record<string, ComponentType<{ section: string }>> = {
  inquiries: Operations,
  clients: Operations,
  tickets: Operations,
  notes: Operations,
  'agency-projects': Operations,
  team: Cms,
  posts: Cms,
  reviews: Cms,
  media: Cms,
  projects: Cms,
  services: Cms,
  packages: Cms,
  sections: Cms,
  inbox: Inbox,
  chat: Inbox,
  whatsapp: Inbox,
  sms: Inbox,
  seo: () => <SEO />,
  settings: Settings,
  integrations: Settings,
  security: Security,
  roles: Security,
  users: Security,
  newsletter: Growth,
  automations: Growth,
  backups: Growth,
  jobs: Growth,
  actions: () => <ActionQueue />,
  overview: () => <Dashboard detail={false} />,
  analytics: () => <Dashboard detail />,
};

export default function Desk({ route }: { route: string[] }) {
  const [session, setSession] = useState<Session>(),
    [expired, expire] = useState(false),
    [loadingError, fail] = useState('');
  const [mobile, open] = useState(false),
    [mini, collapse] = useState(false),
    [theme, change] = useState('dark');
  const [folded, fold] = useState<string[]>([]);
  const [notice, toast] = useState(''),
    [dialog, ask] = useState<{ message: string; resolve: (v: boolean) => void }>();
  const [popup, pop] = useState(''),
    [alerts, notify] = useState<any[]>([]);
  const router = useRouter();
  const refresh = useCallback(async () => {
    fail('');
    try {
      setSession(await api<Session>('/session'));
    } catch (e) {
      fail((e as Error).message);
    }
  }, []);
  const user = session?.user;
  const can = (permission: string) => session?.permissions.includes(permission) ?? false;
  const allowed = (id: string) =>
    id === 'actions'
      ? !can('overview.view') && (can('chat.view') || can('agency-projects.view') || (can('clients.view') && can('billing.view')))
      : id === 'inbox'
      ? ['chat', 'sms', 'whatsapp', 'inquiries', 'tickets', 'agency-projects'].some((k) => can(k + '.view'))
      : id === 'security' || can(id + '.view');
  const items = groups.flatMap((g) => g[1]).filter(([id]) => allowed(id));
  const first = items[0]?.[0] || 'security';
  const section = (route[0] === 'crm' ? route[1] : route[0]) || 'overview';
  const active = items.find((i) => i[0] === section);
  const Page = modules[section];
  const groupName = groups.find(([, links]) => links.some(([id]) => id === section))?.[0];
  const nav = useRef<HTMLElement>(null);
  const [compact, setCompact] = useState(false);
  useEffect(() => {
    const viewport = matchMedia('(max-width:960px)');
    const resize = () => setCompact(viewport.matches);
    resize();
    viewport.addEventListener('change', resize);
    return () => viewport.removeEventListener('change', resize);
  }, []);
  useEffect(() => {
    if (!user || (compact && !mobile)) return;
    const link = nav.current?.querySelector<HTMLElement>('a[aria-current="page"]');
    const list = link?.closest('nav');
    if (!link || !list) return;
    const bounds = list.getBoundingClientRect();
    const item = link.getBoundingClientRect();
    if (item.bottom > bounds.bottom || item.top < bounds.top)
      list.scrollTop += item.top - bounds.top - list.clientHeight / 2;
  }, [section, compact, mobile, user, mini]);
  const toggle = useRef<HTMLButtonElement>(null);
  useEffect(() => {
    if (!mobile || !user) return;
    const desktop = matchMedia('(min-width:961px)');
    const close = () => open(false);
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    nav.current?.querySelector<HTMLElement>('.on-small')?.focus();
    desktop.addEventListener('change', close);
    return () => {
      desktop.removeEventListener('change', close);
      document.body.style.overflow = overflow;
      toggle.current?.focus({ preventScroll: true });
    };
  }, [mobile, user]);
  useEffect(() => {
    change(document.documentElement.dataset.theme || 'dark');
    try {
      collapse(localStorage.getItem('studio-mini') === 'true');
      fold(JSON.parse(localStorage.getItem('studio-folded') || '[]'));
    } catch {}
    refresh();
    function stale() {
      open(false);
      expire(true);
      setSession(undefined);
      refresh();
      pop('');
      ask((d) => {
        d?.resolve(false);
        return undefined;
      });
    }
    function keys(e: KeyboardEvent) {
      if (e.key === 'Escape') open(false);
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (!document.querySelector('dialog[open]')) {
          open(false);
          pop('search');
        }
      }
    }
    window.addEventListener('desk-expired', stale);
    window.addEventListener('keydown', keys);
    return () => {
      window.removeEventListener('desk-expired', stale);
      window.removeEventListener('keydown', keys);
    };
  }, [refresh]);
  useEffect(() => {
    if (user && (section === 'login' || (section === 'overview' && !active))) router.replace(href(first));
  }, [user, section, active, first, router]);
  useEffect(() => {
    if (!user) return;
    let touched = true;
    let lastCheck = Date.now();
    const interact = (event: Event) => {
      if (event.isTrusted) touched = true;
    };
    const events = ['pointerdown', 'keydown', 'wheel', 'touchmove'];
    for (const name of events) window.addEventListener(name, interact, { passive: true });
    const timer = setInterval(() => {
      if (!touched && Date.now() - lastCheck < 1800000) return;
      const path = touched ? '/session?activity=1' : '/session';
      if (touched) lastCheck = Date.now();
      touched = false;
      api<Session>(path)
        .then((next) => {
          if (next.user?.id !== user.id) window.dispatchEvent(new Event('desk-expired'));
        })
        .catch(() => {
          if (path.includes('?')) touched = true;
        });
    }, 60000);
    return () => {
      clearInterval(timer);
      for (const name of events) window.removeEventListener(name, interact);
    };
  }, [user]);
  useEffect(() => {
    if (!notice) return;
    const t = setTimeout(() => toast(''), 4000);
    return () => clearTimeout(t);
  }, [notice]);
  useEffect(() => {
    if (!user || !session?.permissions.includes('overview.view')) return;
    let live = true;
    const update = () => {
      if (!document.hidden)
        api('/notifications')
          .then((x) => {
            if (live) notify(x.items);
          })
          .catch(() => {});
    };
    update();
    const t = setInterval(update, 60000);
    return () => {
      live = false;
      clearInterval(t);
    };
  }, [session, user]);
  if (loadingError)
    return (
      <main className="desk-login">
        <Failure message={loadingError} retry={refresh} />
      </main>
    );
  if (!session)
    return (
      <main className="desk-login">
        <Skeleton />
      </main>
    );
  if (!user)
    return (
      <Login
        expired={expired}
        signedIn={(data) => {
          setSession(data);
          expire(false);
        }}
      />
    );
  const confirm = (message: string) => new Promise<boolean>((resolve) => ask({ message, resolve }));
  const decide = (ok: boolean) => {
    dialog?.resolve(ok);
    ask(undefined);
  };
  function toggleTheme() {
    const next = theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    change(next);
    localStorage.setItem('creatsify-admin-theme', next);
  }
  return (
    <DeskContext.Provider value={{ user, can, toast, confirm, refresh }}>
      <div className={'studio-desk' + (mini ? ' mini' : '') + (mobile ? ' drawer-open' : '')}>
        {mobile && (
          <button
            className="desk-shade"
            tabIndex={-1}
            aria-label="Dismiss navigation"
            onClick={() => open(false)}
          />
        )}
        <aside
          id="desk-navigation"
          aria-label="Workspace"
          role={mobile ? 'dialog' : undefined}
          aria-modal={mobile || undefined}
          className="desk-side"
          ref={nav}
        >
          <div className="brand-row">
            <Link href={href(first)}>
              {mini && !compact ? (
                <img alt="Creatsify" src="/assets/brand/creatsify-icon.svg" />
              ) : (
                <>
                  <img className="brand-night" alt="Creatsify" src="/assets/brand/creatsify-logo-dark.svg" />
                  <img className="brand-day" alt="Creatsify" src="/assets/brand/creatsify-logo-light.svg" />
                </>
              )}
            </Link>
            <button className="icon-btn on-small" aria-label="Close menu" onClick={() => open(false)}>
              <X />
            </button>
          </div>
          <nav>
            {groups.map(([group, links]) => {
              const entries = links.filter(([id]) => allowed(id));
              if (!entries.length) return null;
              const closed = folded.includes(group) && (!mini || mobile);
              return (
                <div className="desk-group" key={group}>
                  <button
                    aria-expanded={!closed}
                    onClick={() => {
                      const next = closed ? folded.filter((g) => g !== group) : [...folded, group];
                      fold(next);
                      localStorage.setItem('studio-folded', JSON.stringify(next));
                    }}
                  >
                    {group}
                    <ChevronDown size={13} />
                  </button>
                  {!closed &&
                    entries.map(([id, name, Icon]) => (
                      <Link
                        aria-label={name}
                        title={name}
                        key={id}
                        href={href(id)}
                        prefetch={false}
                        aria-current={section === id ? 'page' : undefined}
                        onClick={() => open(false)}
                      >
                        <Icon />
                        <span>{name}</span>
                      </Link>
                    ))}
                </div>
              );
            })}
          </nav>
          <div className="desk-profile">
            <Link href="/admin/security" title="My security">
              <b>{user.name.slice(0, 1)}</b>
              <span>
                {user.name}
                <small>{user.role.replaceAll('_', ' ')}</small>
              </span>
            </Link>
            <button
              className="icon-btn"
              title="Sign out"
              aria-label="Sign out"
              onClick={async () => {
                if (await confirm('Sign out of Creatsify Studio?'))
                  try {
                    await api('/logout', {});
                    location.replace('/admin/login');
                  } catch (e) {
                    toast((e as Error).message);
                  }
              }}
            >
              <LogOut />
            </button>
          </div>
        </aside>
        <div className="desk-stage" inert={mobile}>
          <header className="desk-bar">
            <button
              className="icon-btn"
              ref={toggle}
              aria-controls="desk-navigation"
              aria-expanded={compact ? mobile : !mini}
              aria-label="Toggle navigation"
              data-tip
              onClick={() => {
                if (matchMedia('(max-width:960px)').matches) open(!mobile);
                else {
                  collapse(!mini);
                  localStorage.setItem('studio-mini', String(!mini));
                }
              }}
            >
              <PanelLeft />
            </button>
            <Link className="mobile-home" href={href(first)} aria-label="Workspace home">
              <img width="26" height="26" alt="" src="/assets/brand/creatsify-icon.svg" />
            </Link>
            <div className="desk-location">
              <span>{groupName}</span>
              <b>{active?.[1] || 'Studio desk'}</b>
            </div>
            <button className="desk-search" aria-label="Search workspace" onClick={() => pop('search')}>
              <Search />
              <span>Search workspace</span>
              <kbd>Ctrl K</kbd>
            </button>
            {['inquiries', 'tickets', 'agency-projects', 'notes', 'posts', 'analytics', 'clients'].some(
              (key) => can(key + '.view'),
            ) && (
              <button
                className="icon-btn"
                data-tip
                aria-label="Staff assistant"
                onClick={() => pop('assistant')}
              >
                <FilePenLine />
              </button>
            )}
            <button className="icon-btn" data-tip aria-label="Switch theme" onClick={toggleTheme}>
              {theme === 'dark' ? <Sun /> : <Moon />}
            </button>
            {can('overview.view') && (
              <button
                className="icon-btn"
                data-tip
                aria-label="Notifications"
                onClick={() => pop('notifications')}
              >
                <Bell />
                {alerts.length > 0 && <i />}
              </button>
            )}
            <a className="view-site" href="/" target="_blank" rel="noopener">
              View site <ArrowUpRight size={16} />
            </a>
          </header>
          <main key={section} className="admin-main" data-module={section}>
            {active && ['inbox', 'sms', 'chat', 'whatsapp', 'roles', 'users', 'security'].includes(section) && (
              <h1 className="module-title">{active[1]}</h1>
            )}
            <WorkspaceBoundary>
              {section === 'login' ? (
                <Skeleton />
              ) : !active ? (
                <section className="panel">
                  <h2>This page is unavailable</h2>
                  <Link href={href(first)}>Return to workspace</Link>
                </section>
              ) : Page ? (
                <Page section={section} />
              ) : (
                <div className="stack">
                  <h1>{active[1]}</h1>
                  <Table section={section} />
                </div>
              )}
            </WorkspaceBoundary>
          </main>
        </div>
        {notice && <Toast message={notice} dismiss={() => toast('')} />}
        {dialog && (
          <Modal title="Confirm action" close={() => decide(false)}>
            <p>{dialog.message}</p>
            <div className="row">
              <button className="btn" onClick={() => decide(false)}>
                Cancel
              </button>
              <button className="btn primary" onClick={() => decide(true)}>
                Confirm
              </button>
            </div>
          </Modal>
        )}
        {popup === 'assistant' && <StaffAssistant close={() => pop('')} />}
        {popup === 'search' && (
          <WorkspaceSearch
            pages={items.map(([id, label, Icon]) => ({ label, Icon, href: href(id) }))}
            close={() => pop('')}
          />
        )}
        {popup === 'notifications' && (
          <Modal drawer title="Team notifications" close={() => pop('')}>
            <div className="stack">
              {alerts.map((a) => (
                <div key={a.id}>
                  <b>{a.title}</b>
                  <p>{a.message}</p>
                </div>
              ))}
              {alerts.length ? (
                <button
                  className="btn"
                  onClick={() =>
                    api('/notifications/read', {})
                      .then(() => notify([]))
                      .catch((e) => toast(e.message))
                  }
                >
                  Mark all as read
                </button>
              ) : (
                <Empty>You’re up to date.</Empty>
              )}
            </div>
          </Modal>
        )}
      </div>
    </DeskContext.Provider>
  );
}
