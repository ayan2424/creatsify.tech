'use client';
import { useEffect, useState, type FormEvent } from 'react';
import { CalendarClock, Plus } from 'lucide-react';
import { api, DeskError, useDesk } from './client';
import { Modal, Skeleton, Failure } from './Controls';
import { ReviewLink, stateLabel, type Review } from './ReviewLink';
import styles from './Proposals.module.css';

type Summary = {
  id: number;
  title: string;
  kind: string;
  revision: number;
  latest: number;
  renewal: string;
  state?: Review['state'];
};
type Agreement = Summary & {
  terms: string;
  signature: boolean;
  client: { name: string; email: string };
  digest: string;
  review: Review | null;
};
type History = {
  rows: Summary[];
  page: number;
  pages: number;
  due: Pick<Summary, 'id' | 'title' | 'renewal'>[];
};

export function AgreementDialog({
  client,
  version,
  close,
  refresh,
}: {
  client: number;
  version: number;
  close: () => void;
  refresh: () => void;
}) {
  const { can, confirm } = useDesk();
  const [draft, set] = useState<Agreement>(),
    [edit, toggle] = useState(!version),
    [busy, wait] = useState(false),
    [error, fail] = useState('');
  useEffect(() => {
    if (!version) return;
    let live = true;
    api<Agreement>('/contracts?client=' + client + '&version=' + version)
      .then((r) => {
        if (live) set(r);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [client, version]);
  async function save(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (busy) return;
    const form = new FormData(e.currentTarget);
    if (
      draft?.review?.state === 'pending' &&
      !(await confirm('Save a new revision and invalidate the current link?'))
    )
      return;
    wait(true);
    fail('');
    try {
      await api('/contracts', {
        ...Object.fromEntries(form),
        client,
        base: version,
        signature: form.has('signature'),
      });
      refresh();
      close();
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <Modal
      title={edit ? (version ? 'Revise agreement' : 'New agreement') : 'Agreement #' + version}
      close={() => {
        if (!busy) close();
      }}
      wide
    >
      {edit ? (
        <form className="stack" onSubmit={save} noValidate>
          <label>
            Agreement title
            <input className="field" name="title" maxLength={140} defaultValue={draft?.title} />
          </label>
          <div className={styles.terms}>
            <label>
              Type
              <select className="field" name="kind" defaultValue={draft?.kind}>
                {['Scope', 'NDA', 'Maintenance'].map((k) => (
                  <option key={k}>{k}</option>
                ))}
              </select>
            </label>
            <label>
              Renewal date (optional)
              <input type="date" name="renewal" className="field" defaultValue={draft?.renewal} />
            </label>
          </div>
          <label>
            Agreement terms
            <textarea
              className="field"
              name="terms"
              rows={10}
              maxLength={30000}
              defaultValue={draft?.terms}
            />
          </label>
          <label>
            <input type="checkbox" name="signature" defaultChecked={draft?.signature} /> Request a typed
            electronic signature with explicit consent
          </label>
          <small>Use only with approved wording. Saving keeps the agreement private.</small>
          <button disabled={busy} className="btn primary">
            Save agreement
          </button>
        </form>
      ) : draft ? (
        <div className={'stack ' + styles.detail}>
          <small>
            {draft.kind} · Revision {draft.revision}
            {draft.renewal ? ' · Renewal ' + draft.renewal : ''}
          </small>
          <h2>{draft.title}</h2>
          <p>
            {draft.client.name} · {draft.client.email}
          </p>
          <p style={{ whiteSpace: 'pre-wrap', overflowWrap: 'anywhere' }}>{draft.terms}</p>
          <small>
            {draft.signature
              ? draft.review?.state === 'accepted'
                ? 'Signed electronically with explicit consent'
                : 'Electronic signature requested'
              : 'Email verification only'}
          </small>
          <ReviewLink
            contract
            client={client}
            version={version}
            review={draft.review}
            latest={!!draft.latest}
            update={(review) => {
              set({ ...draft, review });
              refresh();
            }}
          />
          {draft.review?.signer && (
            <details>
              <summary>Revision evidence</summary>
              <p style={{ overflowWrap: 'anywhere' }}>SHA-256 · {draft.digest}</p>
            </details>
          )}
          {!!draft.latest && can('contracts.edit') && (
            <button className="btn" onClick={() => toggle(true)}>
              Revise agreement
            </button>
          )}
        </div>
      ) : (
        !error && <Skeleton />
      )}
      {error && <p role="alert">{error}</p>}
    </Modal>
  );
}
export function Contracts({ client, onChange }: { client: number; onChange: () => void }) {
  const { can } = useDesk();
  const [page, go] = useState(1),
    [change, bump] = useState(0),
    [list, set] = useState<History | null>(),
    [error, fail] = useState(''),
    [active, open] = useState<number>();
  const refresh = () => bump((v) => v + 1);
  useEffect(() => {
    let live = true;
    fail('');
    api<History>('/contracts?client=' + client + '&page=' + page)
      .then((r) => {
        if (live) set(r);
      })
      .catch((e) => {
        if (!live) return;
        if (e instanceof DeskError && [403, 404].includes(e.status)) set(null);
        else fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [client, page, change]);
  if (list === null) return null;
  if (error) return <Failure message={error} retry={refresh} />;
  if (!list) return <Skeleton rows={2} />;
  return (
    <section className="panel stack" id="contracts">
      <div className="row spread">
        <h2>Client agreements</h2>
        {can('contracts.create') && (
          <button className="btn" onClick={() => open(0)}>
            <Plus />
            New agreement
          </button>
        )}
      </div>
      {list.due.map((d) => (
        <button key={d.id} className={styles.row} onClick={() => open(d.id)}>
          <CalendarClock size={18} /> Renewal due · {d.title} <strong>{d.renewal}</strong>
        </button>
      ))}
      {!list.rows.length && <small>No agreements on file.</small>}
      {list.rows.map((v) => (
        <button key={v.id} className={styles.row} onClick={() => open(v.id)}>
          <span>
            {v.title}
            <small>
              {v.kind} · Revision {v.revision}
              {!v.latest ? ' · Prior version' : ''}
            </small>
          </span>
          <b>{v.state ? stateLabel(v.state) : 'Draft'}</b>
        </button>
      ))}
      {list.pages > 1 && (
        <div className="row">
          <button className="btn" disabled={list.page === 1} onClick={() => go(list.page - 1)}>
            Previous
          </button>
          {list.page} / {list.pages}
          <button className="btn" disabled={list.page === list.pages} onClick={() => go(list.page + 1)}>
            Next
          </button>
        </div>
      )}
      {active !== undefined && (
        <AgreementDialog
          client={client}
          version={active}
          close={() => open(undefined)}
          refresh={() => {
            go(1);
            refresh();
            onChange();
          }}
        />
      )}
    </section>
  );
}
