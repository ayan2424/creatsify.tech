import { useState } from 'react';
import { Feed, Action, label } from './Shared';
import { endpoint } from './session';
type Project = {
  title: string;
  status: string;
  milestones: { title: string; due_date: string; status: string }[];
  files: { id: number; revision: number; latest: number; name: string; decision: string }[];
  updates: {
    author: string;
    body: string;
    created_at: string;
    kind: string;
    name: string;
    revision: number;
  }[];
};
function Timeline({ id }: { id: number }) {
  return (
    <Feed<Project> path={'project?project=' + id}>
      {(d, refresh) => (
        <div className="grid">
          <div className="stack">
            <section className="card stack">
              <h2>{d.title}</h2>
              <small>{label(d.status)}</small>
              {d.milestones.map((m, i) => (
                <article key={i}>
                  <strong>{m.title}</strong>
                  <p>
                    {label(m.status)} · {m.due_date || 'Date pending'}
                  </p>
                </article>
              ))}
              {d.status === 'delivered' && !d.updates.some((u) => u.kind === 'received') && (
                <Action path="project" done={refresh}>
                  <input type="hidden" name="project" value={id} />
                  <button name="kind" value="received">
                    Acknowledge delivery
                  </button>
                </Action>
              )}
            </section>
            <section className="card stack">
              <h2>Shared files</h2>
              {!d.files.length && <p>The studio has not shared files yet.</p>}
              {d.files.map((f) => (
                <article key={f.id}>
                  <strong>
                    {f.name} · v{f.revision}
                  </strong>
                  {/\.(png|jpe?g|webp)$/i.test(f.name) && (
                    <img
                      loading="lazy"
                      style={{ width: '100%', borderRadius: 14 }}
                      src={endpoint + 'file?file=' + f.id + '&preview=1'}
                      alt={f.name}
                    />
                  )}
                  <a download href={endpoint + 'file?file=' + f.id}>
                    Download revision {f.revision}
                  </a>
                  {f.decision ? (
                    <small>Decision · {f.decision}</small>
                  ) : (
                    !!f.latest && (
                      <Action path="project" done={refresh}>
                        <input type="hidden" name="project" value={id} />
                        <input type="hidden" name="file" value={f.id} />
                        <label>
                          Feedback for revision {f.revision}
                          <textarea name="body" maxLength={3000} />
                        </label>
                        <small>One decision per revision for your organization.</small>
                        <div className="row">
                          <button name="kind" value="revision">
                            Request changes
                          </button>
                          <button className="primary" name="kind" value="approved">
                            Approve v{f.revision}
                          </button>
                        </div>
                      </Action>
                    )
                  )}
                </article>
              ))}
            </section>
          </div>
          <section className="card stack">
            <h2>Project conversation</h2>
            <Action path="project" done={refresh}>
              <input type="hidden" name="project" value={id} />
              <label>
                Message to the studio
                <textarea name="body" required maxLength={3000} />
              </label>
              <button name="kind" value="comment" className="primary">
                Send comment
              </button>
            </Action>
            {d.updates.map((m, i) => (
              <article key={i}>
                <strong>
                  {m.author} · {m.kind}
                </strong>
                <small>
                  {m.created_at} {m.name && m.name + ' v' + m.revision}
                </small>
                <p>{m.body}</p>
              </article>
            ))}
          </section>
        </div>
      )}
    </Feed>
  );
}
export function Projects() {
  const [id, select] = useState<number>();
  return (
    <Feed<{ projects: { id: number; title: string }[] }> path="overview">
      {({ projects }) =>
        projects.length ? (
          <div className="stack">
            <label className="project-picker">
              Project
              <select value={id ?? projects[0].id} onChange={(e) => select(Number(e.target.value))}>
                {projects.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.title}
                  </option>
                ))}
              </select>
            </label>
            <Timeline key={id} id={id ?? projects[0].id} />
          </div>
        ) : (
          <section className="card stack"><h2>No active projects</h2><a href="#support">Contact the studio</a></section>
        )
      }
    </Feed>
  );
}
