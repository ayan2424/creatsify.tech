'use client';
import { useState, useEffect, type FormEvent } from 'react';
import { FileDown, Plus, Trash2, Library } from 'lucide-react';
import { api, useDesk } from './client';
import { Empty, Modal, Skeleton, Failure } from './Controls';
import styles from './Proposals.module.css';

const terms = ['scope', 'exclusions', 'revisions', 'milestones', 'timeline'] as const;
type Line = { description: string; price: number; qty: number; amount: number };
type Version = {
  id: number;
  title: string;
  revision: number;
  total_minor: number;
  currency: string;
  latest: number;
  created_at: string;
};
type History = { rows: Version[]; page: number; pages: number; currencies: string[] };
type Snapshot = Record<(typeof terms)[number], string> & {
  title: string;
  currency: string;
  rate: number;
  tax: number;
  subtotal: number;
  total: number;
  discount: number;
  lines: Line[];
  template?: { id: number; revision: number };
  latest?: number;
  client?: { name: string; company: string | null; email: string };
};
const money = (n: number) => Math.floor(n / 100) + '.' + String(n % 100).padStart(2, '0');

function TemplateLibrary({
  currencies,
  close,
  useTemplate,
}: {
  currencies: string[];
  close: () => void;
  useTemplate: (source: Version, draft: Snapshot) => void;
}) {
  const { can, toast } = useDesk();
  const [active, open] = useState<Version | 'create'>();
  const [query, search] = useState('');
  const [all, showAll] = useState(false);
  const [page, go] = useState(1);
  const [list, set] = useState<Omit<History, 'currencies'>>();
  const [error, fail] = useState('');
  const [change, refresh] = useState(0);
  useEffect(() => {
    let live = true;
    set(undefined);
    fail('');
    const timeout = setTimeout(
      () =>
        api<Omit<History, 'currencies'>>(
          '/proposals/templates?' +
            new URLSearchParams({ q: query, history: all ? '1' : '0', page: String(page) }),
        )
          .then((value) => {
            if (live) set(value);
          })
          .catch((e) => {
            if (live) fail(e.message);
          }),
      180,
    );
    return () => {
      live = false;
      clearTimeout(timeout);
    };
  }, [page, all, query, change]);
  if (active)
    return (
      <Draft
        version={active === 'create' ? undefined : active}
        currencies={currencies}
        useTemplate={useTemplate}
        close={() => open(undefined)}
        saved={() => {
          go(1);
          search('');
          showAll(false);
          refresh((v) => v + 1);
          open(undefined);
          toast('Template saved.');
        }}
      />
    );
  return (
    <Modal title="Proposal templates" wide close={close}>
      <div className="stack">
        <div className={'row ' + styles.library}>
          <input
            data-initial-focus
            className="field"
            type="search"
            value={query}
            maxLength={100}
            aria-label="Search templates"
            placeholder="Search templates"
            onChange={(e) => {
              search(e.target.value);
              go(1);
            }}
          />
          <label>
            <input
              type="checkbox"
              checked={all}
              onChange={(e) => {
                showAll(e.target.checked);
                go(1);
              }}
            />{' '}
            Show past revisions
          </label>
          {can('proposal-templates.create') && (
            <button className="btn primary" onClick={() => open('create')}>
              <Plus />
              New template
            </button>
          )}
        </div>
        {error ? (
          <Failure message={error} retry={() => refresh((v) => v + 1)} />
        ) : !list ? (
          <Skeleton />
        ) : !list.rows.length ? (
          <Empty>{query ? 'No matching templates.' : 'No shared templates yet.'}</Empty>
        ) : (
          <>
            <div>
              {list.rows.map((v) => (
                <VersionRow key={v.id} version={v} open={() => open(v)} />
              ))}
            </div>
            {list.pages > 1 && (
              <div className="row spread">
                <button className="btn" disabled={list.page === 1} onClick={() => go(list.page - 1)}>
                  Previous
                </button>
                <small>
                  {list.page} / {list.pages}
                </small>
                <button className="btn" disabled={list.page === list.pages} onClick={() => go(list.page + 1)}>
                  Next
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </Modal>
  );
}

function VersionRow({ version: v, open }: { version: Version; open: () => void }) {
  return (
    <button className={styles.row} onClick={open}>
      <span>
        {v.title}
        <small>
          #{v.id} · Revision {v.revision} · {v.latest ? 'Latest' : 'Superseded'} · {v.created_at.slice(0, 10)}
        </small>
      </span>
      <b>
        {v.currency} {money(v.total_minor)}
      </b>
    </button>
  );
}

function Draft({
  client,
  version,
  source,
  useTemplate,
  currencies,
  close,
  saved,
}: {
  client?: number;
  source?: { version: Version; draft: Snapshot };
  useTemplate?: (source: Version, draft: Snapshot) => void;
  version?: Version;
  currencies: string[];
  close: () => void;
  saved: () => void;
}) {
  const { can } = useDesk();
  const template = !!useTemplate;
  const [draft, set] = useState<Snapshot | undefined>(source?.draft);
  const [editing, edit] = useState(!version);
  const [keys, setKeys] = useState(source?.draft.lines.map((_, i) => i) ?? [0]);
  const [busy, wait] = useState(false);
  const [error, fail] = useState('');
  const path = template
    ? '/proposals/templates?version=' + version?.id
    : '/proposals?client=' + client + '&version=' + version?.id;
  useEffect(() => {
    if (!version) return;
    let live = true;
    api<Snapshot>(path)
      .then((d) => {
        if (live) {
          set(d);
          setKeys(d.lines.map((_, i) => i));
        }
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [path, version]);
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const form = new FormData(event.currentTarget);
    const lines = keys.map((key) => ({
      description: form.get('description' + key),
      price: form.get('price' + key),
      qty: form.get('qty' + key),
    }));
    const fields = Object.fromEntries(
      [...terms, 'title', 'discount', 'tax', 'currency'].map((k) => [k, form.get(k)]),
    );
    wait(true);
    fail('');
    try {
      await api(template ? '/proposals/templates' : '/proposals', {
        client,
        base: version?.id,
        template: source?.version.id,
        lines,
        ...fields,
      });
      saved();
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <Modal
      wide
      title={
        template
          ? editing
            ? version
              ? 'Revise template'
              : 'New template'
            : 'Template #' + version?.id + ' · Revision ' + version?.revision
          : editing
            ? version
              ? 'Revise proposal'
              : 'New proposal'
            : 'Draft #' + version?.id + ' · Revision ' + version?.revision
      }
      close={() => {
        if (!busy) close();
      }}
    >
      {editing ? (
        <form className={'stack ' + styles.editor} onSubmit={submit} noValidate>
          {template && (
            <small>Shared with staff who can view templates. Leave out private client details.</small>
          )}
          {source && (
            <small>
              From template #{source.version.id} · Revision {source.version.revision}
            </small>
          )}
          <div className={styles.heading}>
            <label>
              Title
              <input
                className="field"
                name="title"
                data-initial-focus
                defaultValue={draft?.title}
                maxLength={140}
              />
            </label>
            <label>
              Currency
              <select className="field" name="currency" defaultValue={draft?.currency}>
                {currencies.map((c) => (
                  <option key={c}>{c}</option>
                ))}
              </select>
            </label>
          </div>
          {keys.map((key) => {
            const row = draft?.lines[key];
            return (
              <div key={key} className={styles.item}>
                <label>
                  Service or item
                  <input
                    className="field"
                    name={'description' + key}
                    defaultValue={row?.description}
                    maxLength={180}
                  />
                </label>
                <label>
                  Quantity
                  <input
                    className="field"
                    inputMode="numeric"
                    name={'qty' + key}
                    defaultValue={row?.qty ?? 1}
                  />
                </label>
                <label>
                  Unit price
                  <input
                    className="field"
                    inputMode="decimal"
                    name={'price' + key}
                    defaultValue={row ? money(row.price) : ''}
                  />
                </label>
                <button
                  type="button"
                  className="icon-btn"
                  disabled={keys.length === 1}
                  aria-label={'Remove item ' + (key + 1)}
                  onClick={() => setKeys(keys.filter((x) => x !== key))}
                >
                  <Trash2 />
                </button>
              </div>
            );
          })}
          <div className="row">
            <button
              type="button"
              className="btn"
              disabled={keys.length === 30}
              onClick={() => setKeys([...keys, Math.max(draft?.lines.length ?? 0, ...keys) + 1])}
            >
              <Plus />
              Add item
            </button>
          </div>
          <div className={styles.terms}>
            <label>
              Fixed discount
              <input
                className="field"
                name="discount"
                inputMode="decimal"
                defaultValue={money(draft?.discount ?? 0)}
              />
            </label>
            <label>
              Tax after discount (%)
              <input
                className="field"
                name="tax"
                inputMode="decimal"
                defaultValue={money(draft?.rate ?? 0)}
              />
            </label>
            {terms.map((k) => (
              <label key={k}>
                {k === 'scope' ? 'Scope (required)' : k[0].toUpperCase() + k.slice(1)}
                <textarea name={k} rows={3} maxLength={3000} className="field" defaultValue={draft?.[k]} />
              </label>
            ))}
          </div>
          {!template && (
            <small>Saved privately with the current client details. No email will be sent.</small>
          )}
          {error && <p role="alert">{error}</p>}
          <button className="btn primary" disabled={busy}>
            {version ? 'Save revision' : template ? 'Save template' : 'Save draft'}
          </button>
        </form>
      ) : draft ? (
        <div className={'stack ' + styles.detail}>
          <h2>{draft.title}</h2>
          {draft.client && (
            <p>{[draft.client.company, draft.client.name, draft.client.email].filter(Boolean).join(' · ')}</p>
          )}
          {draft.template && (
            <small>
              From template #{draft.template.id} · Revision {draft.template.revision}
            </small>
          )}
          <div>
            {draft.lines.map((line, i) => (
              <div key={i} className={styles.row}>
                <span>
                  {line.description}
                  <small>
                    {line.qty} × {money(line.price)}
                  </small>
                </span>
                <b>{money(line.amount)}</b>
              </div>
            ))}
          </div>
          <div className={styles.summary}>
            <div>
              Subtotal <b>{money(draft.subtotal)}</b>
            </div>
            <div>
              Discount <b>−{money(draft.discount)}</b>
            </div>
            <div>
              Tax ({money(draft.rate)}%) <b>{money(draft.tax)}</b>
            </div>
            <div>
              Total{' '}
              <b className="accent">
                {draft.currency} {money(draft.total)}
              </b>
            </div>
          </div>
          {terms.map(
            (k) =>
              draft[k] && (
                <div key={k}>
                  <h3>{k}</h3>
                  <p>{draft[k]}</p>
                </div>
              ),
          )}
          <div className="row">
            {version && !!draft.latest && useTemplate && can('proposals.create') && (
              <button className="btn primary" onClick={() => useTemplate(version, draft)}>
                Use template
              </button>
            )}
            {!!(template ? draft.latest : version?.latest) &&
              can(template ? 'proposal-templates.edit' : 'proposals.edit') && (
                <button className={template ? 'btn' : 'btn primary'} onClick={() => edit(true)}>
                  New revision
                </button>
              )}
            {!template && can('proposals.export') && (
              <a className="btn" href={'/api/v1/admin' + path + '&format=pdf'} download>
                <FileDown />
                Draft PDF
              </a>
            )}
          </div>
        </div>
      ) : error ? (
        <p role="alert">{error}</p>
      ) : (
        <Skeleton />
      )}
    </Modal>
  );
}

export function Proposals({ client, latest }: { client: number; latest: (id: number) => void }) {
  const { can, toast } = useDesk();
  const [library, showLibrary] = useState(false);
  const [source, choose] = useState<{ version: Version; draft: Snapshot }>();
  const [history, set] = useState<History>();
  const [page, go] = useState(1);
  const [active, open] = useState<Version | 'create'>();
  const [error, fail] = useState('');
  const [change, refresh] = useState(0);
  useEffect(() => {
    let live = true;
    fail('');
    set(undefined);
    api<History>('/proposals?client=' + client + '&page=' + page)
      .then((d) => {
        if (live) {
          set(d);
          if (d.page === 1) latest(d.rows[0]?.id ?? 0);
        }
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [client, page, change, latest]);
  if (error) return <Failure message={error} retry={() => refresh((v) => v + 1)} />;
  if (!history) return <Skeleton rows={2} />;
  return (
    <section className="panel stack">
      <div className="row spread">
        <h2>Proposal drafts</h2>
        <div className="row">
          {can('proposal-templates.view') && (
            <button className="btn" onClick={() => showLibrary(true)}>
              <Library />
              Templates
            </button>
          )}
          {can('proposals.create') && (
            <button
              className="btn"
              onClick={() => {
                choose(undefined);
                open('create');
              }}
            >
              <Plus />
              New proposal
            </button>
          )}
        </div>
      </div>
      {library && (
        <TemplateLibrary
          currencies={history.currencies}
          close={() => showLibrary(false)}
          useTemplate={(version, draft) => {
            choose({ version, draft });
            showLibrary(false);
            open('create');
          }}
        />
      )}
      {!history.rows.length ? (
        <Empty>No proposals for this client.</Empty>
      ) : (
        <div>
          {history.rows.map((v) => (
            <VersionRow key={v.id} version={v} open={() => open(v)} />
          ))}
        </div>
      )}
      {history.pages > 1 && (
        <div className="row spread">
          <button className="btn" disabled={history.page === 1} onClick={() => go(history.page - 1)}>
            Previous revisions
          </button>
          <small>
            {history.page} / {history.pages}
          </small>
          <button
            className="btn"
            disabled={history.page === history.pages}
            onClick={() => go(history.page + 1)}
          >
            Older revisions
          </button>
        </div>
      )}
      {active && (
        <Draft
          client={client}
          source={active === 'create' ? source : undefined}
          version={active === 'create' ? undefined : active}
          currencies={history.currencies}
          close={() => open(undefined)}
          saved={() => {
            open(undefined);
            go(1);
            refresh((v) => v + 1);
            toast('Draft saved.');
          }}
        />
      )}
    </section>
  );
}
