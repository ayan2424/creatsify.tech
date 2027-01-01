'use client';

import { SavedReplies, MessageBody } from './MessageTools';
import { Paperclip, Reply } from 'lucide-react';
import { Handoff } from './Handoff';
import smsEstimate from './sms';
import Link from 'next/link';
import { useEffect, useRef, useState } from 'react';
import {
  Check,
  CheckCheck,
  ChevronLeft,
  ChevronRight,
  ExternalLink,
  MessagesSquare,
  Plus,
  Search,
  Send,
} from 'lucide-react';
import { api, useDesk, DeskError } from './client';
import { Skeleton, Modal } from './Controls';
import styles from './Inbox.module.css';

type Thread = {
  priority?: string;
  tags?: string;
  thread: string;
  title: string;
  preview: string;
  unread: number;
  stamp: string;
  label: string;
  waiting_since: string | null;
};
type Message = {
  id: number;
  sender: string;
  label: string;
  message: string;
  created_at: string;
  status?: string;
};
type Meta = {
  files?: { id: number; name: string }[];
  upload?: boolean;
  contact?: string;
  status?: string;
  title: string;
  owner?: string;
  ownerId?: number;
  state?: string;
  rating?: number;
  agents?: { id: number; name: string }[];
  ai?: boolean;
  blocked?: boolean;
  windowOpen?: boolean;
};
type Feed = { messages: Message[]; meta: Meta; more: boolean };
type Threads = { threads: Thread[]; more: boolean; ready: boolean; templates?: string[] };
const channelName: Record<string, string> = {
  chat: 'Live chat',
  whatsapp: 'WhatsApp',
  sms: 'SMS',
  email: 'Email',
  portal: 'Portal',
  tickets: 'Tickets',
};
const labels: Record<string, string> = {
  assistant: 'Fluffy',
  waiting: 'Waiting',
  assigned: 'Assigned',
  closed: 'Resolved',
};
const snippets: Record<string, string> = {
  Welcome: 'Assalam-o-Alaikum! Thanks for reaching out to Creatsify. What would you like to build?',
  'Discovery call':
    'Could we schedule a 15-minute call to discuss your project? Which day works best for you?',
  'Software demo':
    'Here is our software catalog. Let me know which product you would like to see in action. https://creatsify.tech/software',
  'Quote sent': 'Your estimate is in your inbox. Let us know if you have any questions.',
  'Inquiry received':
    'Thanks for reaching out to Creatsify. We received your brief and will follow up with the next steps.',
  'Review request':
    'Your project is ready for review. Please reply with a convenient time for a walkthrough.',
};
function newRequestId() {
  return Array.from(crypto.getRandomValues(new Uint8Array(16)), (v) => v.toString(16).padStart(2, '0')).join(
    '',
  );
}

function dayLabel(stamp: string) {
  const date = new Date(stamp.slice(0, 10) + 'T12:00:00');
  return date.toDateString() === new Date().toDateString()
    ? 'Today'
    : date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
}

function merge(messages: Message[], incoming: Message[]) {
  const index = new Map(messages.map((m) => [m.id, m]));
  incoming.forEach((m) => index.set(m.id, m));
  return [...index.values()].sort((a, b) => a.id - b.id);
}

export default function Inbox({ section }: { section: string }) {
  const { can } = useDesk();
  const channels = Object.keys(channelName).filter((c) => can((modules[c] || c) + '.view'));
  const [query, change] = useState(() => location.search);
  useEffect(() => {
    const sync = () => change(location.search);
    window.addEventListener('popstate', sync);
    return () => window.removeEventListener('popstate', sync);
  }, []);
  const chosen = new URLSearchParams(query).get('channel') || '';
  const current = section === 'inbox' ? (channels.includes(chosen) ? chosen : channels[0]) : section;
  return (
    <div className="stack">
      <nav className={styles.channels} aria-label="Inbox channels">
        {channels.map((c) => (
          <Link
            key={c}
            href={'/admin/inbox?channel=' + c}
            onClick={(e) => {
              if (section === 'inbox' && !e.metaKey && !e.ctrlKey) {
                e.preventDefault();
                window.history.pushState(null, '', '/admin/inbox?channel=' + c);
                change(location.search);
              }
            }}
            aria-current={current === c ? 'page' : undefined}
          >
            {channelName[c]}
          </Link>
        ))}
      </nav>
      <InboxView key={current} section={current} />
    </div>
  );
}

const modules: Record<string, string> = { email: 'inquiries', portal: 'agency-projects', tickets: 'tickets' };
const targets: Record<string, string> = {
  email: 'inquiries',
  portal: 'agency-projects',
  tickets: 'crm/tickets',
};
function InboxView({ section }: { section: string }) {
  const { can } = useDesk();
  const chat = section === 'chat';
  const params = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search);
  const key = chat ? 'session_id' : modules[section] ? 'thread' : 'phone';
  const [selected, choose] = useState<string | null>(
    params.has(key) ? (params.get(key) || '').replace(/\D/g, '') : null,
  );
  const [archived, archive] = useState(false);
  const [closed, setClosed] = useState(chat && params.get('view') === 'closed');
  const [page, setPage] = useState(1);
  const [q, setQ] = useState('');
  const [result, setResult] = useState<Threads>();
  const [error, setError] = useState('');
  const [list, showList] = useState(!params.has(key) && matchMedia('(max-width:760px)').matches);
  useEffect(() => {
    function restore() {
      const p = new URLSearchParams(location.search);
      choose(p.has(key) ? (p.get(key) || '').replace(/\D/g, '') : null);
      setClosed(chat && p.get('view') === 'closed');
      showList(!p.has(key) && matchMedia('(max-width:760px)').matches);
    }
    window.addEventListener('popstate', restore);
    return () => window.removeEventListener('popstate', restore);
  }, [key, chat]);
  useEffect(() => {
    const desktop = window.matchMedia('(min-width:761px)');
    const reset = () => {
      showList(!desktop.matches && !new URLSearchParams(location.search).has(key));
    };
    desktop.addEventListener('change', reset);
    return () => desktop.removeEventListener('change', reset);
  }, [key]);
  const [version, refresh] = useState(0);
  function open(id: string | null, history = closed) {
    const url = new URL(location.href);
    if (id === null) url.searchParams.delete(key);
    else url.searchParams.set(key, id);
    if (history) url.searchParams.set('view', 'closed');
    else url.searchParams.delete('view');
    url.searchParams.delete('msg');
    if (url.href !== location.href) window.history.pushState(null, '', url);
    choose(id);
    showList(id === null && matchMedia('(max-width:760px)').matches);
  }
  function switchView(history: boolean) {
    open(null, history);
    setClosed(history);
    setQ('');
    setPage(1);
    setResult(undefined);
  }
  useEffect(() => {
    let active = true,
      busy = false;
    async function sync() {
      if (busy || document.hidden) return;
      busy = true;
      try {
        const data = await api<Threads>(
          '/inbox/' +
            section +
            '?' +
            new URLSearchParams({
              archive: archived ? '1' : '0',
              page: String(page),
              view: closed ? 'closed' : 'open',
              q,
            }),
        );
        if (!active) return;
        setResult(data);
        setError('');
        if (!q) choose((old) => old ?? data.threads[0]?.thread ?? null);
      } catch (e) {
        if (active) setError((e as Error).message);
      } finally {
        busy = false;
      }
    }
    const wait = setTimeout(sync, q ? 240 : 0);
    const timer = setInterval(sync, chat ? 8000 : 18000);
    document.addEventListener('visibilitychange', sync);
    return () => {
      active = false;
      clearInterval(timer);
      clearTimeout(wait);
      document.removeEventListener('visibilitychange', sync);
    };
  }, [q, page, closed, version, section, chat, archived]);
  return (
    <div className="stack">
      <div className={'row ' + styles.threadActions}>
        <button
          className="btn"
          aria-pressed={archived}
          onClick={() => {
            archive(!archived);
            switchView(closed);
          }}
        >
          {archived ? 'Return to inbox' : 'Archived'}
        </button>
        <button className={'btn ' + styles.threads} onClick={() => open(null)} hidden={list}>
          <ChevronLeft size={16} /> Back to threads
        </button>
        {chat
          ? [false, true].map((history) => (
              <button
                key={String(history)}
                className={'btn ' + (closed === history ? 'primary' : '')}
                aria-pressed={closed === history}
                onClick={() => switchView(history)}
              >
                {history ? 'Resolved' : 'Open'}
              </button>
            ))
          : !modules[section] &&
            can(section + '.send') && (
              <button className="btn primary" onClick={() => open('')}>
                <Plus size={16} />
                New message
              </button>
            )}
      </div>
      {error && <p role="alert">{error}</p>}
      <div className={styles.desk} data-list={list}>
        <aside className={'panel ' + styles.list}>
          <div className={styles.search}>
            <Search size={17} />
            <input
              type="search"
              className="field"
              placeholder="Search conversations"
              aria-label="Search conversations"
              value={q}
              onChange={(e) => {
                setQ(e.target.value);
                setPage(1);
              }}
            />
          </div>
          <div className={styles.entries}>
            {!result ? (
              <Skeleton />
            ) : !result.threads.length ? (
              <p>{q ? 'No matching conversations.' : 'No messages here yet.'}</p>
            ) : (
              result.threads.map((t) => (
                <button
                  key={t.thread}
                  className={styles.thread}
                  aria-current={t.thread === selected ? 'page' : undefined}
                  onClick={() => open(t.thread)}
                >
                  <strong>{t.title}</strong>
                  <span>{t.preview}</span>
                  <small>
                    {t.priority && t.priority !== 'normal' ? t.priority + ' · ' : ''}
                    {labels[t.label] || t.label} · {dayLabel(t.stamp)} {t.stamp.slice(11, 16)}
                    {Number(t.unread) > 0 ? ' · ' + t.unread + ' unread' : ''}
                  </small>
                </button>
              ))
            )}
          </div>
          {(page > 1 || result?.more) && (
            <div className="row spread">
              <button
                className="icon-btn"
                aria-label="Previous threads"
                disabled={page === 1}
                onClick={() => setPage(page - 1)}
              >
                <ChevronLeft />
              </button>
              <small>Page {page}</small>
              <button
                className="icon-btn"
                aria-label="Next threads"
                disabled={!result?.more}
                onClick={() => setPage(page + 1)}
              >
                <ChevronRight />
              </button>
            </div>
          )}
        </aside>
        {!result ? (
          <Skeleton />
        ) : (chat || modules[section]) && !selected ? (
          <div className={'panel ' + styles.empty}>
            <MessagesSquare />
            <h2>Inbox clear</h2>
            <p>Select a thread to read its messages.</p>
          </div>
        ) : (
          <Conversation
            key={section + (selected || 'new') + String(closed)}
            thread={selected || ''}
            channel={section}
            ready={result.ready}
            templates={result.templates || []}
            hidden={list}
            prefill={params.get('msg') || ''}
            reload={() => refresh((v) => v + 1)}
            open={open}
          />
        )}
      </div>
    </div>
  );
}

type ConversationProps = {
  thread: string;
  channel: string;
  ready: boolean;
  templates: string[];
  hidden: boolean;
  prefill: string;
  reload: () => void;
  open: (id: string | null) => void;
};
function Conversation({
  thread,
  channel,
  templates,
  ready,
  hidden,
  prefill,
  reload,
  open,
}: ConversationProps) {
  const { user, can, confirm, toast } = useDesk();
  const base = '/inbox/' + channel;
  const chat = channel === 'chat',
    wa = channel === 'whatsapp';
  const [feed, render] = useState<Feed>();
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false),
    [syncError, setSyncError] = useState('');
  const [phone, setPhone] = useState('');
  const [rev, update] = useState(0);
  const [older, loading] = useState(false);
  const [attachment, attach] = useState<File>();
  const picker = useRef<HTMLInputElement>(null);
  const [details, showDetails] = useState(false);
  const draftKey = 'desk.' + channel + '.' + user.id + '.' + thread;
  const positionKey = draftKey + '.scroll';
  const restored = useRef(false);
  const requestId = useRef('');
  const [text, setText] = useState(() => {
    if (thread)
      try {
        const saved = JSON.parse(sessionStorage.getItem(draftKey) || 'null');
        if (saved?.message) {
          requestId.current = saved.request_id;
          return String(saved.message);
        }
      } catch {}
    return prefill;
  });
  const log = useRef<HTMLDivElement>(null),
    field = useRef<HTMLTextAreaElement>(null);
  const stick = useRef(true),
    read = useRef(0);
  const length = modules[channel] ? 3000 : chat ? 2000 : wa ? 4096 : 1600;
  const meta = feed?.meta,
    mine = meta?.ownerId === user.id;
  const [template, setTemplate] = useState('');
  const needsTemplate = wa && !meta?.windowOpen;
  const valid =
    ready &&
    (!needsTemplate || template) &&
    (template || (text.trim() && text.length <= length)) &&
    (thread || phone.trim());
  const canReply =
    can((modules[channel] || channel) + (channel === 'portal' ? '.edit' : '.send')) &&
    (!chat || (mine && meta?.state !== 'closed')) &&
    !meta?.blocked;
  const latest = feed?.messages.at(-1)?.id || 0;
  const history = base + '/messages?thread=' + encodeURIComponent(thread);
  const sms = smsEstimate(text.trim());
  function write(value: string) {
    setText(value);
    requestId.current = newRequestId();
    if (thread) {
      try {
        if (value)
          sessionStorage.setItem(draftKey, JSON.stringify({ message: value, request_id: requestId.current }));
        else sessionStorage.removeItem(draftKey);
      } catch {}
    }
  }
  useEffect(() => {
    if (!thread || hidden) return;
    let active = true,
      loading = false;
    async function poll() {
      if (loading || document.hidden) return;
      loading = true;
      try {
        const data = await api<Feed>(history);
        if (!active) return;
        render((prev) => {
          if (!prev) return data;
          // A larger gap after a suspended tab needs a fresh contiguous page.
          if (
            data.more &&
            prev.messages.at(-1)?.id !== data.messages.at(-1)?.id &&
            !prev.messages.some((m) => m.id === data.messages[0]?.id)
          )
            return data;
          return { ...data, messages: merge(prev.messages, data.messages), more: prev.more };
        });
        setSyncError('');
      } catch (e) {
        if (!active) return;
        if (e instanceof DeskError && [401, 403, 404].includes(e.status)) render(undefined);
        setSyncError((e as Error).message);
      } finally {
        loading = false;
      }
    }
    poll();
    const timer = setInterval(poll, chat ? 4500 : 15000);
    document.addEventListener('visibilitychange', poll);
    return () => {
      active = false;
      clearInterval(timer);
      document.removeEventListener('visibilitychange', poll);
    };
  }, [thread, history, rev, hidden, chat]);
  useEffect(() => {
    if (!mine || hidden || !latest || latest <= read.current || document.hidden) return;
    read.current = latest;
    api(base + '/action', { session_id: thread, action: 'read', last_id: latest }).catch(() => {
      read.current = 0;
    });
  }, [thread, base, mine, latest, hidden]);
  useEffect(() => {
    const el = log.current;
    if (!el) return;
    const pin = () => {
      if (stick.current && el.clientHeight) el.scrollTop = el.scrollHeight;
    };
    if (!restored.current && el.clientHeight) {
      restored.current = true;
      try {
        const saved = sessionStorage.getItem(positionKey);
        if (saved !== null) {
          stick.current = false;
          el.scrollTop = Number(saved);
        }
      } catch {}
    }
    pin();
    let w = el.clientWidth,
      h = el.clientHeight;
    const scroll = () => {
      if (h && w === el.clientWidth && h === el.clientHeight) {
        stick.current = el.scrollHeight - h - el.scrollTop < 48;
        if (!hidden && el.clientHeight)
          try {
            if (stick.current) sessionStorage.removeItem(positionKey);
            else sessionStorage.setItem(positionKey, String(el.scrollTop));
          } catch {}
      }
    };
    const observer = new ResizeObserver(() => {
      w = el.clientWidth;
      h = el.clientHeight;
      pin();
    });
    observer.observe(el);
    el.addEventListener('scroll', scroll, { passive: true });
    return () => {
      observer.disconnect();
      el.removeEventListener('scroll', scroll);
    };
  }, [latest, hidden]);
  useEffect(() => {
    const el = field.current;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = Math.min(118, el.scrollHeight + 2) + 'px';
  }, [text, canReply, hidden]);
  async function previous() {
    const el = log.current;
    if (!el || !feed?.more || older) return;
    loading(true);
    try {
      const data = await api<Feed>(history + '&before=' + feed.messages[0].id);
      const offset = el.scrollHeight - el.scrollTop;
      render((prev) =>
        prev ? { ...prev, messages: merge(data.messages, prev.messages), more: data.more } : data,
      );
      requestAnimationFrame(() => {
        el.scrollTop = el.scrollHeight - offset;
      });
    } catch (e) {
      setError((e as Error).message);
    } finally {
      loading(false);
    }
  }
  async function perform(action: string, extra: Record<string, unknown> = {}) {
    if (busy) return;
    if (action === 'close' && !(await confirm('Resolve this conversation?'))) return;
    if (action === 'draft' && text.trim() && !(await confirm('Replace your current draft?'))) return;
    if (action === 'assign' && !(await confirm('Assign this chat to the selected teammate?'))) return;
    setBusy(true);
    setError('');
    try {
      const sending = action === 'send';
      if (sending && !requestId.current) requestId.current = newRequestId();
      const body = sending
        ? { message: template ? '' : text, template, phone: thread || phone, request_id: requestId.current }
        : { action, last_id: latest, ...extra };
      const payload = { ...body, session_id: thread };
      let upload: FormData | undefined;
      if (sending && attachment) {
        upload = new FormData();
        for (const [name, value] of Object.entries(payload)) upload.set(name, String(value));
        upload.set('upload', attachment);
      }
      const response = await api(base + (sending ? '/send' : '/action'), upload || payload);
      if (action === 'draft') {
        write(response.text);
        toast(response.label + ' · Review before sending');
        return;
      }
      if (sending) {
        if (!template) write('');
        else {
          setTemplate('');
          requestId.current = '';
        }
        attach(undefined);
        if (picker.current) picker.current.value = '';
        stick.current = true;
        if (!chat) toast('Submitted. Check the thread for delivery status.');
        if (!thread) open(phone.replace(/\D/g, '').replace(/^00/, ''));
      }
      if (['close', 'release', 'assign'].includes(action)) open(null);
      update((v) => v + 1);
      reload();
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  if (thread && !feed)
    return <div className="panel">{syncError ? <p role="alert">{syncError}</p> : <Skeleton />}</div>;
  const info = (
    <div className={'stack ' + styles.info}>
      <h3>Conversation details</h3>
      <strong>{meta?.title || 'New message'}</strong>
      <small>
        {channelName[channel]} · {meta?.status || meta?.state || (ready ? 'Configured' : 'Setup required')}
      </small>
      {meta?.files?.map((file) => (
        <a key={file.id} download href={'/api/v1/admin/portal-slots?file=' + file.id}>
          <Paperclip size={14} /> {file.name}
        </a>
      ))}
      {meta?.contact && <span>{meta.contact}</span>}
      {meta?.owner && <p>Owner · {meta.owner}</p>}
      {targets[channel] && (
        <Link className="btn" href={'/admin/' + targets[channel] + '/' + thread}>
          Open record <ExternalLink size={14} />
        </Link>
      )}
      {thread && (
        <Handoff
          key={thread}
          channel={channel}
          thread={thread}
          owner={meta?.ownerId}
          reload={() => {
            reload();
            update((v) => v + 1);
          }}
        />
      )}
      {!!feed?.messages.length && <small>Last message · {feed.messages.at(-1)?.created_at}</small>}
    </div>
  );
  return (
    <>
      <section className={'panel ' + styles.pane} data-channel={channel}>
        <header className="row spread">
          <div>
            <h2>{meta?.title || 'New message'}</h2>
            <small>
              {chat
                ? [
                    labels[meta?.state || ''],
                    meta?.owner,
                    meta?.rating ? 'Private rating ' + meta.rating + '/5' : '',
                  ]
                    .filter(Boolean)
                    .join(' · ')
                : channelName[channel]}
            </small>
          </div>
          <button className={'btn ' + styles.detailsButton} onClick={() => showDetails(true)}>
            Details
          </button>
          {wa && thread && (
            <a className="btn" href={'https://wa.me/' + thread} target="_blank" rel="noopener noreferrer">
              Open WhatsApp <ExternalLink size={15} />
            </a>
          )}
          {chat && meta?.state !== 'closed' && (
            <div className="row">
              {can('chat.assign') && !meta?.ownerId && (
                <button disabled={busy} className="btn primary" onClick={() => perform('claim')}>
                  Take chat
                </button>
              )}
              {meta?.agents?.some((a) => a.id !== user.id) && (
                <select
                  value=""
                  aria-label="Assign to teammate"
                  className="field"
                  disabled={busy}
                  onChange={(e) => perform('assign', { owner: Number(e.target.value) })}
                >
                  <option disabled value="">
                    Assign
                  </option>
                  {meta.agents
                    .filter((a) => a.id !== user.id)
                    .map((a) => (
                      <option key={a.id} value={a.id}>
                        {a.name}
                      </option>
                    ))}
                </select>
              )}
              {can('chat.assign') && !!meta?.ownerId && (mine || user.role === 'super_admin') && (
                <button disabled={busy} className="btn" onClick={() => perform('release')}>
                  Release
                </button>
              )}
              {mine && can('chat.edit') && (
                <button disabled={busy} className="btn" onClick={() => perform('close')}>
                  Resolve
                </button>
              )}
            </div>
          )}
        </header>
        {!ready && (
          <p className={styles.banner}>
            {channel === 'email'
              ? 'Email disconnected. Check SMTP settings.'
              : 'Sending unavailable. Check sender setup and PHP cURL.'}{' '}
            {can('settings.view') && <Link href={'/admin/settings?tab=' + channel}>Settings</Link>}
          </p>
        )}
        <div className={styles.log} role="log" aria-label="Messages" tabIndex={0} ref={log}>
          {feed?.more && (
            <button className="btn" disabled={older} onClick={previous}>
              Earlier messages
            </button>
          )}
          {!feed?.messages.length && (
            <div className={styles.empty}>
              <MessagesSquare />
              <h3>Start a conversation</h3>
            </div>
          )}
          {feed?.messages.map((m, i) => {
            const day = m.created_at.slice(0, 10),
              out = m.sender === 'admin',
              status = m.status || '';
            const warning = [
              'failed',
              'undelivered',
              'credentials_missing',
              'unknown',
              'uncertain',
              'canceled',
            ].includes(status);
            return (
              <div key={m.id}>
                {day !== feed.messages[i - 1]?.created_at.slice(0, 10) && (
                  <time className={styles.day} dateTime={day}>
                    {dayLabel(day)}
                  </time>
                )}
                <article data-out={out}>
                  <MessageBody text={m.message} />
                  <small className={warning ? styles.warning : undefined}>
                    <span>
                      {m.label} ·{' '}
                      <time dateTime={m.created_at.replace(' ', 'T')} title={m.created_at}>
                        {m.created_at.slice(11, 16)}
                      </time>
                    </span>
                    {canReply && (
                      <button
                        type="button"
                        className={styles.quote}
                        aria-label={'Quote message ' + m.id}
                        disabled={busy}
                        onClick={() => {
                          const next = '> ' + m.message.replace(/\s+/g, ' ').slice(0, 130) + '\n' + text;
                          if (next.length > length)
                            return setError('Shorten the draft to include this quote.');
                          write(next);
                          field.current?.focus();
                        }}
                      >
                        <Reply size={15} />
                      </button>
                    )}
                    {out &&
                      (status === 'read' || status === 'delivered' ? (
                        <CheckCheck size={16} className={status === 'read' ? styles.read : undefined} />
                      ) : status === 'sent' ? (
                        <Check size={16} />
                      ) : null)}
                  </small>
                </article>
              </div>
            );
          })}
        </div>
        {(syncError || error) && (
          <p role="alert" className={styles.banner}>
            {syncError || error}
          </p>
        )}
        {meta?.blocked && (
          <p className={styles.banner}>
            {channel === 'tickets'
              ? 'Reopen this ticket to reply.'
              : 'This recipient opted out. They can text START to resume.'}
          </p>
        )}
        {canReply && (
          <form
            noValidate
            onSubmit={(e) => {
              e.preventDefault();
              if (valid) perform('send');
            }}
          >
            {wa && (
              <small>
                {needsTemplate
                  ? 'Approved template required outside the 24-hour window.'
                  : '24-hour reply window open.'}
              </small>
            )}
            <div className="row">
              {!chat && !thread && (
                <input
                  className="field"
                  type="tel"
                  aria-label="Recipient"
                  placeholder="Phone with country code"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  disabled={busy}
                />
              )}
              {chat ? (
                <>
                  <button type="button" className="btn" disabled={busy} onClick={() => perform('draft')}>
                    Suggest reply
                  </button>
                  {meta?.ai && (
                    <button
                      type="button"
                      className="btn"
                      disabled={busy}
                      onClick={() => perform('draft', { rewrite: true })}
                    >
                      AI rewrite
                    </button>
                  )}
                </>
              ) : wa ? (
                <select
                  className="field"
                  aria-label="Meta template"
                  value={template}
                  disabled={busy}
                  onChange={(e) => {
                    setTemplate(e.target.value);
                    requestId.current = newRequestId();
                  }}
                >
                  <option value="">
                    {needsTemplate
                      ? templates.length
                        ? 'Select approved template'
                        : 'No approved templates configured'
                      : 'Free text'}
                  </option>
                  {templates.map((item) => (
                    <option key={item} value={item}>
                      {item}
                    </option>
                  ))}
                </select>
              ) : (
                <select
                  className="field"
                  aria-label="Insert template"
                  value=""
                  disabled={busy}
                  onChange={async (e) => {
                    const value = e.target.value;
                    if (value && (!text || (await confirm('Replace your current draft?')))) write(value);
                  }}
                >
                  <option value="">Insert template</option>
                  {Object.entries(snippets).map(([name, message]) => (
                    <option key={name} value={message}>
                      {name}
                    </option>
                  ))}
                </select>
              )}
              {!needsTemplate && !template && <SavedReplies text={text} insert={write} max={length} />}
              {meta?.upload && (
                <>
                  <input
                    type="file"
                    hidden
                    ref={picker}
                    aria-label="Ticket attachment"
                    accept=".pdf,.jpg,.jpeg,.png,.webp,.txt"
                    onChange={(e) => {
                      const file = e.target.files?.[0];
                      if (file && file.size > 2097152) {
                        setError('Choose a file up to 2 MB.');
                        e.target.value = '';
                        attach(undefined);
                      } else {
                        setError('');
                        attach(file);
                      }
                    }}
                  />
                  <button
                    type="button"
                    disabled={busy}
                    aria-label="Attach file"
                    className="icon-btn"
                    onClick={() => picker.current?.click()}
                  >
                    <Paperclip size={17} />
                  </button>
                </>
              )}
              <output>
                {channel === 'sms'
                  ? sms.kind +
                    ' · ' +
                    sms.units +
                    ' units · ~' +
                    sms.segments +
                    ' segment' +
                    (sms.segments === 1 ? '' : 's')
                  : text.length + ' / ' + length}
              </output>
            </div>
            {attachment && (
              <button
                type="button"
                className="btn"
                onClick={() => {
                  attach(undefined);
                  if (picker.current) picker.current.value = '';
                }}
              >
                Remove · {attachment.name}
              </button>
            )}
            <div className={styles.compose}>
              <textarea
                ref={field}
                onKeyDown={(e) => {
                  if (
                    e.key === 'Enter' &&
                    !e.nativeEvent.isComposing &&
                    (e.ctrlKey || e.metaKey) &&
                    valid &&
                    !busy &&
                    (thread || phone.trim())
                  ) {
                    e.preventDefault();
                    e.currentTarget.form?.requestSubmit();
                  }
                }}
                aria-keyshortcuts="Control+Enter Meta+Enter"
                className="field"
                aria-label={chat ? 'Reply' : channelName[channel] + ' message'}
                placeholder="Write a message…"
                rows={1}
                dir="auto"
                value={template || text}
                maxLength={length}
                readOnly={busy || !!template}
                onChange={(e) => write(e.target.value)}
              />
              <button
                type="submit"
                className="btn primary"
                aria-label={'Send ' + (chat ? 'reply' : channelName[channel])}
                disabled={busy || !valid}
              >
                <Send size={17} />
                <span>Send</span>
              </button>
            </div>
          </form>
        )}
      </section>
      <aside className={'panel ' + styles.side}>{info}</aside>
      {details && (
        <Modal drawer title="Details" close={() => showDetails(false)}>
          {info}
        </Modal>
      )}
    </>
  );
}
