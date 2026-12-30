import { useEffect, useState } from 'react';
import { api, useDesk } from './client';
type Slot = { starts: number; topic: string; company: string; name: string };
export function Availability() {
  const { user, confirm } = useDesk();
  const [slots, set] = useState<Slot[]>([]),
    [note, show] = useState(''),
    [busy, wait] = useState(false);
  const path = '/portal-slots';
  useEffect(() => {
    if (user.role === 'super_admin')
      api(path)
        .then((d) => set(d.slots))
        .catch((e) => show(e.message));
  }, [user.role]);
  if (user.role !== 'super_admin') return null;
  async function change(kind: string, starts: number) {
    if (kind === 'withdraw' && !(await confirm('Withdraw this open time?'))) return;
    wait(true);
    show('');
    try {
      set((await api(path, { kind, starts })).slots);
    } catch (e) {
      show((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <details className="panel">
      <summary>Meeting calendar · {slots.filter((s) => s.name).length} booked</summary>
      <div className="stack">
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
        {slots.map((s) => (
          <div className="row spread" key={s.starts}>
            <strong>{new Date(s.starts * 1000).toLocaleString()}</strong>
            {s.name ? (
              <span>
                {s.company || s.name} · {s.topic}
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
