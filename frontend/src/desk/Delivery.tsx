'use client';
import { ProjectSharing } from './ProjectSharing';
import { useEffect, useState, type FormEvent } from 'react';
import { Check, Clock3, Download, Link2, MessageCircle, Plus, RefreshCw, Unlink, Upload } from 'lucide-react';
import { api, useDesk } from './client';
import { Empty, Failure, Modal, Skeleton } from './Controls';
import styles from './Delivery.module.css';

const tabs = {
  tasks: 'Workload',
  time: 'Time log',
  files: 'Files',
  discussion: 'Discussion',
  handover: 'Handover',
  retainers: 'Retainers',
};
const actions = {
  dependency: 'Add dependency',
  time: 'Log time',
  price: 'Price time entry',
  upload: 'Upload file',
  review: 'Review revision',
  comment: 'Add comment',
  handover: 'Add checklist item',
  retainer: 'Add retainer',
};
type Section = keyof typeof tabs;
type Action = keyof typeof actions;
type Task = { id: number; title: string; status: string; due_date: string | null; assignee: string | null };
type Entry = {
  id: number;
  author: string | null;
  created_at: string;
  name: string;
  revision: number;
  decision: string;
  latest: number;
  feedback: string;
  reviewer: string;
  title: string;
  completed_at: string | null;
  due_date: string | null;
  body: string;
  task_id: number;
  description: string;
  work_date: string;
  minutes: number;
  cost_minor?: number | null;
  bill_minor?: number | null;
  starts: string;
  ends: string;
  fee_minor: number;
  used_minutes: number;
};
type FormState = { action: Action; item?: Entry };
type Finance = {
  deal: number;
  currency: string;
  edit: boolean;
  unpriced: number;
  cost: string;
  billable: string;
  margin: number | null;
};
type Overview = {
  tasks: Task[];
  edges: { id: number; task_id: number; requires_id: number; waiting: number }[];
  done: number;
  late: number;
  blocked: number[];
  target: string | null;
  today: string;
  reviews: number;
  minutes: number;
  health: string;
  closed: boolean;
  checks: { total: number; done: number };
  finance?: Finance;
  history?: { rows: Entry[]; page: number; pages: number; count: number };
};
const addFor: Record<Section, Action> = {
  tasks: 'dependency',
  time: 'time',
  files: 'upload',
  discussion: 'comment',
  handover: 'handover',
  retainers: 'retainer',
};
const empty: Record<Section, string> = {
  tasks: 'Create two tasks below to connect them.',
  time: 'No time logged yet.',
  files: 'Upload the first file for internal review.',
  discussion: 'No team comments yet.',
  handover: 'Add the steps required for handover.',
  retainers: 'No retainer periods yet.',
};
function duration(minutes: number) {
  return Math.floor(minutes / 60) + 'h ' + (minutes % 60) + 'm';
}
function money(currency: string, minor: string | number) {
  const value = String(minor);
  const digits = value.replace('-', '').padStart(3, '0');
  return currency + ' ' + (value.startsWith('-') ? '−' : '') + digits.slice(0, -2) + '.' + digits.slice(-2);
}

function Costs({ finance: f }: { finance: Finance }) {
  return (
    <div className={styles.costs}>
      <div>
        <small>Logged costs</small>
        <b>{money(f.currency, f.cost)}</b>
      </div>
      <div>
        <small>Billable</small>
        <b>{money(f.currency, f.billable)}</b>
      </div>
      <div>
        <small>Estimated margin</small>
        <b>{f.margin === null ? '—' : money(f.currency, f.margin)}</b>
      </div>
      <small>
        {f.unpriced
          ? f.unpriced + ' entries need pricing.'
          : 'Estimate uses project value less logged costs, before other expenses.'}
      </small>
    </div>
  );
}

function Workload({ data, remove }: { data: Overview; remove?: (id: number) => void }) {
  const workload = new Map<string, number>();
  const names = new Map(data.tasks.map((t) => [t.id, t.title]));
  data.tasks
    .filter((t) => t.status !== 'done')
    .forEach((t) => {
      const name = t.assignee || 'Unassigned';
      workload.set(name, (workload.get(name) || 0) + 1);
    });
  return (
    <div className={styles.workload}>
      <div>
        <h3>Open work</h3>
        {workload.size === 0 && <p>No tasks outstanding.</p>}
        {Array.from(workload.entries()).map(([name, count]) => (
          <div className={styles.load} key={name}>
            <span>{name}</span>
            <progress max={data.tasks.length - data.done} value={count} aria-label={name} />
            <b>{count}</b>
          </div>
        ))}
      </div>
      <div>
        <h3>Task dependencies</h3>
        {!data.edges.length && <p>{data.tasks.length < 2 ? empty.tasks : 'No dependencies set.'}</p>}
        {data.edges.map((edge) => (
          <div key={edge.id} className={styles.line}>
            <div>
              <b>{names.get(edge.task_id)}</b>
              <small className={edge.waiting ? 'negative' : 'positive'}>
                {edge.waiting ? 'Waiting for ' : 'Completed prerequisite · '}
                {names.get(edge.requires_id)}
              </small>
            </div>
            {remove && (
              <button
                className="icon-btn"
                aria-label={'Remove dependency from ' + names.get(edge.task_id)}
                onClick={() => remove(edge.id)}
              >
                <Unlink />
              </button>
            )}
          </div>
        ))}
      </div>
    </div>
  );
}

function EntryForm({
  state,
  data,
  submit,
  close,
  busy,
  error,
}: {
  state: FormState;
  data: Overview;
  submit: (e: FormEvent<HTMLFormElement>) => void;
  close: () => void;
  busy: boolean;
  error: string;
}) {
  const { action, item } = state;
  const f = data.finance;
  const taskSelect = (name: string, label: string, optional = false) => (
    <label>
      {label}
      <select className="field" name={name} defaultValue={optional ? '0' : ''}>
        <option value={optional ? '0' : ''} disabled={!optional}>
          {optional ? 'Whole project' : 'Choose a task'}
        </option>
        {data.tasks.map((t) => (
          <option key={t.id} value={t.id}>
            #{t.id} · {t.title}
          </option>
        ))}
      </select>
    </label>
  );
  const amount = (name: string, label: string) => (
    <label>
      {label} ({f?.currency})<input className="field" inputMode="decimal" name={name} placeholder="0.00" />
    </label>
  );
  return (
    <Modal title={item && action === 'upload' ? 'Upload new revision' : actions[action]} close={close}>
      <form noValidate className={'stack ' + styles.form} onSubmit={submit}>
        {item?.name && (
          <p>
            {item.name} · Revision {item.revision}
          </p>
        )}
        {action === 'dependency' && (
          <>
            {taskSelect('task', 'Dependent task')}
            {taskSelect('requires', 'Requires completion of')}
          </>
        )}
        {action === 'time' && (
          <>
            {taskSelect('task', 'Task')}
            <div className={styles.pair}>
              <label>
                Date
                <input className="field" type="date" name="date" defaultValue={data.today} max={data.today} />
              </label>
              <label>
                Minutes
                <input className="field" inputMode="numeric" name="minutes" />
              </label>
            </div>
            <label>
              Work notes (optional)
              <textarea className="field" name="description" maxLength={300} />
            </label>
          </>
        )}
        {(action === 'price' || action === 'time') && f?.edit && (
          <>
            {item && (
              <p>
                {item.author} · {item.work_date} · {duration(item.minutes)}
              </p>
            )}
            <div className={styles.pair}>
              {amount('cost', 'Total cost')}
              {amount('bill', 'Billable total')}
            </div>
            <small>
              {action === 'time' ? 'Leave both blank to price later. ' : ''}Saved prices are final. This does
              not issue an invoice.
            </small>
          </>
        )}
        {action === 'retainer' && (
          <>
            <div className={styles.pair}>
              <label>
                Start date
                <input className="field" type="date" name="starts" />
              </label>
              <label>
                End date
                <input className="field" type="date" name="ends" />
              </label>
            </div>
            <label>
              Included minutes
              <input className="field" name="minutes" inputMode="numeric" />
            </label>
            {amount('fee', 'Service fee')}
            <small>Tracks all logged minutes within these dates. No automatic charge.</small>
          </>
        )}
        {action === 'handover' && (
          <>
            <label>
              Handover item
              <input className="field" name="title" maxLength={180} />
            </label>
            <label>
              Due date (optional)
              <input className="field" type="date" name="date" />
            </label>
          </>
        )}
        {action === 'upload' && (
          <>
            <label>
              File
              <input className="field" type="file" name="upload" accept=".pdf,.png,.jpg,.jpeg,.webp,.txt" />
            </label>
            <small>PDF, JPG, PNG, WebP or plain text up to 2 MB. Every revision needs approval.</small>
          </>
        )}
        {action === 'review' && (
          <>
            <label>
              Internal review
              <select name="decision" className="field" defaultValue="">
                <option value="" disabled>
                  Choose a decision
                </option>
                <option value="approved">Approve revision</option>
                <option value="changes">Request changes</option>
              </select>
            </label>
            <label>
              Feedback (required for changes)
              <textarea className="field" name="feedback" maxLength={2000} />
            </label>
            <small>This staff decision applies only to this revision and cannot be edited.</small>
          </>
        )}
        {action === 'comment' && (
          <>
            {!item && taskSelect('task', 'Related task', true)}
            <label>
              Team comment
              <textarea className="field" name="body" maxLength={2000} />
            </label>
          </>
        )}
        {error && <p role="alert">{error}</p>}
        <button className="btn primary" disabled={busy}>
          {busy ? 'Saving…' : action === 'review' ? 'Record decision' : actions[action]}
        </button>
      </form>
    </Modal>
  );
}

export function Delivery({ project }: { project: number }) {
  const { can, toast, confirm } = useDesk();
  const [section, select] = useState<Section>('tasks');
  const [page, go] = useState(1);
  const [version, reload] = useState(0);
  const [data, set] = useState<Overview>();
  const [error, fail] = useState('');
  const [form, edit] = useState<FormState>();
  const [problem, warn] = useState('');
  const [busy, wait] = useState(false);
  useEffect(() => {
    let live = true;
    set(undefined);
    fail('');
    api<Overview>('/delivery?project=' + project + '&section=' + section + '&page=' + page)
      .then((d) => {
        if (live) set(d);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [project, section, page, version]);
  function refresh() {
    reload((v) => v + 1);
  }
  function change(tab: Section) {
    select(tab);
    go(1);
    warn('');
  }
  function open(action: Action, item?: Entry) {
    warn('');
    edit({ action, item });
  }
  async function save(action: string, body: FormData | Record<string, number>, question?: string) {
    if (busy || (question && !(await confirm(question)))) return;
    wait(true);
    warn('');
    try {
      await api('/delivery/' + action, body);
      edit(undefined);
      if (action === 'comment') change('discussion');
      else if (!['review', 'check', 'price'].includes(action)) go(1);
      refresh();
      toast('Project updated.');
    } catch (e) {
      warn((e as Error).message);
    } finally {
      wait(false);
    }
  }
  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!form) return;
    const body = new FormData(e.currentTarget);
    body.set('project', String(project));
    if (form.item)
      body.set(
        form.action === 'upload' ? 'base' : form.action === 'price' ? 'item' : 'file',
        String(form.item.id),
      );
    if (form.action === 'time' && !body.get('cost') && !body.get('bill')) {
      body.delete('cost');
      body.delete('bill');
    }
    save(form.action, body);
  }
  if (error)
    return (
      <Failure
        message={error}
        retry={() => {
          change('tasks');
          refresh();
        }}
      />
    );
  if (!data)
    return (
      <section className="panel" aria-label="Delivery status">
        <Skeleton rows={3} />
      </section>
    );
  const editProject = can('agency-projects.edit'),
    writable = editProject && !data.closed;
  const history = data.history;
  const finance = data.finance;
  const names = new Map(data.tasks.map((t) => [t.id, t.title]));
  const add = addFor[section];
  const allowAdd =
    (writable || (section === 'discussion' && editProject)) &&
    (section !== 'tasks' || data.tasks.length >= 2) &&
    (section !== 'time' || !!data.tasks.length) &&
    (section !== 'retainers' || finance?.edit);
  return (
    <section id="delivery" className={'panel stack ' + styles.panel}>
      <div className="row spread">
        <div>
          <h2>Delivery status</h2>
          <small>
            {data.target ? 'Target ' + data.target : 'No target date'} · {duration(data.minutes)} logged
          </small>
        </div>
        <div className="row">
          <b className={data.health === 'Overdue' || data.health === 'Blocked' ? 'negative' : 'accent'}>
            {data.health}
          </b>
          <button className="icon-btn" aria-label="Refresh delivery" disabled={busy} onClick={refresh}>
            <RefreshCw />
          </button>
        </div>
      </div>
      <div className={styles.progress}>
        <progress max={data.tasks.length || 1} value={data.done} aria-label="Tasks complete" />
        <div className="row spread">
          <b>
            {data.done} of {data.tasks.length} tasks complete
          </b>
          <span>
            {data.blocked.length} blocked · {data.late} overdue · {data.reviews} files awaiting approval
          </span>
        </div>
      </div>
      <div className={styles.tabs} role="group" aria-label="Delivery sections">
        {(Object.keys(tabs) as Section[])
          .filter((tab) => tab !== 'retainers' || finance)
          .map((tab) => (
            <button key={tab} disabled={busy} aria-pressed={tab === section} onClick={() => change(tab)}>
              {tabs[tab]}
            </button>
          ))}
      </div>
      <div className="row spread">
        <h3>
          {section === 'tasks'
            ? 'Team workload'
            : section === 'time'
              ? 'Time entries'
              : section === 'files'
                ? 'Private files'
                : section === 'handover'
                  ? 'Handover checklist'
                  : section === 'discussion'
                    ? 'Team discussion'
                    : 'Retainer periods'}
        </h3>
        {allowAdd && (
          <button className="btn" onClick={() => open(add)} disabled={busy}>
            {section === 'tasks' ? (
              <Link2 />
            ) : section === 'time' ? (
              <Clock3 />
            ) : section === 'files' ? (
              <Upload />
            ) : (
              <Plus />
            )}
            {actions[add]}
          </button>
        )}
      </div>
      {!form && problem && <p role="alert">{problem}</p>}
      {section === 'tasks' && (
        <Workload
          data={data}
          remove={
            writable && !busy
              ? (item) => save('unlink', { project, item }, 'Remove this dependency?')
              : undefined
          }
        />
      )}
      {section === 'time' && finance && <Costs finance={finance} />}
      {section === 'handover' && (
        <p>
          {data.checks.done} of {data.checks.total} checks complete
        </p>
      )}
      {section === 'files' && history && (
        <ProjectSharing key={project} project={project} files={history.rows} edit={editProject} />
      )}
      {history && !history.rows.length && (
        <Empty>
          {section === 'time' && !data.tasks.length ? 'Create a task before logging time.' : empty[section]}
        </Empty>
      )}
      {history?.rows.map((row) => (
        <div className={styles.line} key={row.id}>
          {section === 'time' && (
            <>
              <div>
                <b>
                  {names.get(row.task_id)} · {duration(row.minutes)}
                </b>
                <small>
                  {row.work_date} · {row.author}
                </small>
                {row.description && <p>{row.description}</p>}
              </div>
              {finance &&
                (row.cost_minor != null && row.bill_minor != null ? (
                  <div>
                    <small>Cost {money(finance.currency, row.cost_minor)}</small>
                    <small>Billable {money(finance.currency, row.bill_minor)}</small>
                  </div>
                ) : finance.edit && editProject ? (
                  <button className="btn" disabled={busy} onClick={() => open('price', row)}>
                    Set price
                  </button>
                ) : (
                  <small>Unpriced</small>
                ))}
            </>
          )}
          {section === 'retainers' && finance && (
            <>
              <div>
                <b>
                  {row.starts} – {row.ends}
                </b>
                <small>
                  {money(finance.currency, row.fee_minor)} ·{' '}
                  {row.starts > data.today ? 'Upcoming' : row.ends < data.today ? 'Ended' : 'Active'}
                </small>
              </div>
              <div>
                <b>
                  {duration(row.used_minutes)} of {duration(row.minutes)}
                </b>
                {row.used_minutes > row.minutes && (
                  <small className="negative">{duration(row.used_minutes - row.minutes)} over budget</small>
                )}
              </div>
            </>
          )}
          {section === 'files' && (
            <>
              <div>
                <b>
                  {row.name} · v{row.revision}
                </b>
                <small>
                  {row.author} · {row.created_at}
                </small>
                <small className={row.decision === 'approved' ? 'positive' : 'accent'}>
                  {!row.latest ? 'Superseded · ' : ''}
                  {row.decision === 'changes'
                    ? 'Changes requested'
                    : row.decision === 'approved'
                      ? 'Approved'
                      : 'Pending'}
                  {row.reviewer ? ' · ' + row.reviewer : ''}
                </small>
                {row.feedback && <p>{row.feedback}</p>}
              </div>
              <div className="row">
                <a
                  className="icon-btn"
                  aria-label={'Download ' + row.name + ' revision ' + row.revision}
                  download
                  href={'/api/v1/admin/delivery?project=' + project + '&file=' + row.id}
                >
                  <Download />
                </a>
                {editProject && (
                  <button
                    className="icon-btn"
                    aria-label={'Comment on ' + row.name}
                    onClick={() => open('comment', row)}
                  >
                    <MessageCircle />
                  </button>
                )}
                {writable && !!row.latest && (
                  <>
                    <button className="btn" onClick={() => open('upload', row)}>
                      New revision
                    </button>
                    {row.decision === 'pending' && (
                      <button className="btn primary" onClick={() => open('review', row)}>
                        Review
                      </button>
                    )}
                  </>
                )}
              </div>
            </>
          )}
          {section === 'discussion' && (
            <div>
              <b>{row.author}</b>
              <small>
                {row.created_at}
                {row.name
                  ? ' · ' + row.name + ' v' + row.revision
                  : row.task_id
                    ? ' · ' + names.get(row.task_id)
                    : ''}
              </small>
              <p>{row.body}</p>
            </div>
          )}
          {section === 'handover' && (
            <>
              <div>
                <b>{row.title}</b>
                {row.completed_at ? (
                  <small className="positive">
                    Completed · {row.reviewer} · {row.completed_at}
                  </small>
                ) : (
                  <small className={row.due_date && row.due_date < data.today ? 'negative' : ''}>
                    {row.due_date ? 'Due ' + row.due_date : 'Open'}
                  </small>
                )}
              </div>
              {writable && (
                <button
                  className="btn"
                  disabled={busy}
                  onClick={() =>
                    save('check', {
                      project,
                      item: row.id,
                      revision: row.revision,
                      done: row.completed_at ? 0 : 1,
                    })
                  }
                >
                  {row.completed_at ? (
                    'Reopen'
                  ) : (
                    <>
                      <Check />
                      Complete
                    </>
                  )}
                </button>
              )}
            </>
          )}
        </div>
      ))}
      {history && history.pages > 1 && (
        <div className="row spread">
          <button className="btn" disabled={busy || history.page <= 1} onClick={() => go(history.page - 1)}>
            Previous
          </button>
          <small>
            Page {history.page} of {history.pages}
          </small>
          <button
            className="btn"
            disabled={busy || history.page >= history.pages}
            onClick={() => go(history.page + 1)}
          >
            Next
          </button>
        </div>
      )}
      {form && (
        <EntryForm
          state={form}
          data={data}
          submit={submit}
          close={() => {
            if (!busy) {
              warn('');
              edit(undefined);
            }
          }}
          busy={busy}
          error={problem}
        />
      )}
    </section>
  );
}
