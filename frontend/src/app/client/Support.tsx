import { useState } from 'react';
import { CalendarDays, Inbox } from 'lucide-react';
import { Action, Feed, label } from './Shared';
import { endpoint } from './session';
type Ticket = {
  id: number;
  subject: string;
  ticket_number: string;
  priority: string;
  status: string;
  description: string;
  rating: number;
  files: { id: number; name: string }[];
  messages: { author_name: string; message: string; created_at: string }[];
};
type Slot = { starts: number };
type Meeting = Slot & { topic: string; revision: number };
type Data = {
  tickets: Ticket[];
  page: number;
  pages: number;
  slots: Slot[];
  meetings: Meeting[];
  alerts: (Slot & { id: number; body: string })[];
  replies: { id: number; ticket: number; subject: string }[];
};
function local(time: number) {
  return new Date(time * 1000).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
}

function Calendar({ data: d, refresh }: { data: Data; refresh: () => void }) {
  const [changing, select] = useState<number>();
  const slots = (
    <label>
      Available appointments
      <select required name="starts" defaultValue="">
        <option value="" disabled>
          Choose a time
        </option>
        {d.slots.map((s) => (
          <option key={s.starts} value={s.starts}>
            {local(s.starts)}
          </option>
        ))}
      </select>
    </label>
  );
  function updated() {
    select(undefined);
    refresh();
  }
  return (
    <section className="card stack">
      <CalendarDays />
      <h2>Studio meetings</h2>
      <p>30 minutes · {Intl.DateTimeFormat().resolvedOptions().timeZone}</p>
      {d.meetings.map((m) => (
        <article key={m.starts}>
          <strong>{m.topic}</strong>
          <p>{local(m.starts)}</p>
          {changing === m.starts ? (
            <>
              <Action path="booking" done={updated}>
                <input type="hidden" name="previous" value={m.starts} />
                <input type="hidden" name="revision" value={m.revision} />
                {d.slots.length > 0 && (
                  <>
                    {slots}
                    <button>Confirm new time</button>
                  </>
                )}
              </Action>
              <Action path="booking" done={updated}>
                <input type="hidden" name="previous" value={m.starts} />
                <input type="hidden" name="revision" value={m.revision} />
                <button>Confirm cancellation</button>
              </Action>
              <button onClick={() => select(undefined)}>Keep appointment</button>
            </>
          ) : (
            <button onClick={() => select(m.starts)}>Reschedule or cancel</button>
          )}
        </article>
      ))}
      {!changing &&
        d.meetings.length < 3 &&
        (d.slots.length ? (
          <Action path="booking" done={updated}>
            {slots}
            <label>
              Meeting topic
              <input name="topic" maxLength={160} required />
            </label>
            <button className="primary">Book meeting</button>
          </Action>
        ) : (
          <p>No open times right now. Send a support request to arrange a call.</p>
        ))}
    </section>
  );
}

function Message({ initial = false }: { initial?: boolean }) {
  return (
    <>
      {initial && (
        <>
          <label>
            Subject
            <input required maxLength={150} name="subject" />
          </label>
          <label>
            Priority
            <select name="priority" defaultValue="medium">
              {['low', 'medium', 'high', 'urgent'].map((s) => (
                <option key={s}>{s}</option>
              ))}
            </select>
          </label>
        </>
      )}
      <label>
        Message
        <textarea name="body" required maxLength={5000} rows={4} />
      </label>
      <label>
        Optional attachment · up to 2 MB
        <input name="upload" type="file" accept=".txt,.pdf,.jpg,.jpeg,.png,.webp" />
      </label>
      <button className="primary" name="kind" value={initial ? 'new' : 'reply'}>
        {initial ? 'Create ticket' : 'Send reply'}
      </button>
    </>
  );
}
function Thread({ id }: { id: number }) {
  return (
    <Feed<Ticket> path={'ticket?ticket=' + id}>
      {(t, refresh) => (
        <>
          <small>
            {t.ticket_number} · {t.priority} · {label(t.status)}
          </small>
          <h2>{t.subject}</h2>
          <article>
            <p>{t.description}</p>
          </article>
          {t.files.map((f) => (
            <a key={f.id} download href={endpoint + 'attachment?file=' + f.id}>
              {f.name}
            </a>
          ))}
          {t.messages.map((m, i) => (
            <article key={i}>
              <strong>{m.author_name}</strong>
              <small>{m.created_at}</small>
              <p>{m.message}</p>
            </article>
          ))}
          {['closed', 'resolved'].includes(t.status) ? (
            t.rating ? (
              <p>Your rating · {t.rating}/5</p>
            ) : (
              <Action path="ticket" done={refresh}>
                <input type="hidden" name="ticket" value={id} />
                <label>
                  How was the support?
                  <select required name="rating" defaultValue="">
                    <option disabled value="">
                      Choose a rating
                    </option>
                    {[5, 4, 3, 2, 1].map((n) => (
                      <option key={n} value={n}>
                        {n}/5
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  Feedback
                  <textarea maxLength={5000} name="body" />
                </label>
                <button name="kind" value="feedback">
                  Submit feedback
                </button>
              </Action>
            )
          ) : (
            <Action path="ticket" done={refresh}>
              <input name="ticket" type="hidden" value={id} />
              <Message />
            </Action>
          )}
        </>
      )}
    </Feed>
  );
}
export function Support() {
  const [page, go] = useState(1),
    [ticket, open] = useState<number>();
  if (ticket !== undefined)
    return (
      <section className="card stack">
        <div>
          <button onClick={() => open(undefined)}>Back to inbox</button>
        </div>
        {ticket === 0 ? (
          <Action path="ticket" done={(t) => open(t.id)}>
            <h2>New support ticket</h2>
            <Message initial />
          </Action>
        ) : (
          <Thread id={ticket} />
        )}
      </section>
    );
  return (
    <Feed<Data> path={'support?page=' + page}>
      {(d, refresh) => (
        <div className="grid">
          <section className="card stack">
            <Inbox />
            <div className="row">
              <h2>Inbox</h2>
              <button onClick={refresh}>Refresh</button>
            </div>
            {d.alerts.length + d.replies.length > 0 && (
              <article>
                <h3>Notifications</h3>
                {d.alerts.map((a) => (
                  <p key={a.id}>
                    {a.body} · {local(a.starts)}
                  </p>
                ))}
                {d.replies.map((r) => (
                  <button key={r.id} onClick={() => open(r.ticket)}>
                    New reply · {r.subject}
                  </button>
                ))}
                <Action path="seen" done={refresh}>
                  <input type="hidden" name="alert" value={d.alerts[0]?.id ?? 0} />
                  <input type="hidden" name="reply" value={d.replies[0]?.id ?? 0} />
                  <button>Mark all read</button>
                </Action>
              </article>
            )}
            <button className="primary" onClick={() => open(0)}>
              New ticket
            </button>
            {!d.tickets.length && <p>Your support requests and replies will appear here.</p>}
            {d.tickets.map((t) => (
              <article key={t.id}>
                <small>
                  {t.ticket_number} · {t.priority} · {label(t.status)}
                </small>
                <button onClick={() => open(t.id)}>{t.subject}</button>
              </article>
            ))}
            {d.pages > 1 && (
              <div className="row">
                <button disabled={page === 1} onClick={() => go(page - 1)}>
                  Previous
                </button>
                {page} / {d.pages}
                <button disabled={page === d.pages} onClick={() => go(page + 1)}>
                  Next
                </button>
              </div>
            )}
          </section>
          <Calendar data={d} refresh={refresh} />
        </div>
      )}
    </Feed>
  );
}
