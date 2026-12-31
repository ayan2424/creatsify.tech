'use client';
import { useEffect, useState, type FormEvent } from 'react';
import { Clock, DatabaseBackup, Download, Mail, Plus, RefreshCw, ShieldCheck, Workflow } from 'lucide-react';
import { api, useDesk } from './client';
import { Modal, Failure, Skeleton } from './Controls';
import DataTable from './DataTable';
import styles from './Growth.module.css';

type Rule = { id: number; event: string; label: string; enabled: number; minutes: number; runs: number };
type Profile = { tags: string[]; history: { event: string; occurred: string; segment: string }[] };
type Campaign = {
  alternate: string;
  tag: string;
  results: {
    variant: string;
    recipients: number;
    submitted: number;
    delivered: number;
    conversions: number;
    issues: number;
    bounces: number;
    complaints: number;
    skipped: number;
  }[];
  issues: { id: number; recipient: number; state: string; updated: string }[];
  id: number;
  subject: string;
  body: string;
  state: string;
  segment: string;
  scheduled: string | null;
  recipients: number;
  sent: number;
};
type Reports = {
  worker: { heartbeat: string | null; cadence: string; keep_count: number };
  ready: boolean;
  segments: string[];
  campaign: Campaign | null;
  profile: Profile;
  counts: { state: string; total: number }[];
  rules: Rule[];
  events: Record<string, string>;
  files: { name: string; size: number }[];
};
const labels: Record<string, string> = {
  newsletter: 'Newsletter',
  automations: 'Automations',
  jobs: 'Scheduled jobs',
  backups: 'Backup & restore',
};
const when = (date: string) =>
  new Date(date.replace(' ', 'T') + 'Z').toLocaleString(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
const summary = (err: unknown) => (err instanceof Error ? err.message : 'Please try again.');

export default function Growth({ section }: { section: string }) {
  const { can, confirm, toast } = useDesk();
  const [info, set] = useState<Reports>(),
    [version, reload] = useState(0),
    [err, fail] = useState('');
  const [panel, show] = useState(''),
    [sending, busy] = useState(false),
    [formError, issue] = useState('');
  const [tab, select] = useState('campaigns'),
    [item, choose] = useState<Campaign | null>(null);
  const [subscriber, view] = useState<(Profile & { id: number }) | null>(null);
  async function details(id: number) {
    try {
      const { profile } = await api<Reports>(path + '?subscriber=' + id);
      view({ ...profile, id });
      show('profile');
    } catch (e) {
      toast(summary(e));
    }
  }
  const path = '/studio/' + section;
  const refresh = () => reload((n) => n + 1);
  useEffect(() => {
    let live = true;
    fail('');
    api<Reports>(path)
      .then((data) => {
        if (live) set(data);
      })
      .catch((e) => {
        if (live) fail(summary(e));
      });
    return () => {
      live = false;
    };
  }, [path, version]);

  function close() {
    show('');
    issue('');
  }
  async function perform(action: string, params: Record<string, unknown> = {}, question = '') {
    if (sending || (question && !(await confirm(question)))) return;
    busy(true);
    issue('');
    try {
      const { message } = await api<{ message: string }>(path, { action, ...params });
      if (action !== 'test') {
        close();
        refresh();
      }
      toast(message);
      if (action === 'test') issue(message);
    } catch (e) {
      if (panel) issue(summary(e));
      else toast(summary(e));
    } finally {
      busy(false);
    }
  }
  function save(action: string, form: FormEvent<HTMLFormElement>) {
    form.preventDefault();
    const values = Object.fromEntries(new FormData(form.currentTarget));
    if (values.scheduled) {
      const date = new Date(String(values.scheduled));
      if (!Number.isFinite(date.getTime()) || date.getTime() < Date.now()) {
        issue('Choose a future time or leave it blank.');
        return;
      }
      values.scheduled = date.toISOString();
    }
    void perform(action, values);
  }
  async function inspect(id: unknown) {
    try {
      const { campaign } = await api<Reports>(path + '?campaign=' + Number(id));
      if (!campaign) throw new Error('Campaign not found.');
      choose(campaign);
      show('review');
    } catch (e) {
      toast(summary(e));
    }
  }
  if (err) return <Failure message={err} retry={refresh} />;
  if (!info) return <Skeleton />;
  const { worker, ready } = info;
  const head = { newsletter: Mail, backups: DatabaseBackup, automations: Workflow, jobs: Clock };
  const Icon = head[section as keyof typeof head];
  return (
    <div className={'stack ' + styles.wrap}>
      <header className="row spread">
        <h1>{labels[section]}</h1>
        <div className="row">
          <button className="icon-btn" aria-label="Refresh" onClick={refresh}>
            <RefreshCw size={17} />
          </button>
          {section === 'newsletter' && can('newsletter.create') && (
            <button
              className="btn primary"
              onClick={() => {
                choose(null);
                show('draft');
              }}
            >
              <Plus size={16} />
              New campaign
            </button>
          )}
          {section === 'automations' && can('automations.create') && (
            <button className="btn primary" onClick={() => show('add')}>
              <Plus size={16} />
              New rule
            </button>
          )}
          {section === 'backups' && (
            <button
              className="btn primary"
              disabled={!ready || sending}
              onClick={() =>
                perform('backup', {}, 'Queue an encrypted snapshot of the database and uploaded media?')
              }
            >
              Back up now
            </button>
          )}
        </div>
      </header>
      <section className={'panel stack ' + styles.summary}>
        <div className="row">
          <Icon size={20} />
          <h2>
            {section === 'newsletter'
              ? 'Audience & delivery'
              : section === 'automations'
                ? 'Team reminders'
                : section === 'backups'
                  ? 'Encrypted snapshots'
                  : 'Queue activity'}
          </h2>
        </div>
        {info.counts && (
          <div className={styles.totals}>
            {!info.counts.length && (
              <p>{section === 'jobs' ? 'No background jobs yet.' : 'No newsletter signups yet.'}</p>
            )}
            {info.counts.map((c) => (
              <div key={c.state}>
                <strong>{c.total.toLocaleString()}</strong>
                <span>{c.state}</span>
              </div>
            ))}
          </div>
        )}
        {section === 'newsletter' && (
          <p>
            {ready
              ? 'Only confirmed subscribers receive approved campaigns.'
              : 'Delivery paused. Set up HTTPS, SMTP and the newsletter key before enabling signups.'}
          </p>
        )}
        {section === 'automations' && (
          <p>
            Match new records and send one internal notification per record. A paused rule can catch up when
            reactivated.
          </p>
        )}
        {section === 'backups' && (
          <p>
            {ready
              ? 'Database and uploads are encrypted and verified before retention runs.'
              : 'Set BACKUP_DIR and BACKUP_KEY on the server to enable private snapshots.'}
          </p>
        )}
        <small>
          Last worker check-in ·{' '}
          {worker.heartbeat ? when(worker.heartbeat) : 'Waiting for the first scheduled run'}
        </small>
      </section>
      {section === 'newsletter' && (
        <>
          <div className="row">
            {['campaigns', 'newsletter'].map((k) => (
              <button
                key={k}
                className={'btn ' + (tab === k ? 'primary' : '')}
                aria-pressed={tab === k}
                onClick={() => select(k)}
              >
                {k === 'newsletter' ? 'Subscribers' : 'Campaigns'}
              </button>
            ))}
          </div>
          <DataTable
            key={tab}
            section={tab}
            version={version}
            actions={(row) =>
              tab === 'campaigns' ? (
                <button className="btn" onClick={() => inspect(row.id)}>
                  Review
                </button>
              ) : (
                <div className="row">
                  <button className="btn" onClick={() => details(row.id)}>
                    Tags & consent
                  </button>
                  {can('newsletter.edit') && row.state !== 'suppressed' && (
                    <button
                      className="btn"
                      onClick={() =>
                        perform(
                          'suppress',
                          { id: row.id },
                          'Block newsletter email to this address, including future signups?',
                        )
                      }
                    >
                      Suppress
                    </button>
                  )}
                </div>
              )
            }
          />
        </>
      )}
      {section === 'automations' && (
        <div className={styles.rules}>
          {!info.rules.length && (
            <section className="panel stack">
              <h2>Set a reminder</h2>
              <p>Try a five-minute reminder for a chat waiting for a specialist.</p>
            </section>
          )}
          {info.rules.map((rule) => (
            <article className="panel stack" key={rule.id}>
              <div className="row spread">
                <strong>{info.events[rule.event]}</strong>
                <small>{rule.enabled ? 'Active' : 'Paused'}</small>
              </div>
              <p>{rule.label}</p>
              <small>
                After {rule.minutes} min · {rule.runs} reminders
              </small>
              <div className="row">
                <button className="btn" onClick={() => perform('preview', { id: rule.id })}>
                  Preview
                </button>
                {can('automations.publish') && (
                  <button
                    className="btn primary"
                    disabled={sending}
                    onClick={() =>
                      perform(
                        'toggle',
                        { id: rule.id },
                        rule.enabled
                          ? 'Pause this rule?'
                          : 'Start internal reminders for records matching this rule?',
                      )
                    }
                  >
                    {rule.enabled ? 'Pause' : 'Enable'}
                  </button>
                )}
                {can('automations.delete') && (
                  <button
                    className="btn"
                    onClick={() => perform('delete', { id: rule.id }, 'Remove this reminder rule?')}
                  >
                    Delete
                  </button>
                )}
              </div>
            </article>
          ))}
        </div>
      )}
      {section === 'jobs' && (
        <>
          <p>
            Unconfirmed submissions need a provider check before retrying. Only failed backups can be requeued
            here.
          </p>
          <DataTable
            section="jobs"
            version={version}
            actions={(row) =>
              row.kind === 'backup' && row.state === 'failed' ? (
                <button
                  className="btn"
                  onClick={() => perform('retry', { id: row.id }, 'Retry this failed snapshot?')}
                >
                  Retry
                </button>
              ) : null
            }
          />
        </>
      )}
      {section === 'backups' && (
        <>
          <form className="panel stack" noValidate onSubmit={(e) => save('schedule', e)}>
            <h2>Schedule & retention</h2>
            <div className={styles.fields}>
              <label>
                Frequency
                <select className="field" name="cadence" defaultValue={worker.cadence}>
                  {['off', 'daily', 'weekly', 'monthly'].map((k) => (
                    <option key={k} value={k}>
                      {k[0].toUpperCase() + k.slice(1)}
                    </option>
                  ))}
                </select>
              </label>
              <label>
                Snapshots to keep
                <input
                  className="field"
                  type="number"
                  name="keep"
                  min="2"
                  max="90"
                  defaultValue={worker.keep_count}
                />
              </label>
              <button className="btn primary" disabled={sending}>
                Save schedule
              </button>
            </div>
            <small>Older archives are removed after a verified backup. Keep a separate off-site copy.</small>
          </form>
          <section className="panel stack">
            <h2>Recovery library</h2>
            {!info.files.length && <p>Your verified snapshots will appear here.</p>}
            {info.files.map((file) => (
              <article className="row spread" key={file.name}>
                <div>
                  <strong>{file.name}</strong>
                  <p>{(file.size / 1048576).toFixed(2)} MB</p>
                </div>
                <a
                  className="btn"
                  href={'/api/v1/admin/studio/backups/' + encodeURIComponent(file.name)}
                  download
                >
                  <Download size={16} />
                  Download
                </a>
              </article>
            ))}
            <p className="row">
              <ShieldCheck size={18} /> Restore from the server CLI into private staging before switching
              data.
            </p>
          </section>
        </>
      )}
      {panel === 'profile' && subscriber && (
        <Modal title="Tags & consent" close={close}>
          <form className={'stack ' + styles.form} noValidate onSubmit={(e) => save('tags', e)}>
            <input type="hidden" name="id" value={subscriber.id} />
            <label>
              Subscriber tags
              <input
                name="tags"
                className="field"
                placeholder="design, partners"
                defaultValue={subscriber.tags.join(', ')}
                disabled={!can('newsletter.edit')}
              />
            </label>
            <small>Separate up to 12 tags with commas. Tags never change consent.</small>
            {formError && <p role="alert">{formError}</p>}
            {can('newsletter.edit') && (
              <button className="btn primary" disabled={sending}>
                Save tags
              </button>
            )}
            <h3>Consent history</h3>
            {!subscriber.history.length && <p>No consent events recorded yet.</p>}
            {subscriber.history.map((entry, index) => (
              <div key={index} className="row spread">
                <strong>{entry.event}</strong>
                <small>
                  {entry.segment} · {when(entry.occurred)}
                </small>
              </div>
            ))}
          </form>
        </Modal>
      )}
      {panel === 'draft' && (
        <Modal title="Campaign draft" close={close}>
          <form className={'stack ' + styles.form} noValidate onSubmit={(e) => save('draft', e)}>
            <label>
              Subject
              <input className="field" name="subject" maxLength={160} defaultValue={item?.subject} />
            </label>
            <label>
              Subject B (optional)
              <input className="field" name="alternate" maxLength={160} defaultValue={item?.alternate} />
            </label>
            <small>Add a second subject to split the audience into two test groups.</small>
            <label>
              Audience
              <select className="field" name="segment" defaultValue={item?.segment || ''}>
                <option value="">All confirmed addresses</option>
                {info.segments.map((s) => (
                  <option key={s}>{s}</option>
                ))}
              </select>
            </label>
            <label>
              Required tag (optional)
              <input className="field" name="tag" maxLength={40} defaultValue={item?.tag} />
            </label>
            <label>
              Message
              <textarea className="field" rows={7} name="body" maxLength={12000} defaultValue={item?.body} />
            </label>
            <label>
              Send time in your time zone (optional)
              <input type="datetime-local" className="field" name="scheduled" />
            </label>
            <small>Saving a draft never sends email. A separate approval schedules delivery.</small>
            {formError && <p role="alert">{formError}</p>}
            <button className="btn primary" disabled={sending}>
              Save draft
            </button>
          </form>
        </Modal>
      )}
      {panel === 'review' && item && (
        <Modal title="Review campaign" close={close}>
          <div className="stack">
            <small>
              {item.segment || 'All confirmed addresses'}
              {item.tag && ' · ' + item.tag} · {item.scheduled ? when(item.scheduled) : 'On approval'} ·{' '}
              {item.state}
            </small>
            <div className={styles.preview}>
              <strong>Creatsify</strong>
              <h3>
                {item.alternate && 'A · '}
                {item.subject}
              </h3>
              {item.alternate && <h3>B · {item.alternate}</h3>}
              <p>{item.body}</p>
              <small>Unsubscribe from studio updates</small>
            </div>
            {item.state !== 'draft' && (
              <p>
                {item.sent} submitted to SMTP · {item.recipients} scheduled
              </p>
            )}
            {item.results.map((r) => (
              <section key={r.variant} className={'stack ' + styles.result}>
                <strong>
                  {item.alternate ? 'Subject ' + r.variant : 'Delivery report'} · {r.recipients} scheduled
                </strong>
                <p>
                  {r.submitted} submitted · {r.skipped} skipped · {r.issues} issues
                </p>
                <small>
                  Verified events · {r.delivered} delivered · {r.conversions} conversions · {r.bounces}{' '}
                  bounced · {r.complaints} complaints
                </small>
              </section>
            ))}
            {item.results.length > 0 && (
              <small>
                Delivery and conversion counts require a signed provider feed. Zero means no event recorded.
              </small>
            )}
            {item.issues.map((job) => (
              <section key={job.id} className={'stack ' + styles.result}>
                <strong>
                  Job #{job.id} · subscriber #{job.recipient} · {job.state}
                </strong>
                <small>{job.updated} · Check your SMTP log before changing this result.</small>
                {can('newsletter.send') && (
                  <div className="row">
                    {(job.state === 'uncertain'
                      ? ['submitted', 'failed']
                      : item.state === 'cancelled'
                        ? []
                        : ['retry']
                    ).map((decision) => (
                      <button
                        key={decision}
                        disabled={sending}
                        className="btn"
                        onClick={() =>
                          perform(
                            'resolve',
                            { id: job.id, decision },
                            decision === 'retry'
                              ? 'Requeue this confirmed failure with a new consent check?'
                              : 'Has your provider verified this outcome as ' + decision + '?',
                          )
                        }
                      >
                        {decision === 'retry' ? 'Retry failed job' : 'Mark ' + decision}
                      </button>
                    ))}
                  </div>
                )}
              </section>
            ))}
            {formError && <p role="status">{formError}</p>}
            <div className="row">
              {can('newsletter.create') && (
                <button
                  className="btn"
                  onClick={() => {
                    issue('');
                    show('draft');
                  }}
                >
                  Use as template
                </button>
              )}
              {can('newsletter.send') && (
                <>
                  <button
                    className="btn"
                    disabled={!ready || sending}
                    onClick={() =>
                      perform('test', { id: item.id }, 'Send a preview to your own account email?')
                    }
                  >
                    Send test
                  </button>
                  {item.alternate && (
                    <button
                      className="btn"
                      disabled={!ready || sending}
                      onClick={() =>
                        perform(
                          'test',
                          { id: item.id, variant: 'B' },
                          'Send subject B to your own account email?',
                        )
                      }
                    >
                      Test subject B
                    </button>
                  )}
                  {item.state === 'draft' && (
                    <button
                      className="btn primary"
                      disabled={!ready || sending}
                      onClick={() =>
                        perform(
                          'approve',
                          { id: item.id },
                          'Approve email delivery to the selected confirmed subscribers?',
                        )
                      }
                    >
                      Approve delivery
                    </button>
                  )}
                  {item.state === 'approved' && (
                    <button
                      className="btn"
                      disabled={sending}
                      onClick={() =>
                        perform('cancel', { id: item.id }, 'Stop deliveries that have not started?')
                      }
                    >
                      Stop campaign
                    </button>
                  )}
                </>
              )}
            </div>
          </div>
        </Modal>
      )}
      {panel === 'add' && (
        <Modal title="New reminder" close={close}>
          <form className={'stack ' + styles.form} noValidate onSubmit={(e) => save('add', e)}>
            <label>
              When
              <select className="field" name="event">
                {Object.entries(info.events).map(([k, v]) => (
                  <option key={k} value={k}>
                    {v}
                  </option>
                ))}
              </select>
            </label>
            <label>
              Minimum record age in minutes
              <input className="field" name="minutes" type="number" min="0" max="43200" defaultValue="5" />
            </label>
            <label>
              Internal notification
              <input className="field" name="label" maxLength={120} placeholder="Review the support queue" />
            </label>
            {formError && <p role="alert">{formError}</p>}
            <button className="btn primary" disabled={sending}>
              Save paused rule
            </button>
          </form>
        </Modal>
      )}
    </div>
  );
}
