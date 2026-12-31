'use client';
import { AiControls, type AiState } from './AiControls';
import { ChannelControls, type DeliveryHealth } from './ChannelControls';
import { PaymentSettings } from './Payments';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { ArrowUpRight, RefreshCw, Send, LockKeyhole } from 'lucide-react';
import { api, useDesk } from './client';
import { Failure, Skeleton } from './Controls';
import styles from './Settings.module.css';

type Fields = Record<string, string>;
type Preferences = {
  values: Record<string, Fields>;
  secrets: Record<string, boolean>;
  options: Record<string, string[]>;
};
type Job = {
  id: number;
  channel: string;
  event_name: string;
  record_id: number;
  state: string;
  attempts: number;
  next_at: string | null;
  updated_at: string;
};
type Status = {
  enabled: boolean;
  worker: { heartbeat: string; age: number } | null;
  pending: { jobs: number; oldest: string | null };
  channels: Record<string, [string, string, string | null]>;
  activity: Fields;
  accepted: Fields;
  ai: AiState;
  delivery: Record<string, DeliveryHealth>;
  jobs: Job[];
};
const titles: Fields = {
  general: 'General',
  appearance: 'Appearance',
  founder: 'Founder',
  mail: 'Email',
  sms: 'SMS',
  whatsapp: 'WhatsApp',
  custom_code: 'Custom code',
  site_name: 'Studio name',
  meta_description: 'Site description',
  smtp_encryption: 'Encryption',
  smtp_host: 'SMTP host',
  smtp_port: 'Port',
  smtp_user: 'Username',
  smtp_pass: 'Password',
  smtp_from_email: 'Sender email',
  smtp_from_name: 'Sender name',
  sms_pak_api_key: 'Regional API key',
  sms_pak_sender: 'Regional sender',
  sms_twilio_sid: 'Twilio account SID',
  sms_twilio_token: 'Twilio account token',
  sms_twilio_from: 'Twilio sender',
  sms_admin_phone: 'SMS alert recipient',
  sms_gateway: 'Gateway',
  wa_phone_number_id: 'Meta phone number ID',
  wa_admin_notification_phone: 'WhatsApp alert recipient',
  wa_auto_reply_enabled: 'Automatic replies',
  wa_access_token: 'Access token',
  wa_verify_token: 'Webhook verification token',
  founder_github: 'GitHub URL',
  founder_linkedin: 'LinkedIn URL',
  custom_css: 'Custom CSS',
  whatsapp_number: 'Public WhatsApp number',
  whatsapp_visibility: 'Show owner-confirmed WhatsApp',
  business_hours: 'Business hours and time zone',
  studio_linkedin: 'Studio LinkedIn URL',
  studio_instagram: 'Studio Instagram URL',
  dark_mode_default: 'Default theme',
  header_menu: 'Menu order (comma-separated page names)',
  footer_credit: 'Footer credit',
  site_logo_light: 'Light theme logo',
};
const notes: Fields = {
  general:
    'Confirm ownership before publishing WhatsApp. Use the country code. Leave unavailable channels blank.',
  founder: 'Manage founder details and public profile links.',
  appearance:
    'Use local logo paths. Choose menu order and visibility with home, services, portfolio, packages, software, reviews, about. Leave blank to restore all.',
  custom_code: 'Stored for compatibility. The Next.js site does not execute custom scripts or styles.',
  mail: 'Leave passwords blank to keep existing credentials. Changing the SMTP host clears the old password.',
  sms: 'Use international numbers. Enter the Twilio token when updating the account SID.',
  whatsapp: 'Use the numeric phone number ID from Meta. Keep webhook signing keys on the server.',
};
const optionNames: Fields = {
  tls: 'STARTTLS',
  ssl: 'SSL',
  pakistan: 'Regional gateway',
  twilio: 'Twilio',
  0: 'Off',
  1: 'On',
};
const label = (name: string) =>
  titles[name] || name.replaceAll('_', ' ').replace(/^./, (c) => c.toUpperCase());
const errorText = (e: unknown) => (e instanceof Error ? e.message : 'Please retry.');

function SettingsForm() {
  const { user, toast, confirm } = useDesk();
  const [config, set] = useState<Preferences>(),
    [revision, reload] = useState(0),
    [error, fail] = useState('');
  const [draft, edit] = useState<Fields>({}),
    [group, go] = useState('general');
  const [busy, wait] = useState(false),
    [email, address] = useState(user.email);
  useEffect(() => {
    let current = true;
    fail('');
    api<Preferences>('/settings')
      .then((data) => {
        if (!current) return;
        const tab = new URLSearchParams(location.search).get('tab');
        if (tab && Object.hasOwn(data.values, tab)) go(tab);
        set(data);
      })
      .catch((e) => {
        if (current) fail(errorText(e));
      });
    return () => {
      current = false;
    };
  }, [revision]);
  useEffect(() => {
    function change() {
      const tab = new URLSearchParams(location.search).get('tab') || 'general';
      if (config && Object.hasOwn(config.values, tab)) {
        edit({});
        go(tab);
      }
    }
    window.addEventListener('popstate', change);
    return () => window.removeEventListener('popstate', change);
  }, [config]);
  if (!config) return error ? <Failure message={error} retry={() => reload((r) => r + 1)} /> : <Skeleton />;
  const values = config.values[group];
  const dirty = Object.keys(draft).length > 0;

  async function select(tab: string) {
    if (tab === group || (dirty && !(await confirm('Discard changes to this group?')))) return;
    edit({});
    go(tab);
    fail('');
    history.pushState(history.state, '', '?tab=' + tab);
  }

  async function submit(test: boolean) {
    if (busy) return;
    if (
      test &&
      !(await confirm('Send one diagnostic email to ' + email + ' using your saved SMTP settings?'))
    )
      return;
    wait(true);
    fail('');
    try {
      const result = await api<{ message: string }>(
        test ? '/settings/test-email' : '/settings',
        test ? { email } : { group, values: draft },
      );
      toast(result.message);
      if (!test) {
        edit({});
        set(undefined);
        reload((r) => r + 1);
      }
    } catch (e) {
      fail(errorText(e));
    } finally {
      wait(false);
    }
  }

  function update(key: string, raw: string) {
    edit((previous) => {
      const changed = { ...previous };
      if (raw === values[key]) delete changed[key];
      else changed[key] = raw;
      return changed;
    });
  }

  return (
    <div className="stack">
      <header className="row spread">
        <h1>Studio settings</h1>
        <Link href="/admin/integrations" className="btn">
          Integrations <ArrowUpRight size={15} />
        </Link>
      </header>
      <nav className="row" aria-label="Settings groups">
        {Object.keys(config.values).map((k) => (
          <button
            key={k}
            aria-pressed={group === k}
            className={'btn ' + (group === k ? 'primary' : '')}
            disabled={busy}
            onClick={() => select(k)}
          >
            {label(k)}
          </button>
        ))}
      </nav>
      <form
        className="panel stack"
        noValidate
        onSubmit={(e) => {
          e.preventDefault();
          void submit(false);
        }}
      >
        <div className="row spread">
          <h2>{label(group)}</h2>
          <button className="btn primary" disabled={!dirty || busy}>
            Save changes
          </button>
        </div>
        <p>{notes[group]}</p>
        <div className={styles.grid}>
          {Object.entries(values).map(([key, original]) => {
            const secret = Object.hasOwn(config.secrets, key);
            const multi = group === 'custom_code' || ['founder_bio', 'meta_description'].includes(key);
            const options = config.options[key];
            const attrs = {
              id: key,
              name: key,
              className: 'field',
              value: draft[key] ?? original,
              disabled: busy,
            };
            return (
              <label key={key} className={multi ? styles.full : undefined}>
                <span className="row">
                  {secret && <LockKeyhole size={14} />}
                  {label(key)}
                </span>
                {options ? (
                  <select {...attrs} onChange={(e) => update(key, e.target.value)}>
                    {!options.includes(original) && (
                      <option value={original} disabled>
                        Choose an option
                      </option>
                    )}
                    {options.map((v) => (
                      <option key={v} value={v}>
                        {key === 'dark_mode_default' ? (v === '1' ? 'Dark' : 'Light') : optionNames[v] || v}
                      </option>
                    ))}
                  </select>
                ) : multi ? (
                  <textarea {...attrs} rows={4} onChange={(e) => update(key, e.target.value)} />
                ) : (
                  <input
                    {...attrs}
                    type={secret ? 'password' : key.endsWith('email') ? 'email' : 'text'}
                    autoComplete={secret ? 'new-password' : 'off'}
                    spellCheck={false}
                    placeholder={
                      secret
                        ? config.secrets[key]
                          ? 'Saved · enter to replace'
                          : 'Not configured'
                        : undefined
                    }
                    onChange={(e) => update(key, e.target.value)}
                  />
                )}
              </label>
            );
          })}
        </div>
        {error && <p role="alert">{error}</p>}
      </form>
      {group === 'mail' && (
        <form
          className="panel stack"
          noValidate
          onSubmit={(e) => {
            e.preventDefault();
            void submit(true);
          }}
        >
          <h2>Test delivery</h2>
          <p>Save your SMTP settings before sending a test.</p>
          <div className="row">
            <input
              aria-label="Test recipient"
              type="email"
              className="field"
              value={email}
              onChange={(e) => address(e.target.value)}
            />
            <button className="btn" disabled={!email || busy || dirty}>
              <Send size={15} />
              Send test
            </button>
          </div>
        </form>
      )}
    </div>
  );
}

function IntegrationHealth() {
  const [info, set] = useState<Status>(),
    [revision, reload] = useState(0),
    [error, fail] = useState(''),
    [busy, wait] = useState(false);
  const { toast, confirm } = useDesk();
  function refresh() {
    reload((n) => n + 1);
  }
  useEffect(() => {
    let live = true;
    fail('');
    api<Status>('/integrations')
      .then((data) => {
        if (live) set(data);
      })
      .catch((e) => {
        if (live) fail(errorText(e));
      });
    return () => {
      live = false;
    };
  }, [revision]);
  if (error) return <Failure message={error} retry={refresh} />;
  if (!info) return <Skeleton />;
  const { enabled, pending, worker } = info;
  const overdue = enabled && (!worker || worker.age > 180);

  async function resume(job: Job) {
    if (busy || !(await confirm('Requeue this paused staff alert for the next worker run?'))) return;
    wait(true);
    try {
      const { message } = await api<{ message: string }>('/integrations/' + job.id + '/resume', {});
      toast(message);
      refresh();
    } catch (e) {
      toast(errorText(e));
    } finally {
      wait(false);
    }
  }

  return (
    <div className="stack">
      <header className="row spread">
        <h1>Integrations</h1>
        <button className="btn" onClick={refresh}>
          <RefreshCw size={15} />
          Refresh
        </button>
      </header>
      <section className="panel stack">
        <div className="row spread">
          <h2>Staff notifications</h2>
          <b>{!enabled ? 'Inline alerts' : overdue ? 'Worker overdue' : 'Worker active'}</b>
        </div>
        <div className="row spread">
          <p>Last run · {worker?.heartbeat || 'No runs yet'}</p>
          <p>Pending · {pending.jobs}</p>
          <p>Oldest pending · {pending.oldest || '—'}</p>
        </div>
        {overdue ? (
          <p role="alert">Check the one-minute aaPanel cron for tools/staff-alerts.php.</p>
        ) : (
          !enabled && pending.jobs > 0 && <p role="alert">Queued jobs are on hold while the worker is off.</p>
        )}
      </section>
      <h2>Channels</h2>
      <p>Limits apply to inbox replies. Staff alerts, account emails and newsletters run separately.</p>
      <div className={styles.grid}>
        {Object.entries(info.channels).map(([key, [name, status, tab]]) => (
          <section className="panel stack" key={key}>
            <div className="row spread">
              <h3>{name}</h3>
              {tab && (
                <Link className="btn" href={'/admin/settings?tab=' + tab}>
                  Configure
                </Link>
              )}
            </div>
            <p>{status}</p>
            {key === 'ai' && info.ai && (
              <AiControls
                key={info.ai.provider + info.ai.model + info.ai.daily}
                data={info.ai}
                refresh={refresh}
              />
            )}
            {info.activity[key] && <small>Latest message · {info.activity[key]}</small>}
            {info.delivery?.[key] && (
              <ChannelControls
                key={key + info.delivery[key].mode + info.delivery[key].quota}
                channel={key}
                data={info.delivery[key]}
                refresh={refresh}
              />
            )}
            {info.accepted[key] && <small>Last worker submission · {info.accepted[key]}</small>}
          </section>
        ))}
      </div>
      <section className="panel stack">
        <h2>Staff alert queue</h2>
        <p>
          Showing up to 50 recent jobs, with paused or uncertain outcomes first. Confirm uncertain results
          with your provider before resending.
        </p>
        {!info.jobs.length && <p>No queued alerts yet.</p>}
        {info.jobs.map((job) => (
          <article key={job.id} className={'row spread ' + styles.job}>
            <div>
              <strong>
                {label(job.event_name)} #{job.record_id}
              </strong>
              <p>
                {label(job.channel)} · {job.state}
              </p>
            </div>
            <div>
              <p>{job.attempts} attempts</p>
              <small>{job.next_at ? 'Next run · ' + job.next_at : 'Updated · ' + job.updated_at}</small>
            </div>
            {enabled && job.state === 'paused' && (
              <button className="btn" disabled={busy} onClick={() => resume(job)}>
                Resume
              </button>
            )}
          </article>
        ))}
      </section>
    </div>
  );
}

export default function Settings({ section }: { section: string }) {
  return section === 'integrations' ? (
    <div className="stack">
      <IntegrationHealth />
      <PaymentSettings />
    </div>
  ) : (
    <SettingsForm />
  );
}
