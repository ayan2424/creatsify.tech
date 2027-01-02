'use client';
import { useEffect, useState, type FormEvent } from 'react';
import Link from 'next/link';
import {
  AlarmClock,
  ArrowDown,
  ArrowUp,
  ArrowUpRight,
  Columns3,
  Settings2,
  Table2,
  UserRound,
} from 'lucide-react';
import { api, useDesk } from './client';
import { Empty, Failure, Modal, Skeleton } from './Controls';
import DataTable from './DataTable';
import styles from './Pipeline.module.css';

type Lead = {
  id: number;
  name: string;
  company: string | null;
  project_type: string | null;
  owner_id: number | null;
  owner: string | null;
  stage: string;
  score: number | null;
  brief_score: number | null;
  brief_summary: string | null;
  probability: number | null;
  estimated_value: string | null;
  currency: string;
  follow_up: string | null;
  source: string;
  loss_reason: string | null;
  revision: number;
  stage_total: number;
  attention: number;
};
type Settings = { labels: Record<string, string>; days: number; version: number };
type Board = { leads: Lead[]; settings: Settings; owners: { id: number; name: string }[] };
type Review = Lead & {
  email: string;
  message: string;
  created_at: string;
  status: string;
  events: { description: string; created_at: string }[];
};
type Write = (action: string, body: object) => Promise<void>;
const values = (event: FormEvent<HTMLFormElement>) => Object.fromEntries(new FormData(event.currentTarget));

function LeadEditor({
  lead,
  board,
  write,
  review,
  busy,
}: {
  lead: Lead;
  board: Board;
  write: Write;
  review: () => void;
  busy: boolean;
}) {
  const { can } = useDesk();
  const [stage, select] = useState(lead.stage);
  const [score, setScore] = useState(String(lead.score ?? ''));
  const submit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    write('save', { id: lead.id, revision: lead.revision, ...values(e) });
  };
  return (
    <form className="stack" noValidate onSubmit={submit}>
      <div className="row spread">
        <p>{lead.company || lead.project_type}</p>
        <Link className="row accent" href={'/admin/inquiries/' + lead.id}>
          Open inquiry <ArrowUpRight size={15} />
        </Link>
      </div>
      <div className="record-fields">
        <label>
          Stage
          <select className="field" name="stage" value={stage} onChange={(e) => select(e.target.value)}>
            {Object.entries(board.settings.labels).map(([key, title]) => (
              <option value={key} key={key}>
                {title}
              </option>
            ))}
          </select>
        </label>
        {stage === 'lost' && (
          <label>
            Loss reason
            <input
              className="field"
              name="loss_reason"
              maxLength={240}
              defaultValue={lead.loss_reason || ''}
            />
          </label>
        )}
        {can('inquiries.assign') && (
          <label>
            Owner
            <select className="field" name="owner_id" defaultValue={lead.owner_id || 0}>
              <option value="0">Unassigned</option>
              {lead.owner_id && !board.owners.some((s) => s.id === lead.owner_id) && (
                <option value={lead.owner_id}>{lead.owner || 'Inactive owner'}</option>
              )}
              {board.owners.map((s) => (
                <option value={s.id} key={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>
        )}
        <label>
          Source
          <input className="field" name="source" defaultValue={lead.source} maxLength={80} />
        </label>
        <label>
          Next follow-up
          <input className="field" name="follow_up" type="date" defaultValue={lead.follow_up || ''} />
        </label>
        <div className={styles.pair}>
          <label>
            Estimated value
            <input
              className="field"
              inputMode="decimal"
              name="estimated_value"
              defaultValue={lead.estimated_value || ''}
            />
          </label>
          <label>
            Currency
            <input className="field" maxLength={3} name="currency" defaultValue={lead.currency} />
          </label>
        </div>
        {lead.brief_score != null && !['won', 'active', 'retained', 'lost'].includes(stage) && (
          <div className={styles.suggestion} aria-label="Suggested score" role="group">
            <strong>Brief completeness · {lead.brief_score}/100</strong>
            <small>{lead.brief_summary}</small>
            <small>The budget amount has no effect. You decide the final score.</small>
            <button type="button" className="btn" onClick={() => setScore(String(lead.brief_score))}>
              Use suggestion
            </button>
          </div>
        )}
        <div className={styles.pair}>
          <label>
            Score / 100
            <input className="field" name="score" inputMode="numeric" value={score} onChange={(e) => setScore(e.target.value)} />
          </label>
          <label>
            Probability %
            <input
              className="field"
              name="probability"
              inputMode="numeric"
              key={stage === 'lost' ? 'lost' : ['won', 'active', 'retained'].includes(stage) ? 'won' : 'open'}
              readOnly={['lost', 'won', 'active', 'retained'].includes(stage)}
              defaultValue={
                stage === 'lost'
                  ? 0
                  : ['won', 'active', 'retained'].includes(stage)
                    ? 100
                    : (lead.probability ?? '')
              }
            />
          </label>
        </div>
      </div>
      <button className="btn primary" disabled={busy}>
        Save lead
      </button>
      {can('settings.edit') && (
        <button className="btn" type="button" disabled={busy} onClick={review}>
          Review duplicates
        </button>
      )}
    </form>
  );
}

function ReviewMerge({ lead, write, busy }: { lead: Lead; write: Write; busy: boolean }) {
  const [records, set] = useState<Review[]>();
  const [error, fail] = useState('');
  const [version, retry] = useState(0);
  const [id, select] = useState(0);
  useEffect(() => {
    let active = true;
    fail('');
    api<{ review: Review[] }>('/pipeline?review=' + lead.id)
      .then((r) => {
        if (active) set(r.review);
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [lead.id, version]);
  if (error) return <Failure message={error} retry={() => retry(version + 1)} />;
  if (!records) return <Skeleton />;
  const primary = records.find((r) => r.id === lead.id);
  const duplicate = records.find((r) => r.id === id);
  if (!primary || records.length < 2) return <Empty>No other active inquiries with this email.</Empty>;
  return (
    <div className="stack">
      <p>
        Keep #{lead.id} and its sales details. The duplicate will be archived and its history linked. Restore
        it to separate the histories.
      </p>
      <select
        className="field"
        aria-label="Duplicate inquiry"
        value={id}
        onChange={(e) => select(Number(e.target.value))}
      >
        <option value={0}>Choose a duplicate</option>
        {records
          .filter((r) => r.id !== lead.id)
          .map((r) => (
            <option disabled={r.status === 'converted'} value={r.id} key={r.id}>
              #{r.id} · {r.name} · {r.created_at}
            </option>
          ))}
      </select>
      {[primary, duplicate].map(
        (r, i) =>
          r && (
            <section key={r.id} className={styles.review}>
              <h3>
                {i ? 'Archive' : 'Keep'} #{r.id} · {r.name}
              </h3>
              <small>
                {r.email} · {r.created_at}
              </small>
              <p>{r.message}</p>
              {r.events.map((e, n) => (
                <small key={n}>
                  {e.created_at} · {e.description}
                </small>
              ))}
            </section>
          ),
      )}
      {duplicate && (
        <button
          className="btn primary"
          disabled={busy}
          onClick={() =>
            write('merge', {
              id: lead.id,
              revision: primary.revision,
              duplicate: id,
              duplicate_revision: duplicate.revision,
              confirmed: true,
            })
          }
        >
          Merge #{id} into #{lead.id}
        </button>
      )}
    </div>
  );
}

function StageSettings({ settings, write, busy }: { settings: Settings; write: Write; busy: boolean }) {
  const [order, set] = useState(Object.keys(settings.labels));
  function move(i: number, delta: number) {
    const next = [...order];
    next.splice(i + delta, 0, ...next.splice(i, 1));
    set(next);
  }
  return (
    <form
      className="stack"
      noValidate
      onSubmit={(e) => {
        e.preventDefault();
        const fields = values(e);
        write('settings', {
          version: settings.version,
          days: fields.days,
          labels: Object.fromEntries(order.map((k) => [k, fields[k]])),
        });
      }}
    >
      <label>
        Flag inactive leads after this many days
        <input className="field" name="days" inputMode="numeric" defaultValue={settings.days} />
      </label>
      <p>Rename or reorder the stages for everyone. Outcome rules stay attached to the original stage.</p>
      {order.map((key, i) => (
        <div className={styles.stageEdit} key={key}>
          <label>
            {key}
            <input name={key} className="field" maxLength={32} defaultValue={settings.labels[key]} />
          </label>
          <button
            type="button"
            className="icon-btn"
            aria-label={'Move ' + key + ' up'}
            disabled={!i}
            onClick={() => move(i, -1)}
          >
            <ArrowUp />
          </button>
          <button
            type="button"
            className="icon-btn"
            aria-label={'Move ' + key + ' down'}
            disabled={i === order.length - 1}
            onClick={() => move(i, 1)}
          >
            <ArrowDown />
          </button>
        </div>
      ))}
      <button className="btn primary" disabled={busy}>
        Save stages
      </button>
    </form>
  );
}

export function Pipeline() {
  const { can, toast } = useDesk();
  const [view, mode] = useState('board');
  const [data, set] = useState<Board>();
  const [error, fail] = useState('');
  const [pending, wait] = useState(false);
  const [version, reload] = useState(0);
  const [q, search] = useState('');
  const [due, filter] = useState(false);
  const [lead, edit] = useState<Lead>();
  const [dialog, show] = useState('');
  const [drag, dragging] = useState<Lead>();
  const [target, hover] = useState('');
  const [loadingLane, loading] = useState('');
  const [message, explain] = useState('');
  const editable = can('inquiries.edit');
  const query = new URLSearchParams({ q, due: due ? '1' : '0' }).toString();
  useEffect(() => {
    let active = true;
    fail('');
    set(undefined);
    loading('');
    const timer = setTimeout(
      () => {
        api<Board>('/pipeline?' + query)
          .then((r) => {
            if (active) set(r);
          })
          .catch((e) => {
            if (active) fail(e.message);
          });
      },
      q ? 250 : 0,
    );
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [query, version, q]);
  const close = () => {
    if (!pending) {
      show('');
      explain('');
      edit(undefined);
    }
  };
  const open = (item: Lead) => {
    edit(item);
    show('lead');
    explain('');
  };
  const more = async (key: string, n: number) => {
    loading(key);
    try {
      const board = await api<Board>('/pipeline?' + query + '&lane=' + key + '&page=' + n);
      set((current) =>
        current === data && current
          ? {
              ...current,
              leads: [
                ...current.leads,
                ...board.leads.filter((r) => !current.leads.some((l) => l.id === r.id)),
              ],
            }
          : current,
      );
    } catch (e) {
      toast((e as Error).message);
    } finally {
      loading('');
    }
  };
  const write: Write = async (action, body) => {
    wait(true);
    explain('');
    try {
      await api('/pipeline/' + action, body);
      toast(
        action === 'settings'
          ? 'Stage settings saved.'
          : action === 'merge'
            ? 'Duplicate archived and linked.'
            : 'Lead updated.',
      );
      show('');
      edit(undefined);
      reload((v) => v + 1);
    } catch (e) {
      explain((e as Error).message);
    } finally {
      wait(false);
    }
  };
  const drop = (key: string) => {
    dragging(undefined);
    hover('');
    if (!editable || !drag || key === drag.stage || pending) return;
    const updated = { ...drag, stage: key };
    if (key === 'lost') open(updated);
    else void write('save', updated);
  };
  return (
    <div className="stack">
      <div className="row spread">
        <div className="row">
          <button className="btn" aria-pressed={view === 'board'} onClick={() => mode('board')}>
            <Columns3 size={16} />
            Board
          </button>
          <button className="btn" aria-pressed={view === 'table'} onClick={() => mode('table')}>
            <Table2 size={16} />
            Table
          </button>
          {can('settings.edit') && (
            <button
              className="icon-btn"
              aria-label="Configure stages"
              data-tip
              disabled={!data}
              onClick={() => show('settings')}
            >
              <Settings2 />
            </button>
          )}
        </div>
        {view === 'board' && (
          <div className="row">
            <input
              className="field"
              type="search"
              placeholder="Find leads or owners"
              aria-label="Search leads"
              value={q}
              onChange={(e) => search(e.target.value)}
            />
            <button className="btn" aria-pressed={due} onClick={() => filter(!due)}>
              <AlarmClock size={16} />
              Needs attention
            </button>
          </div>
        )}
      </div>
      {message && !dialog && (
        <Failure
          message={message}
          retry={() => {
            explain('');
            reload((v) => v + 1);
          }}
        />
      )}
      {error ? (
        <Failure message={error} retry={() => reload((v) => v + 1)} />
      ) : !data ? (
        <Skeleton />
      ) : view === 'table' ? (
        <DataTable
          section="pipeline"
          version={version}
          onOpen={(r) => (editable ? open(r as Lead) : location.assign('/admin/inquiries/' + r.id))}
          actions={(r) => (
            <Link href={'/admin/inquiries/' + r.id} className="btn">
              Inquiry <ArrowUpRight size={16} />
            </Link>
          )}
        />
      ) : (
        <div className={styles.board} tabIndex={0} role="region" aria-label="Lead stages">
          {Object.entries(data.settings.labels).map(([key, title]) => {
            const items = data.leads.filter((l) => l.stage === key);
            const count = Number(items[0]?.stage_total || 0);
            return (
              <section
                key={key}
                aria-label={title}
                className={styles.lane}
                data-stage={key}
                data-over={target === key}
                onDragOver={(e) => {
                  if (drag) {
                    e.preventDefault();
                    hover(key);
                  }
                }}
                onDrop={(e) => {
                  e.preventDefault();
                  drop(key);
                }}
              >
                <div className="row spread">
                  <h3>{title}</h3>
                  <b>{count}</b>
                </div>
                {!count && <Empty>No leads</Empty>}
                {items.map((item) => (
                  <button
                    key={item.id}
                    className={styles.card}
                    disabled={pending}
                    draggable={editable}
                    onDragStart={(e) => {
                      e.dataTransfer.setData('text/plain', String(item.id));
                      dragging(item);
                    }}
                    onDragEnd={() => {
                      dragging(undefined);
                      hover('');
                    }}
                    onClick={() => (editable ? open(item) : location.assign('/admin/inquiries/' + item.id))}
                  >
                    <strong>{item.name}</strong>
                    <small>{item.company || item.project_type || item.source}</small>
                    {item.estimated_value !== null && (
                      <b>
                        {item.currency} {item.estimated_value}
                      </b>
                    )}
                    {item.probability !== null && (
                      <span className={styles.chance}>
                        <progress value={item.probability} max={100} />
                        {item.probability}%
                      </span>
                    )}
                    <span className={styles.meta}>
                      <UserRound size={14} />
                      {item.owner || 'Unassigned'}
                      {item.score !== null ? <span>Score {item.score}</span> :
                        item.brief_score != null && <span>Brief {item.brief_score}%</span>}
                    </span>
                    {(!!item.attention || item.follow_up) && (
                      <span className={item.attention ? 'negative' : ''}>
                        <AlarmClock size={14} /> {item.follow_up || 'Inactive lead'}
                      </span>
                    )}
                  </button>
                ))}
                {items.length < count && (
                  <button
                    className="btn"
                    disabled={!!loadingLane}
                    onClick={() => more(key, Math.floor(items.length / 12) + 1)}
                  >
                    Load more
                  </button>
                )}
              </section>
            );
          })}
        </div>
      )}
      {dialog && data && (
        <Modal
          drawer
          title={
            dialog === 'settings' ? 'Stage settings' : dialog === 'merge' ? 'Compare inquiries' : lead!.name
          }
          close={close}
        >
          {message && <p role="alert">{message}</p>}
          {dialog === 'settings' ? (
            <StageSettings settings={data.settings} write={write} busy={pending} />
          ) : (
            lead &&
            (dialog === 'merge' ? (
              <ReviewMerge lead={lead} busy={pending} write={write} />
            ) : (
              <LeadEditor
                lead={lead}
                board={data}
                busy={pending}
                review={() => show('merge')}
                write={write}
              />
            ))
          )}
        </Modal>
      )}
    </div>
  );
}
