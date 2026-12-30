'use client';
import { PortalAccess } from './PortalAccess';
import { useState, useEffect, type FormEvent } from 'react';
import Link from 'next/link';
import {
  ArrowUpRight,
  Download,
  FileText,
  Paperclip,
  Receipt,
  ShoppingBag,
  RefreshCw,
  Wallet,
  FileSignature,
  CalendarDays,
  CheckSquare2,
  Folder,
  Headphones,
  Mail,
  NotebookPen,
  Pencil,
  Trash2,
  UserPlus,
} from 'lucide-react';
import { api, useDesk } from './client';
import { Empty, Failure, Modal, Skeleton } from './Controls';
import styles from './ClientWorkspace.module.css';

import { InvoiceView } from './Billing';
import { PaymentActions } from './Payments';
import { AgreementDialog } from './Contracts';
import { ProposalSummary, type Quote } from '../components/ProposalSummary';
import { stateLabel, type Review } from './ReviewLink';

const sources = {
  proposals: { label: 'Proposal', route: '', icon: FileText },
  contracts: { label: 'Agreement', route: '', icon: FileSignature },
  invoices: { label: 'Invoice', route: '', icon: Receipt },
  payments: { label: 'Ledger', route: '', icon: Wallet },
  purchases: { label: 'Software sale', route: '', icon: ShoppingBag },
  files: { label: 'File', route: 'agency-projects', icon: Paperclip },
  meetings: { label: 'Meeting', route: 'crm/notes', icon: CalendarDays },
  notes: { label: 'Note', route: 'crm/notes', icon: NotebookPen },
  tickets: { label: 'Ticket', route: 'crm/tickets', icon: Headphones },
  projects: { label: 'Project', route: 'agency-projects', icon: Folder },
  tasks: { label: 'Task', route: 'agency-projects', icon: CheckSquare2 },
  inquiries: { label: 'Inquiry', route: 'inquiries', icon: Mail },
};
type Kind = keyof typeof sources;
type Contact = { id: number; name: string; phone: string; email: string; position: string; revision: number };
type Activity = {
  contacts: Contact[];
  events: { kind: Kind; id: number; target: number; stamp: string; state: string; title: string }[];
  counts: Partial<Record<Kind, number>>;
  total: number;
  page: number;
  pages: number;
  canLog: boolean;
  lifetime: { values: { currency: string; amount: string }[]; canLink: boolean } | null;
};
const endpoint = '/records/clients/activity';
const contactFields = { name: 'Name', position: 'Job title', email: 'Email', phone: 'Phone' };

function ProposalRecord({ client, version, close }: { client: number; version: number; close: () => void }) {
  const [doc, set] = useState<Quote & { title: string; revision: number; review?: Review }>(),
    [error, fail] = useState('');
  useEffect(() => {
    let live = true;
    api('/proposals?client=' + client + '&version=' + version)
      .then((data) => {
        if (live) set(data);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [client, version]);
  return (
    <Modal wide title={'Proposal #' + version} close={close}>
      {error ? (
        <p role="alert">{error}</p>
      ) : doc ? (
        <div className="stack">
          <h2>{doc.title}</h2>
          <small>
            Revision {doc.revision} · {doc.review ? stateLabel(doc.review.state) : 'Draft'}
          </small>
          <ProposalSummary draft={doc} />
        </div>
      ) : (
        <Skeleton />
      )}
    </Modal>
  );
}
export function ClientWorkspace({
  id,
  changed,
  revision,
}: {
  id: number;
  changed: () => void;
  revision: number;
}) {
  const [record, show] = useState<Activity['events'][number]>();
  const { toast, confirm, can } = useDesk();
  const [activity, set] = useState<Activity>();
  const [kind, filter] = useState('');
  const [page, go] = useState(1);
  const [version, refresh] = useState(0);
  const [error, fail] = useState('');
  const [form, open] = useState<'contact' | 'note' | 'purchase' | ''>('');
  const [contact, select] = useState<Contact>();
  const [pending, wait] = useState(false);
  const [issue, report] = useState('');
  useEffect(() => {
    let live = true;
    fail('');
    api<Activity>(endpoint + '?id=' + id + '&kind=' + encodeURIComponent(kind) + '&page=' + page)
      .then((value) => {
        if (live) set(value);
      })
      .catch((e) => {
        if (live) fail(e.message);
      });
    return () => {
      live = false;
    };
  }, [id, page, kind, version, revision]);
  function edit(value?: Contact) {
    report('');
    select(value);
    open('contact');
  }
  async function save(path: string, body: object) {
    if (pending) return;
    wait(true);
    report('');
    try {
      await api(path, body);
      if (form === 'note' || form === 'purchase') {
        go(1);
        filter('');
      }
      open('');
      refresh((v) => v + 1);
      toast(
        form === 'purchase'
          ? 'Verified purchase linked.'
          : form === 'note'
            ? 'Activity recorded.'
            : path.endsWith('remove')
              ? 'Contact removed.'
              : 'Contact saved.',
      );
    } catch (e) {
      report((e as Error).message);
    } finally {
      wait(false);
    }
  }
  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.currentTarget));
    if (form === 'purchase') void save(endpoint + '/purchase', { ...data, id });
    else if (form === 'note') void save('/records/notes/new', { ...data, client_id: id });
    else void save(endpoint + '/contact', { ...data, id, contact: contact?.id, revision: contact?.revision });
  }
  if (error) return <Failure message={error} retry={() => refresh((v) => v + 1)} />;
  if (!activity) return <Skeleton />;
  const { counts, contacts, events, total, pages, canLog } = activity;
  const entries = Object.entries(counts);
  return (
    <div className={styles.workspace}>
      <section className="panel stack">
        <div className="row spread">
          <h2>Client activity</h2>
          <PortalAccess key={id} client={id} />
          <button className="icon-btn" aria-label="Refresh activity" onClick={() => refresh((v) => v + 1)}>
            <RefreshCw size={17} />
          </button>
          {canLog && (
            <button
              className="btn"
              onClick={() => {
                report('');
                open('note');
              }}
            >
              <NotebookPen />
              Log activity
            </button>
          )}
        </div>
        {entries.length > 0 && (
          <div className={styles.filters}>
            {[['', entries.reduce((n, [, c]) => n + c, 0)], ...entries].map(([key, count]) => (
              <button
                key={key}
                aria-pressed={kind === key}
                onClick={() => {
                  if (kind === key && page === 1) return;
                  set(undefined);
                  filter(String(key));
                  go(1);
                }}
              >
                {key || 'All'} <span>{count}</span>
              </button>
            ))}
          </div>
        )}
        <div>
          {events.map((event) => {
            const { icon: Icon, label, route } = sources[event.kind];
            const key = event.kind + '-' + event.id;
            const content = (
              <>
                <span className={styles.mark}>
                  <Icon size={17} />
                </span>
                <div>
                  <small>
                    {label}
                    {event.state && event.state !== label.toLowerCase()
                      ? ' · ' + event.state.replaceAll('_', ' ')
                      : ''}
                  </small>
                  <strong>{event.title}</strong>
                  <time>{event.stamp?.slice(0, 16)}</time>
                </div>
                {event.kind === 'files' ? (
                  <Download size={17} />
                ) : (
                  event.kind !== 'purchases' && <ArrowUpRight size={17} />
                )}
              </>
            );
            if (event.kind === 'files')
              return (
                <a
                  key={key}
                  className={styles.item}
                  download
                  aria-label={'Download ' + event.title}
                  href={'/api/v1/admin/delivery?project=' + event.target + '&file=' + event.id}
                >
                  {content}
                </a>
              );
            if (route)
              return (
                <Link key={key} className={styles.item} href={'/admin/' + route + '/' + event.target}>
                  {content}
                </Link>
              );
            if (event.kind === 'purchases')
              return (
                <div key={key} className={styles.item}>
                  {content}
                </div>
              );
            return (
              <button className={styles.item} key={key} onClick={() => show(event)}>
                {content}
              </button>
            );
          })}
          {!total && <Empty>No activity to show in this view.</Empty>}
        </div>
        {pages > 1 && (
          <div className="row spread">
            <button className="btn" disabled={activity.page === 1} onClick={() => go(activity.page - 1)}>
              Previous
            </button>
            <small>
              {activity.page} / {pages}
            </small>
            <button className="btn" disabled={activity.page === pages} onClick={() => go(activity.page + 1)}>
              Next
            </button>
          </div>
        )}
      </section>
      <section className="panel stack">
        {activity.lifetime && (
          <div className={'stack ' + styles.value}>
            <h2>Lifetime value</h2>
            <small>Payments after refunds plus verified software sales, by currency.</small>
            {activity.lifetime.values.length ? (
              activity.lifetime.values.map((v) => (
                <strong key={v.currency}>
                  {v.currency} {v.amount}
                </strong>
              ))
            ) : (
              <small>No settled payments.</small>
            )}
            {activity.lifetime.canLink && (
              <button
                className="btn"
                onClick={() => {
                  report('');
                  open('purchase');
                }}
              >
                <ShoppingBag size={17} />
                Link Gumroad sale
              </button>
            )}
          </div>
        )}
        <div className="row spread">
          <h2>Other contacts</h2>
          {can('clients.edit') && (
            <button className="icon-btn" aria-label="Add contact" onClick={() => edit()}>
              <UserPlus />
            </button>
          )}
        </div>
        {!form && issue && <p role="alert">{issue}</p>}
        {!contacts.length && <Empty>No additional contacts.</Empty>}
        {contacts.map((person) => (
          <div key={person.id} className={styles.contact}>
            <div className="row spread">
              <strong>{person.name}</strong>
              <div className="row">
                {can('clients.edit') && (
                  <button
                    className="icon-btn"
                    aria-label={'Edit ' + person.name}
                    onClick={() => edit(person)}
                  >
                    <Pencil />
                  </button>
                )}
                {can('clients.delete') && (
                  <button
                    className="icon-btn"
                    disabled={pending}
                    aria-label={'Remove ' + person.name}
                    onClick={async () => {
                      if (await confirm('Remove ' + person.name + ' from this client?'))
                        void save(endpoint + '/remove', {
                          id,
                          contact: person.id,
                          revision: person.revision,
                        });
                    }}
                  >
                    <Trash2 />
                  </button>
                )}
              </div>
            </div>
            {person.position && <small>{person.position}</small>}
            <a className="accent" href={'mailto:' + person.email}>
              {person.email}
            </a>
            {person.phone && <span>{person.phone}</span>}
          </div>
        ))}
      </section>
      {record?.kind === 'proposals' && (
        <ProposalRecord client={id} version={record.target} close={() => show(undefined)} />
      )}
      {record?.kind === 'contracts' && (
        <AgreementDialog
          client={id}
          version={record.target}
          close={() => show(undefined)}
          refresh={() => {
            changed();
            refresh((v) => v + 1);
          }}
        />
      )}
      {record && ['invoices', 'payments'].includes(record.kind) && (
        <InvoiceView
          client={id}
          id={record.target}
          revision={version}
          close={() => show(undefined)}
          changed={() => {
            changed();
            refresh((v) => v + 1);
          }}
          paymentActions={(invoice) => <PaymentActions invoice={invoice} />}
        />
      )}
      {form && (
        <Modal
          drawer
          title={
            form === 'purchase'
              ? 'Link Gumroad sale'
              : form === 'note'
                ? 'Log activity'
                : contact
                  ? 'Edit contact'
                  : 'Add contact'
          }
          close={() => {
            if (!pending) open('');
          }}
        >
          <form className={'stack ' + styles.form} onSubmit={submit} noValidate>
            {form === 'purchase' ? (
              <>
                <small>
                  Only link a verified sale for this client. The seller account, product and buyer email must
                  match.
                </small>
                <label>
                  Sale ID
                  <input
                    data-initial-focus
                    name="sale"
                    className="field"
                    maxLength={128}
                    autoComplete="off"
                  />
                </label>
              </>
            ) : form === 'contact' ? (
              (Object.keys(contactFields) as (keyof typeof contactFields)[]).map((k) => (
                <label key={k}>
                  {contactFields[k]}
                  {k === 'email' || k === 'name' ? ' *' : ''}
                  <input
                    name={k}
                    className="field"
                    defaultValue={contact?.[k]}
                    type={k === 'email' ? 'email' : k === 'phone' ? 'tel' : 'text'}
                    maxLength={k === 'phone' ? 50 : k === 'position' ? 80 : 150}
                    data-initial-focus={k === 'name' ? true : undefined}
                  />
                </label>
              ))
            ) : (
              <>
                <small>
                  For staff with access to this client’s notes. No invitation or email will be sent.
                </small>
                <label>
                  Activity type
                  <select className="field" name="type">
                    <option value="meeting">Meeting</option>
                    <option value="call_log">Call</option>
                    <option value="note">Note</option>
                  </select>
                </label>
                <label>
                  Title
                  <input className="field" name="title" maxLength={150} data-initial-focus />
                </label>
                <label>
                  Private notes
                  <textarea name="content" className="field" rows={6} maxLength={8000} />
                </label>
              </>
            )}
            {issue && <p role="alert">{issue}</p>}
            <button className="btn primary" disabled={pending}>
              {form === 'purchase' ? 'Verify and link' : form === 'note' ? 'Save activity' : 'Save contact'}
            </button>
          </form>
        </Modal>
      )}
    </div>
  );
}
