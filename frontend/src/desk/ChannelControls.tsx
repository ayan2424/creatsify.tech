'use client';
import { useState } from 'react';
import { api, useDesk } from './client';
import { ShieldCheck, Activity } from 'lucide-react';
import styles from './Settings.module.css';

type Hold = { id: number; hint: string; created_at: string; units: number };
export type DeliveryHealth = {
  mode: string;
  quota: number;
  used: number;
  submitted: number;
  failed: number;
  estimated: string | null;
  last: string | null;
  webhook: string | null;
  result: string | null;
  checked: string | null;
  holds: Hold[];
};
const setup: Record<string, string> = {
  email:
    'Save an SMTP host, encrypted port and sender in Email. Verify with a test email. Use the signed relay for replies and bounce reports.',
  sms: 'Choose Twilio or the regional gateway. Verify the sender and configure the signed inbound callback. Each segment counts as one unit.',
  whatsapp:
    'Connect the Meta phone ID and access token. Configure the webhook secret and approved template names on the server.',
};
export function ChannelControls({
  channel,
  data,
  refresh,
}: {
  channel: string;
  data: DeliveryHealth;
  refresh: () => void;
}) {
  const { confirm, toast } = useDesk();
  const [busy, setBusy] = useState(false);
  const [quota, setQuota] = useState(String(data.quota));
  const [mode, setMode] = useState(data.mode);
  const [error, fail] = useState('');
  async function submit(action: string, id?: number) {
    if (busy) return;
    if (
      action !== 'test' &&
      !(await confirm(
        id
          ? action === 'submitted'
            ? 'Provider confirmed acceptance? This will keep the original send and unlock the recipient.'
            : 'Provider confirmed no acceptance? This allows a manual retry. No message will be sent now.'
          : 'Apply ' + mode + ' mode and the daily limit for this inbox channel?',
      ))
    )
      return;
    setBusy(true);
    fail('');
    try {
      const { message } = await api<{ message: string }>('/integrations/' + channel + '/control', {
        action,
        id,
        quota,
        mode,
      });
      toast(message);
      refresh();
    } catch (e) {
      fail((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className={'stack ' + styles.job}>
      <div className="row spread">
        <strong>Inbox · {data.mode}</strong>
        <span>
          {data.used} / {Number(data.quota) || '∞'} units today
        </span>
      </div>
      <div className="row spread">
        <span>
          {data.submitted} submitted · {data.failed} failed
        </span>
        <span>
          {data.estimated === null ? 'Cost unavailable' : 'Est. $' + Number(data.estimated).toFixed(4)}
        </span>
      </div>
      <small>Last submission · {data.last || 'None'}</small>
      <small>Last inbound or receipt · {data.webhook || 'None recorded'}</small>
      <div className={styles.grid}>
        <label>
          Inbox mode
          <select
            aria-label={channel + ' mode'}
            className="field"
            value={mode}
            disabled={busy}
            onChange={(e) => setMode(e.target.value)}
          >
            {['live', 'paused', 'sandbox', 'disabled'].map((m) => (
              <option key={m}>{m}</option>
            ))}
          </select>
        </label>
        <label>
          Daily units
          <input
            aria-label={channel + ' daily units'}
            className="field"
            inputMode="numeric"
            value={quota}
            disabled={busy}
            onChange={(e) => setQuota(e.target.value)}
          />
        </label>
      </div>
      <div className="row">
        <button
          className="btn primary"
          disabled={busy || !/^\d{1,7}$/.test(quota) || (mode === data.mode && quota === String(data.quota))}
          onClick={() => submit('save')}
        >
          Apply limits
        </button>
        <button
          className="btn"
          disabled={busy || data.mode === 'disabled' || data.mode !== mode}
          onClick={() => submit('test')}
        >
          <Activity size={15} />
          {data.mode === 'sandbox' ? 'Run simulation' : 'Check connection'}
        </button>
      </div>
      {data.result && (
        <small role="status">
          {data.result} · {data.checked}
        </small>
      )}
      {error && <p role="alert">{error}</p>}
      <details>
        <summary>Setup guide</summary>
        <p>{setup[channel]}</p>
        <p>
          Zero means unlimited. Only live mode submits inbox messages. Sandbox runs a local check. The
          connection test verifies TLS without logging in or sending a message.
        </p>
      </details>
      {data.holds.map((h) => (
        <section key={h.id} className={'stack ' + styles.job}>
          <strong>
            <ShieldCheck size={16} /> Verify dispatch #{h.id} · {h.hint}
          </strong>
          <span>
            {h.created_at} · {h.units} units
          </span>
          <p>Check the provider log first. Leave unconfirmed results on hold.</p>
          <div className="row">
            <button className="btn" disabled={busy} onClick={() => submit('submitted', h.id)}>
              Accepted
            </button>
            <button className="btn" disabled={busy} onClick={() => submit('failed', h.id)}>
              Rejected
            </button>
          </div>
        </section>
      ))}
    </div>
  );
}
