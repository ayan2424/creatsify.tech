'use client';
import { Availability } from './Availability';
import { useState, useEffect, type FormEvent } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import Link from 'next/link';
import { ArrowLeft, Plus, CalendarDays, ArrowUpRight } from 'lucide-react';
import { api, useDesk } from './client';
import { Failure, Modal, Skeleton } from './Controls';
import { ClientWorkspace } from './ClientWorkspace';
import { Contracts } from './Contracts';
import { Billing } from './Billing';
import { PaymentActions } from './Payments';
import { Proposals } from './Proposals';
import { Delivery } from './Delivery';
import { Pipeline } from './Pipeline';
import DataTable from './DataTable';
import './operations.css';

type Row = Record<string, any>;
const titles: Record<string, string> = {
  clients: 'Clients',
  tickets: 'Support tickets',
  inquiries: 'Inquiries',
  notes: 'Notes & follow-ups',
  'agency-projects': 'Delivery projects',
};
const singular: Record<string, string> = {
  clients: 'client',
  tickets: 'ticket',
  notes: 'note',
  'agency-projects': 'project',
};
const path = (s: string) => '/admin/' + (['clients', 'tickets', 'notes'].includes(s) ? 'crm/' : '') + s;
const pretty = (text: string) => text.replaceAll('_', ' ').replace(/^./, (x) => x.toUpperCase());
const priority = ['medium', 'low', 'high', 'urgent'];
const stages = [
  'lead',
  'discovery',
  'proposal_sent',
  'contract_signed',
  'active_client',
  'retained',
  'churned',
];
const ticketStates = ['open', 'in_progress', 'waiting_client', 'resolved', 'closed'];
const deliveryStates = ['planning', 'active', 'on_hold', 'delivered', 'archived'];
const taskStates = ['todo', 'in_progress', 'blocked', 'done'];
const milestoneStates = ['not_started', 'in_progress', 'review', 'complete'];
const fields: Record<string, string> = {
  clients:
    'name email phone whatsapp company stage deal_value currency source website city country tags assigned_to notes_summary',
  tickets:
    'client_id client_name client_email client_phone subject category priority due_date assigned_to description',
  notes: 'title client_id type follow_up_date content',
  'agency-projects':
    'title client_id project_type priority status start_date target_date deal_value currency summary scope_notes',
  add: 'team_member_id delivery_role allocation_percent',
  milestone: 'title due_date amount description',
  task: 'title priority due_date milestone_id assigned_team_member_id description',
  note: 'body',
  reply: 'is_internal_note message',
};

function Form({
  section,
  kind,
  data,
  save,
  busy,
}: {
  section: string;
  kind: string;
  data: Row;
  save: (values: Row) => void;
  busy: boolean;
}) {
  const { can, user } = useDesk();
  const r = kind === 'save' ? data.record : {};
  const [term, search] = useState(''),
    [matches, show] = useState<Row[]>(data.clients ?? []);
  const [error, fail] = useState('');
  useEffect(() => {
    if (!term) {
      show(data.clients ?? []);
      return;
    }
    let live = true;
    const t = setTimeout(
      () =>
        api('/records/' + section + '?q=' + encodeURIComponent(term))
          .then((v) => {
            if (live) show(v.clients);
          })
          .catch((e) => fail(e.message)),
      300,
    );
    return () => {
      live = false;
      clearTimeout(t);
    };
  }, [term, data.clients, section]);
  const pick = (rows: Row[] = [], key = 'id', label = 'name') => rows.map((row) => [row[key], row[label]]);
  const choices: Record<string, any[]> = {
    stage: stages,
    type: ['note', 'call_log', 'meeting', 'deal_terms', 'follow_up'],
    priority,
    status: deliveryStates,
    is_internal_note: [
      ['1', 'Internal note'],
      ['0', 'Email client and save reply'],
    ],
    client_id: [['', 'No linked client'], ...pick(matches)],
    team_member_id: pick(data.team),
    assigned_to: [['', 'Unassigned'], ...pick(data.staff)],
    milestone_id: [['', 'No milestone'], ...pick(data.milestones, 'id', 'title')],
    assigned_team_member_id: [['', 'Unassigned'], ...pick(data.members, 'team_member_id')],
  };
  const defaults: Row = {
    assigned_to: user.id,
    allocation_percent: 100,
    currency: 'USD',
    source: 'Direct outreach',
    category: 'maintenance',
  };
  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = Object.fromEntries(new FormData(e.currentTarget));
    if (section === 'clients' && (!form.name || !form.email)) {
      fail('Enter a name and email.');
      return;
    }
    if (
      kind === 'new' &&
      section === 'tickets' &&
      !form.client_id &&
      (!form.client_name || !form.client_email)
    ) {
      fail('Link a client or enter their name and email.');
      return;
    }
    fail('');
    save(form);
  }
  return (
    <form className="stack" noValidate onSubmit={submit}>
      <div className="record-fields">
        {fields[kind === 'new' || kind === 'save' ? section : kind].split(' ').map((key) => {
          if (key === 'notes_summary' && !data.editSummary) return null;
          if (key === 'assigned_to' && !can(section + '.assign'))
            return (
              <input
                key={key}
                type="hidden"
                name={key}
                value={kind === 'save' ? (r.assigned_to ?? '') : user.id}
              />
            );
          if (key === 'assigned_team_member_id' && !can(section + '.assign')) return null;
          if (key === 'client_id' && !can('clients.view')) return null;
          const opts = choices[key],
            val = key in r ? (r[key] ?? '') : (defaults[key] ?? '');
          const big = [
            'notes_summary',
            'content',
            'description',
            'summary',
            'scope_notes',
            'body',
            'message',
          ].includes(key);
          const type = key.endsWith('_date')
            ? 'date'
            : key.includes('email')
              ? 'email'
              : ['allocation_percent', 'amount', 'deal_value'].includes(key)
                ? 'number'
                : 'text';
          return (
            <div key={key} className={big ? 'full' : ''}>
              {key === 'client_id' && (
                <input
                  type="search"
                  className="field"
                  placeholder="Find client"
                  aria-label="Find client"
                  value={term}
                  onChange={(e) => search(e.target.value)}
                />
              )}
              <label>
                {key === 'is_internal_note' ? 'Visibility' : pretty(key.replace(/_id$/, ''))}
                {opts ? (
                  <select className="field" name={key} defaultValue={val}>
                    {opts.map((choice) => {
                      const [v, label] = Array.isArray(choice) ? choice : [choice, pretty(choice)];
                      return (
                        <option key={v} value={v}>
                          {label}
                        </option>
                      );
                    })}
                  </select>
                ) : big ? (
                  <textarea className="field" name={key} defaultValue={val} />
                ) : (
                  <input className="field" type={type} name={key} defaultValue={val} />
                )}
              </label>
            </div>
          );
        })}
      </div>
      {error && <span role="alert">{error}</span>}
      <button className="btn primary" disabled={busy}>
        {busy ? 'Saving…' : kind === 'reply' ? 'Post response' : 'Save'}
      </button>
    </form>
  );
}

function Workload() {
  const [mine, own] = useState(false),
    [date, setDate] = useState(''),
    [page, move] = useState(1),
    [data, set] = useState<Row>(),
    [error, fail] = useState('');
  useEffect(() => {
    let live = true;
    api('/records/workload?mine=' + Number(mine) + '&date=' + date + '&page=' + page)
      .then((d) => {
        if (live) set(d);
      })
      .catch((e) => fail(e.message));
    return () => {
      live = false;
    };
  }, [mine, date, page]);
  return (
    <div className="panel stack">
      <div className="row spread">
        <h2>Task calendar</h2>
        <div className="row">
          <label>
            <input
              type="checkbox"
              checked={mine}
              onChange={(e) => {
                own(e.target.checked);
                move(1);
              }}
            />{' '}
            My tasks
          </label>
          <input
            className="field"
            aria-label="Due date"
            type="date"
            value={date}
            onChange={(e) => {
              setDate(e.target.value);
              move(1);
            }}
          />
        </div>
      </div>
      {error && <p role="alert">{error}</p>}
      {!data ? (
        <Skeleton />
      ) : !data.tasks.length ? (
        <p>No tasks in this view.</p>
      ) : (
        data.tasks.map((t: Row) => (
          <Link
            key={t.id}
            className="row spread record-item"
            href={path('agency-projects') + '/' + t.agency_project_id}
          >
            <b>{t.title}</b> {t.project} · {t.member || 'Unassigned'}{' '}
            <small>
              {t.due_date || 'Unscheduled'} · {pretty(t.status)}
            </small>
          </Link>
        ))
      )}
      {data && data.page.pages > 1 && (
        <div className="row">
          <button className="btn" disabled={page <= 1} onClick={() => move(page - 1)}>
            Previous
          </button>
          {page} of {data.page.pages}
          <button className="btn" disabled={page >= data.page.pages} onClick={() => move(page + 1)}>
            Next
          </button>
        </div>
      )}
    </div>
  );
}

export default function Operations({ section }: { section: string }) {
  const pathname = usePathname(),
    router = useRouter(),
    { can, toast, confirm } = useDesk();
  const base = path(section),
    suffix = pathname.slice(base.length + 1),
    id = Number(suffix.split('/')[0]) || 0;
  const [data, set] = useState<Row>(),
    [error, fail] = useState(''),
    [pending, wait] = useState(false),
    [timelineRevision, syncTimeline] = useState(0),
    [recordRevision, syncRecords] = useState(0),
    [lastDraft, setLastDraft] = useState(0),
    [version, bump] = useState(0),
    [form, edit] = useState(''),
    [selection, select] = useState<Row[]>([]),
    [pipeline, showPipeline] = useState(false),
    [calendar, toggle] = useState(false);
  const permission = (action: string) => can(section + '.' + action);
  const resource = '/records/' + section;
  useEffect(() => {
    let live = true;
    fail('');
    set(undefined);
    edit(
      suffix === 'create' && section !== 'inquiries' && permission('create')
        ? 'new'
        : suffix.endsWith('/edit') && section === 'clients' && permission('edit')
          ? 'save'
          : '',
    );
    api(resource + '?id=' + id + (section === 'clients' ? '&workspace=1' : ''))
      .then((value) => {
        if (live) {
          set(value);
          setLastDraft(value.lastDraft ?? 0);
        }
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [id, resource, version, suffix]);
  const r = data?.record ?? {};
  async function write(action: string, values: Row = {}, question?: string) {
    if (pending) return;
    if (question && !(await confirm(question))) return;
    wait(true);
    fail('');
    try {
      const result = await api(resource + '/' + action, { id, revision: r.revision, ...values });
      edit('');
      toast(result.message || 'Saved.');
      if (['delete', 'new', 'archive', 'restore', 'assign'].includes(action) && suffix) router.replace(base);
      else if (action === 'convert' && result.path) router.push(result.path);
      else bump((v) => v + 1);
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  const open = (row: Row) => router.push(base + '/' + row.id + '?' + location.search.slice(1));
  const back = () => router.push(base + location.search);
  const status = (options: string[], value: string, action: string, extra: Row = {}) => (
    <select
      className="field"
      disabled={pending}
      aria-label="Change status"
      value={value}
      onChange={(e) => write(action, { ...extra, status: e.target.value })}
    >
      {options.map((s) => (
        <option key={s} value={s}>
          {pretty(s)}
        </option>
      ))}
    </select>
  );
  const add = (key: string, label: string) => (
    <button className="btn" disabled={pending} onClick={() => edit(key)}>
      <Plus size={16} />
      {label}
    </button>
  );
  const assign = (rows: Row[]) => (
    <button
      className="btn"
      onClick={() => {
        select(rows);
        edit('assign');
      }}
    >
      Assign {rows.length > 1 ? rows.length + ' inquiries' : 'owner'}
    </button>
  );
  const isProject = section === 'agency-projects';
  const modal = form && data && (
    <Modal
      title={
        form === 'new'
          ? 'New ' + singular[section]
          : form === 'save'
            ? 'Edit client'
            : form === 'add'
              ? 'Add a team member'
              : pretty(form)
      }
      wide
      close={() => {
        if (!pending) {
          edit('');
          fail('');
          if (suffix === 'create' || suffix.endsWith('/edit')) back();
        }
      }}
    >
      {error && <p role="alert">{error}</p>}
      {form === 'assign' ? (
        <form
          className="stack"
          onSubmit={(e) => {
            e.preventDefault();
            write('assign', {
              target: new FormData(e.currentTarget).get('target'),
              selected: Object.fromEntries(selection.map((item) => [item.id, item.revision])),
            });
          }}
        >
          <select className="field" name="target" aria-label="Owner">
            <option value="0">Unassigned</option>
            {data.staff?.map((s: Row) => (
              <option value={s.id} key={s.id}>
                {s.name}
              </option>
            ))}
          </select>
          <button className="btn primary" disabled={pending}>
            Assign
          </button>
        </form>
      ) : (
        <Form
          section={section}
          kind={form}
          data={data}
          busy={pending}
          save={(v) =>
            write(
              form,
              v,
              form === 'reply' && v.is_internal_note === '0'
                ? 'Post this reply and email the client?'
                : undefined,
            )
          }
        />
      )}
    </Modal>
  );
  if (!data && error) return <Failure message={error} retry={() => bump((v) => v + 1)} />;
  if (!data) return <Skeleton />;
  if (!id)
    return (
      <div className="stack">
        <div className="row spread">
          <h1>{titles[section]}</h1>
          <div className="row">
            {section === 'inquiries' && (
              <button className="btn" aria-pressed={pipeline} onClick={() => showPipeline(!pipeline)}>
                {pipeline ? 'All inquiries' : 'Lead pipeline'}
              </button>
            )}
            {isProject && (
              <button className="btn" onClick={() => toggle(!calendar)}>
                <CalendarDays size={17} />
                {calendar ? 'All projects' : 'Task calendar'}
              </button>
            )}
            {section !== 'inquiries' &&
              permission('create') &&
              !(isProject && data.scope === 'assigned') &&
              add('new', 'New ' + singular[section])}
          </div>
        </div>
        {section === 'tickets' && <Availability />}
        {section === 'inquiries' && pipeline ? (
          <Pipeline />
        ) : calendar ? (
          <Workload />
        ) : (
          <DataTable
            section={section}
            version={version}
            onOpen={open}
            bulk={section === 'inquiries' && permission('assign') ? assign : undefined}
            actions={(row) => (
              <button className="btn" onClick={() => open(row)}>
                Open <ArrowUpRight size={15} />
              </button>
            )}
          />
        )}
        {modal}
      </div>
    );
  return (
    <div className="stack">
      <div className="row">
        <button className="btn" onClick={back}>
          <ArrowLeft size={16} />
          {titles[section]}
        </button>
        <small>#{id}</small>
      </div>
      <section className="panel stack">
        <h1>{r.title || r.subject || r.name}</h1>
        <div className="row">
          {permission('edit') &&
            section === 'inquiries' &&
            !r.archived_at &&
            status([r.status, ...data.next], r.status, 'status')}
          {permission('assign') && section === 'inquiries' && !r.archived_at && assign([r])}
          {section === 'inquiries' &&
            permission('edit') &&
            can('clients.create') &&
            !r.archived_at &&
            !['converted', 'closed'].includes(r.status) && (
              <button
                className="btn primary"
                onClick={() => write('convert', {}, 'Convert this inquiry to a CRM client?')}
              >
                Convert to client
              </button>
            )}
          {permission('edit') && section === 'clients' && (
            <button className="btn" onClick={() => edit('save')}>
              Edit client
            </button>
          )}
          {permission('edit') &&
            section === 'tickets' &&
            status(ticketStates, r.status, 'status', { assigned_to: r.assigned_to })}
          {permission('assign') && section === 'tickets' && permission('edit') && (
            <select
              aria-label="Ticket owner"
              className="field"
              value={r.assigned_to ?? ''}
              onChange={(e) => write('status', { status: r.status, assigned_to: e.target.value })}
            >
              <option value="" disabled>
                Assign owner
              </option>
              {data.staff.map((s: Row) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          )}
          {permission('send') && section === 'tickets' && add('reply', 'Respond')}
          {permission('edit') && section === 'notes' && (
            <>
              <button className="btn" onClick={() => write('pin')}>
                {+r.is_pinned ? 'Unpin' : 'Pin'}
              </button>
              {r.type === 'follow_up' && (
                <button className="btn" onClick={() => write('followup')}>
                  {+r.is_follow_up_done ? 'Reopen' : 'Complete'}
                </button>
              )}
            </>
          )}
          {permission('edit') && isProject && status(deliveryStates, r.status, 'status')}
          {permission('delete') &&
            !isProject &&
            (section === 'inquiries' ? (
              <button
                className="btn"
                onClick={() =>
                  write(
                    r.archived_at ? 'restore' : 'archive',
                    {},
                    r.archived_at ? 'Restore inquiry?' : 'Archive inquiry?',
                  )
                }
              >
                {r.archived_at ? 'Restore' : 'Archive'}
              </button>
            ) : (
              <button
                className="btn negative"
                onClick={() =>
                  section === 'clients'
                    ? write(
                        'delete',
                        { confirmedDraft: lastDraft },
                        lastDraft
                          ? 'Permanently delete this client, all proposal drafts and revisions, contacts and notes?'
                          : 'Permanently delete this client, contacts and notes?',
                      )
                    : write('delete', {}, 'Permanently delete this record?')
                }
              >
                Delete
              </button>
            ))}
        </div>
        {error && !form && <p role="alert">{error}</p>}
        <dl className="record-fields">
          {Object.entries(r)
            .filter(
              ([k, v]) =>
                v !== null &&
                v !== '' &&
                !['id', 'revision', 'name', 'subject', 'title'].includes(k) &&
                !(section === 'clients' && k === 'inquiry_id'),
            )
            .map(([k, v]) => (
              <div key={k} className={String(v).length > 90 ? 'full' : ''}>
                <dt>{pretty(k).replace(/\b[Ii]d$/, 'ID')}</dt>
                <dd>
                  {['status', 'stage', 'priority', 'project_type'].includes(k)
                    ? pretty(String(v))
                    : k === 'is_follow_up_done' ? (Number(v) ? 'Yes' : 'No') : String(v)}
                </dd>
              </div>
            ))}
        </dl>
      </section>
      {section === 'clients' && (
        <ClientWorkspace
          revision={timelineRevision}
          key={id}
          id={id}
          changed={() => syncRecords((v) => v + 1)}
        />
      )}
      {section === 'clients' && data.proposals && (
        <Proposals
          onChange={() => syncTimeline((v) => v + 1)}
          key={'proposal' + id}
          client={id}
          latest={setLastDraft}
        />
      )}
      {section === 'clients' && can('contracts.view') && (
        <Contracts
          onChange={() => syncTimeline((v) => v + 1)}
          key={'contracts' + id + ':' + recordRevision}
          client={id}
        />
      )}
      {section === 'clients' && can('billing.view') && (
        <Billing
          onChange={() => syncTimeline((v) => v + 1)}
          key={'billing' + id + ':' + recordRevision}
          client={id}
          paymentActions={(invoice) => <PaymentActions invoice={invoice} />}
        />
      )}
      {section === 'tickets' && (
        <section className="panel stack">
          <h2>Conversation</h2>
          {data.feedback && (
            <p>
              Client rating · {data.feedback.rating}/5 · {data.feedback.feedback}
            </p>
          )}
          {data.files?.map((f: Row) => (
            <a key={f.id} download href={'/api/v1/admin/portal-slots?file=' + f.id}>
              {f.name}
            </a>
          ))}
          {data.replies.map((t: Row) => (
            <div className="record-item" key={t.id}>
              <b>{t.author_name}</b> · {t.created_at} {+t.is_internal_note ? ' · Internal' : ''}
              <p>{t.message}</p>
            </div>
          ))}
        </section>
      )}
      {section === 'inquiries' && (
        <section className="panel stack">
          <h2>History</h2>
          {data.history.map((h: Row, i: number) => (
            <div key={i}>
              {h.inquiry_id !== id && <small>#{h.inquiry_id} · </small>}
              {h.description} · {h.name} · {h.created_at}
            </div>
          ))}
        </section>
      )}
      {isProject && (
        <>
          <Delivery
            project={id}
            key={
              id + ':' + JSON.stringify(data.tasks) + ':' + JSON.stringify(data.milestones) + ':' + r.status
            }
          />
          <section className="panel stack">
            <div className="row spread">
              <h2>Team</h2>
              {permission('assign') && add('add', 'Assign member')}
            </div>
            {data.members.map((m: Row) => (
              <div key={m.id} className="row spread">
                {m.name} · {m.delivery_role} · {m.allocation_percent}%{' '}
                {permission('assign') && (
                  <button
                    className="btn"
                    onClick={() => write('remove', { child: m.id }, 'Remove this assignment?')}
                  >
                    Remove
                  </button>
                )}
              </div>
            ))}
          </section>
          {['milestone', 'task', 'note'].map((key) => (
            <section key={key} className="panel stack">
              <div className="row spread">
                <h2>{pretty(key)}s</h2>
                {permission('edit') && add(key, 'New ' + key)}
              </div>
              {data[key + 's'].map((item: Row) => (
                <div key={item.id} className="row spread record-item">
                  <div>
                    <b>{item.title || item.body}</b>
                    <p>
                      {[item.assignee_name, item.milestone_title, item.due_date, item.description]
                        .filter(Boolean)
                        .join(' · ')}
                    </p>
                  </div>
                  {item.status &&
                    (permission('edit')
                      ? status(key === 'task' ? taskStates : milestoneStates, item.status, key + '-status', {
                          child: item.id,
                        })
                      : pretty(item.status))}
                </div>
              ))}
            </section>
          ))}
        </>
      )}
      {modal}
    </div>
  );
}
