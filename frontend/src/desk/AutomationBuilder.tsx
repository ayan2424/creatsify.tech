'use client';
import { useState } from 'react';
import { ArrowRight, Clock3, History, Play, Plus, Workflow } from 'lucide-react';
import { api, useDesk } from './client';
import { Modal } from './Controls';
import styles from './Growth.module.css';

type Event = { title: string; filters: string[]; actions: string[] };
type Flow = {
  id: number;
  event: string;
  filter_name: string;
  minutes: number;
  action: string;
  body: string;
  enabled: number;
  pending: number;
  completed: number;
  issue: string;
  owner: number | null;
};
type Run = {
  id: number;
  flow_id: number;
  record_id: number;
  state: string;
  due: string;
  updated: string;
  attempts: number;
};
export type Flows = {
  catalog: Record<string, Event>;
  rules: Flow[];
  history: Run[];
  agents: { id: number; name: string }[];
};
const actions: Record<string, string> = {
  notify: 'Notify the team',
  assign: 'Assign inquiry',
  welcome: 'Send welcome email',
};
export function AutomationBuilder({ data, refresh }: { data: Flows; refresh: () => void }) {
  const { can, confirm, toast } = useDesk();
  const [open, show] = useState(false),
    [busy, wait] = useState(false),
    [error, fail] = useState('');
  const [event, choose] = useState(Object.keys(data.catalog)[0] || ''),
    [action, setAction] = useState('notify');
  const [preview, report] = useState('');
  const selected = data.catalog[event];
  async function change(command: string, params: Record<string, unknown>, question = '') {
    if (busy || (question && !(await confirm(question)))) return;
    wait(true);
    fail('');
    report('');
    try {
      const { message } = await api<{ message: string }>('/studio/automations', {
        ...params,
        action: command,
      });
      if (command === 'simulate') report(message);
      else {
        show(false);
        toast(message);
        refresh();
      }
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <div className="stack">
      <div className="row spread">
        <h2>Workflows</h2>
        {selected && can('automations.create') && (
          <button
            className="btn primary"
            onClick={() => {
              report('');
              fail('');
              show(true);
            }}
          >
            <Plus size={16} />
            New workflow
          </button>
        )}
      </div>
      {error && !open && <p role="alert">{error}</p>}
      {!selected && <p>Full module access is required to build a workflow.</p>}
      {selected && !data.rules.length && (
        <section className="panel stack">
          <Workflow size={24} />
          <h3>Start with a dry run</h3>
          <p>Choose a trigger and see how many records match. New workflows stay paused until approved.</p>
        </section>
      )}
      <div className={styles.rules}>
        {data.rules.map((rule) => (
          <article key={rule.id} className="panel stack">
            <div className="row spread">
              <strong>{data.catalog[rule.event].title}</strong>
              <small>{rule.enabled ? 'Active' : 'Paused'}</small>
            </div>
            <div className="row">
              <span>{rule.filter_name}</span>
              <ArrowRight size={14} />
              <Clock3 size={14} />
              {rule.minutes} min
              <ArrowRight size={14} />
              <strong>{actions[rule.action]}</strong>
            </div>
            {rule.action === 'assign' && (
              <p>
                Owner ·{' '}
                {data.agents.find((a) => Number(a.id) === Number(rule.owner))?.name || 'Check assignment'}
              </p>
            )}
            <p style={{ whiteSpace: 'pre-wrap' }}>{rule.body}</p>
            <small>
              {rule.pending} pending · {rule.completed} completed
            </small>
            {rule.issue && <p role="alert">{rule.issue}</p>}
            <div className="row">
              <button className="btn" disabled={busy} onClick={() => change('simulate', { id: rule.id })}>
                <Play size={14} />
                Dry run
              </button>
              {can('automations.publish') && (
                <button
                  className="btn primary"
                  disabled={busy}
                  onClick={() =>
                    change(
                      rule.enabled ? 'disable' : 'enable',
                      { id: rule.id },
                      rule.enabled
                        ? 'Pause this workflow and cancel all waiting runs?'
                        : rule.action === 'welcome'
                          ? 'Approve this email for new confirmed subscribers?'
                          : 'Activate for existing matches and future records?',
                    )
                  }
                >
                  {rule.enabled ? 'Pause' : 'Activate'}
                </button>
              )}
              {!rule.enabled && can('automations.delete') && (
                <button
                  className="btn"
                  disabled={busy}
                  onClick={() =>
                    change('archive', { id: rule.id }, 'Archive this paused workflow and keep its history?')
                  }
                >
                  Archive
                </button>
              )}
            </div>
          </article>
        ))}
      </div>
      {preview && !open && (
        <p role="status" className="panel">
          {preview}
        </p>
      )}
      <section className="panel stack">
        <div className="row">
          <History size={18} />
          <h2>Run history</h2>
        </div>
        {!data.history.length && <p>No runs recorded yet.</p>}
        {data.history.map((run) => (
          <div key={run.id} className="row spread">
            <div>
              <strong>
                Workflow #{run.flow_id} · Record #{run.record_id}
              </strong>
              <p>
                {run.state} · {run.attempts} attempts
              </p>
              <small>
                Due {run.due} UTC · Updated {run.updated} UTC
              </small>
            </div>
            {run.state === 'failed' && can('automations.publish') && (
              <button
                className="btn"
                disabled={busy}
                onClick={() =>
                  change(
                    'retryFlow',
                    { id: run.id },
                    'Retry after rechecking access, consent and conditions?',
                  )
                }
              >
                Retry
              </button>
            )}
          </div>
        ))}
      </section>
      {open && selected && (
        <Modal title="New workflow" close={() => show(false)}>
          <form
            className={'stack ' + styles.form}
            noValidate
            onChange={() => report('')}
            onSubmit={(e) => {
              e.preventDefault();
              const input = Object.fromEntries(new FormData(e.currentTarget));
              const button = (e.nativeEvent as SubmitEvent).submitter as HTMLButtonElement;
              change(button?.value === 'save' ? 'createFlow' : 'simulate', input);
            }}
          >
            <label>
              Trigger
              <select
                className="field"
                name="event"
                value={event}
                onChange={(e) => {
                  choose(e.target.value);
                  setAction('notify');
                }}
              >
                {Object.entries(data.catalog).map(([key, item]) => (
                  <option key={key} value={key}>
                    {item.title}
                  </option>
                ))}
              </select>
            </label>
            <div className={styles.fields}>
              <label>
                Condition
                <select className="field" key={event} name="filter_name">
                  {selected.filters.map((f) => (
                    <option key={f}>{f}</option>
                  ))}
                </select>
              </label>
              <label>
                Delay in minutes
                <input className="field" name="minutes" type="number" min="0" max="43200" defaultValue={15} />
              </label>
            </div>
            <label>
              Action
              <select
                className="field"
                name="effect"
                value={action}
                onChange={(e) => setAction(e.target.value)}
              >
                {selected.actions.map((k) => (
                  <option key={k} value={k}>
                    {actions[k]}
                  </option>
                ))}
              </select>
            </label>
            {action === 'assign' ? (
              <label>
                Assign to
                <select className="field" name="owner">
                  {data.agents.map((a) => (
                    <option key={a.id} value={a.id}>
                      {a.name}
                    </option>
                  ))}
                </select>
              </label>
            ) : (
              <label>
                {action === 'welcome' ? 'Welcome message' : 'Team reminder'}
                <textarea
                  key={action}
                  rows={3}
                  className="field"
                  name="body"
                  maxLength={action === 'welcome' ? 1500 : 120}
                />
              </label>
            )}
            <small>
              {action === 'welcome'
                ? 'Only new confirmed subscribers after activation. Includes unsubscribe.'
                : 'Existing matches are included. Keep private details out of shared alerts.'}{' '}
              The delay starts when the worker finds a match.
            </small>
            {preview && <p role="status">{preview}</p>}
            {error && <p role="alert">{error}</p>}
            <div className="row">
              <button className="btn" disabled={busy} value="test">
                Dry run
              </button>
              <button className="btn primary" disabled={busy} value="save">
                Save paused workflow
              </button>
            </div>
          </form>
        </Modal>
      )}
    </div>
  );
}
