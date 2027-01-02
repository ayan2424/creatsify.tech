import { useEffect, useState } from 'react';
import { api, useDesk } from './client';
type Slot = { starts: number; topic: string; company: string; name: string; discovery_id?: number; email?: string };
type AvailabilityData = {
  slots: Slot[];
  ready: boolean;
  capacity: { openings: number; start_day: string; expires: number } | null;
};
export function Availability() {
  const { user, confirm } = useDesk();
  const [{ slots, ready, capacity }, set] = useState<AvailabilityData>({ slots: [], ready: false, capacity: null }),
    [note, show] = useState(''),
    [busy, wait] = useState(false);
  const path = '/portal-slots';
  useEffect(() => {
    if (user.role === 'super_admin')
      api(path)
        .then(set)
        .catch((e) => show(e.message));
  }, [user.role]);
  if (user.role !== 'super_admin') return null;
  async function change(kind: string, starts = 0, extra = {}) {
    if (kind === 'withdraw' && !(await confirm('Withdraw this open time?'))) return;
    wait(true);
    show('');
    try {
      set(await api(path, { kind, starts, ...extra }));
    } catch (e) {
      show((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <details className="panel">
      <summary>Meeting calendar · {slots.filter((s) => (s.name || s.discovery_id)).length} booked</summary>
      <div className="stack">
        <small>{ready ? 'Discovery links enabled' : 'Discovery links paused · check configuration, secure email and worker'}</small>
        <small>
          Publish 30-minute appointments in your local time ·{' '}
          {Intl.DateTimeFormat().resolvedOptions().timeZone}
        </small>
        <form
          className="row"
          onSubmit={(e) => {
            e.preventDefault();
            change('publish', new Date(String(new FormData(e.currentTarget).get('date'))).getTime() / 1000);
          }}
        >
          <input className="field" aria-label="Appointment time" type="datetime-local" name="date" required />
          <button className="btn primary" disabled={busy}>
            Publish slot
          </button>
        </form>
        {note && <p role="alert">{note}</p>}
        <h3>Project starts</h3>
        <small>Shown on Contact until expiry. Meeting slots are managed separately.</small>
        {capacity && <div className="row spread">
          <strong>{capacity.openings} from {capacity.start_day} · expires {new Date(capacity.expires * 1000).toLocaleString()}</strong>
          <button className="btn" disabled={busy} onClick={() => change('hide_capacity')}>Hide availability</button>
        </div>}
        <form className="row" onSubmit={e => {
          e.preventDefault();
          const data = new FormData(e.currentTarget);
          change('capacity', 0, {
            openings: data.get('openings'), start_day: data.get('day'),
            expires: new Date(String(data.get('expires'))).getTime() / 1000,
          });
        }}>
          <label>Openings<input className="field" name="openings" type="number" min="1" max="99" required /></label>
          <label>Start date<input className="field" name="day" type="date" required /></label>
          <label>Hide after (local)<input className="field" name="expires" type="datetime-local" required /></label>
          <button className="btn primary" disabled={busy}>Publish capacity</button>
        </form>
        <h3>Upcoming meetings</h3>
        {slots.map((s) => (
          <div className="row spread" key={s.starts}>
            <strong>{new Date(s.starts * 1000).toLocaleString()}</strong>
            {s.name || s.discovery_id ? (
              <span>
                {s.company || s.name} · {s.topic}
                {s.discovery_id && <> · Inquiry #{s.discovery_id} · {s.email}</>}
              </span>
            ) : (
              <button className="btn" disabled={busy} onClick={() => change('withdraw', s.starts)}>
                Withdraw
              </button>
            )}
          </div>
        ))}
      </div>
    </details>
  );
}
