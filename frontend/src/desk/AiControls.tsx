'use client';
import { useState } from 'react';
import { api, useDesk } from './client';
import styles from './Settings.module.css';

export type AiState = {
  provider: string;
  model: string;
  models: string[];
  daily: number;
  used: number;
  tokens: number;
  fallbacks: number;
  configured: boolean;
};
export function AiControls({ data, refresh }: { data: AiState; refresh: () => void }) {
  const { toast, confirm } = useDesk();
  const [provider, select] = useState(data.provider),
    [model, choose] = useState(data.model);
  const [daily, limit] = useState(String(data.daily)),
    [busy, wait] = useState(false);
  const [error, fail] = useState('');
  async function save() {
    if (busy || !(await confirm('Update the shared rewrite budget? External requests may incur charges.')))
      return;
    wait(true);
    fail('');
    try {
      await api('/integrations/ai/policy', { provider, model, daily });
      toast('Rewrite policy saved');
      refresh();
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <div className={'stack ' + styles.job}>
      <strong>Staff rewrite budget</strong>
      <div className="row spread">
        <span>
          {data.used} / {data.daily} calls today
        </span>
        <span>{data.tokens} reported tokens</span>
      </div>
      <progress
        aria-label="Daily requests"
        style={{ width: '100%' }}
        max={Number(data.daily) || 1}
        value={Math.min(data.daily, data.used)}
      />
      <small>{data.fallbacks} unsuccessful requests · Resets at midnight UTC</small>
      <div className={styles.grid}>
        <label>
          Provider
          <select className="field" value={provider} onChange={(e) => select(e.target.value)}>
            <option value="local">Local guide</option>
            <option value="openai">OpenAI</option>
          </select>
        </label>
        <label>
          Daily call limit
          <input
            className="field"
            value={daily}
            inputMode="numeric"
            onChange={(e) => limit(e.target.value)}
          />
        </label>
      </div>
      {provider === 'openai' && (
        <label>
          Model
          <select className="field" value={model} onChange={(e) => choose(e.target.value)}>
            {data.models.map((m) => (
              <option key={m}>{m}</option>
            ))}
          </select>
        </label>
      )}
      {provider === 'openai' && !data.configured && (
        <small>Set the server key and enable PHP cURL to connect. Local replies remain available.</small>
      )}
      <small>
        Only approved public service copy can leave the server. Client messages stay local. Zero blocks
        external calls.
      </small>
      {error && <p role="alert">{error}</p>}
      <button className="btn primary" disabled={busy || !/^\d{1,5}$/.test(daily)} onClick={save}>
        Save rewrite policy
      </button>
    </div>
  );
}
