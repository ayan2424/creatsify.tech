import { FluffyGreeting } from '@/components/ui/FluffyGreeting';
import {
  CalendarDays,
  Files,
  MessageCircle,
  FolderOpen,
  Wallet,
  Headphones,
  ClipboardCheck,
} from 'lucide-react';
import { Feed, label, money, Action } from './Shared';
import type { User } from './session';
type Summary = {
  projects: {
    id: number;
    title: string;
    status: string;
    target_date: string;
    total: number;
    finished: number;
  }[];
  milestones: { title: string; project: string; due_date: string; status: string }[];
  balances: { currency: string; balance: number; due: string }[];
  reviews: { kind: string; title: string; revision: number }[];
  tickets: { subject: string; status: string }[];
  messages: { subject: string; message: string }[];
  meetings: { starts: number }[];
  files: { name: string; revision: number }[];
};
export function Overview({ user, refresh }: { user: User; refresh: () => void }) {
  return (
    <Feed<Summary> path="overview">
      {(d) => (
        <div className="stack">
          {!!user.welcome && (
            <section className="card welcome">
              <FluffyGreeting />
              <div>
                <h2>Welcome to your workspace</h2>
                <p>
                  Start with upcoming milestones. Look for review requests here and use the private links in
                  your email to respond.
                </p>
              </div>
              <Action path="welcome" done={refresh}>
                <button>Got it</button>
              </Action>
            </section>
          )}
          <div className="grid overview-cards">
            <section className="card stack">
              <FolderOpen />
              <h2>Project progress</h2>
              {!d.projects.length && <p>Projects will appear here when the studio starts work.</p>}
              {d.projects.map((p) => (
                <article key={p.id}>
                  <div className="row">
                    <strong>{p.title}</strong>
                    <small>{label(p.status)}</small>
                  </div>
                  {p.total > 0 ? (
                    <>
                      <progress value={p.finished} max={p.total} aria-label={p.title} />
                      <small>
                        {p.finished} of {p.total} milestones complete
                      </small>
                    </>
                  ) : (
                    <small>Milestones pending</small>
                  )}
                  {p.target_date && <small>Target · {p.target_date}</small>}
                </article>
              ))}
              <a href="#projects">Open projects</a>
            </section>
            <section className="card stack">
              <CalendarDays />
              <h2>Coming up</h2>
              {d.milestones.map((m, i) => (
                <article key={i}>
                  <strong>{m.title}</strong>
                  <p>
                    {m.project} · {m.due_date || 'Date pending'}
                  </p>
                </article>
              ))}
              {d.meetings.map((m) => (
                <p key={m.starts}>Studio meeting · {new Date(m.starts * 1000).toLocaleString()}</p>
              ))}
              {!d.milestones.length && !d.meetings.length && <p>No upcoming milestones or meetings.</p>}
              <a href="#support">Plan a meeting</a>
            </section>
            <section className="card stack">
              <Wallet />
              <h2>Outstanding payments</h2>
              {d.balances.map((b) => (
                <article key={b.currency}>
                  <strong>{money(b.currency, b.balance)}</strong>
                  <p>Next due · {b.due}</p>
                </article>
              ))}
              {!d.balances.length && <p>No payments due.</p>}
              <a href="#billing">View billing</a>
            </section>
            <section className="card stack">
              <ClipboardCheck />
              <h2>Waiting for review</h2>
              {d.reviews.map((r, i) => (
                <article key={i}>
                  {r.title} · {r.kind} v{r.revision}
                  <p>Use the private review link sent by email.</p>
                </article>
              ))}
              {!d.reviews.length && <p>No pending documents.</p>}
            </section>
            <section className="card stack">
              <Files />
              <h2>Recent files</h2>
              {d.files.map((f, i) => (
                <p key={i}>
                  {f.name} · v{f.revision}
                </p>
              ))}
              {!d.files.length && <p>No files shared yet.</p>}
              <a href="#projects">View project files</a>
            </section>
            <section className="card stack">
              <Headphones />
              <h2>Support</h2>
              {d.tickets.map((t, i) => (
                <article key={i}>
                  {t.subject}
                  <small>{label(t.status)}</small>
                </article>
              ))}
              {!d.tickets.length && <p>No support requests yet.</p>}
              <a href="#support">Open support</a>
            </section>
            {d.messages.length > 0 && (
              <section className="card stack">
                <MessageCircle />
                <h2>Latest messages</h2>
                {d.messages.map((m, i) => (
                  <article key={i}>
                    {m.subject}
                    <p>{m.message}</p>
                  </article>
                ))}
              </section>
            )}
          </div>
        </div>
      )}
    </Feed>
  );
}
