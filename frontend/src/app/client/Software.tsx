import { useState } from 'react';
import { Feed, Action } from './Shared';
import { endpoint } from './session';
type Order = {
  id: number;
  title: string;
  license: string;
  license_terms: string;
  installation: string;
  docs: string;
  versions: { version: string; notes: string; size: number }[];
};
export function Software() {
  const [download, set] = useState<{ ticket: string; version: string; id: number }>();
  return (
    <Feed<{ orders: Order[] }> path="software">
      {({ orders }) => (
        <div className="grid">
          {!orders.length && (
            <section className="card stack">
              <h2>Software library</h2>
              <p>
                No verified purchases linked yet. Contact the studio with your Gumroad receipt to link an
                order.
              </p>
              <a href="#support">Get purchase support</a>
            </section>
          )}
          {orders.map((o) => (
            <section className="stack card" key={o.id}>
              <small>Verified purchase · #{o.id}</small>
              <h2>{o.title}</h2>
              <p>License · {o.license}</p>
              {o.license_terms && (
                <details>
                  <summary>License terms</summary>
                  <p>{o.license_terms}</p>
                </details>
              )}
              {o.installation && (
                <article>
                  <h3>Installation</h3>
                  <p>{o.installation}</p>
                </article>
              )}
              {o.docs && (
                <a href={o.docs} rel="noopener noreferrer" target="_blank">
                  Documentation
                </a>
              )}
              {!o.versions.length && (
                <p>
                  Use your original Gumroad receipt to access your files. No portal release has been assigned
                  yet.
                </p>
              )}
              {o.versions.map((v) => (
                <article key={v.version}>
                  <strong>
                    Version {v.version} · {Math.ceil(v.size / 1024)} KB
                  </strong>
                  <p>{v.notes}</p>
                  <Action
                    path="software"
                    done={(r) => set({ ticket: r.ticket, id: o.id, version: v.version })}
                  >
                    <input type="hidden" name="version" value={v.version} />
                    <input type="hidden" name="purchase" value={o.id} />
                    <button>Prepare download</button>
                  </Action>
                  {download?.id === o.id && download.version === v.version && (
                    <a
                      className="primary button"
                      download
                      href={endpoint + 'download?ticket=' + download.ticket}
                      onClick={() => setTimeout(() => set(undefined), 500)}
                    >
                      Download ZIP · valid for 5 minutes
                    </a>
                  )}
                </article>
              ))}
              <a href="#support">Ask about upgrades or installation</a>
            </section>
          ))}
        </div>
      )}
    </Feed>
  );
}
