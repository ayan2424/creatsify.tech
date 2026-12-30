'use client';
import { useState, useEffect, type FormEvent } from 'react';
import Link from 'next/link';
import {
  ArrowUpRight,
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

const sources = {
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
};
const endpoint = '/records/clients/activity';
const contactFields = { name: 'Name', position: 'Job title', email: 'Email', phone: 'Phone' };

export function ClientWorkspace({ id }: { id: number }) {
  const { toast, confirm, can } = useDesk();
  const [activity, set] = useState<Activity>();
  const [kind, filter] = useState('');
  const [page, go] = useState(1);
  const [version, refresh] = useState(0);
  const [error, fail] = useState('');
  const [form, open] = useState<'contact' | 'note' | ''>('');
  const [contact, select] = useState<Contact>();
  const [pending, wait] = useState(false);
  const [issue, report] = useState('');
  useEffect(() => {
    let live = true;
    fail('');
    set(undefined);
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
  }, [id, page, kind, version]);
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
      if (form === 'note') {
        go(1);
        filter('');
      }
      open('');
      refresh((v) => v + 1);
      toast(
        form === 'note'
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
    if (form === 'note') void save('/records/notes/new', { ...data, client_id: id });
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
          <h2>Activity</h2>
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
            return (
              <Link
                key={event.kind + event.id}
                className={styles.item}
                href={'/admin/' + route + '/' + event.target}
              >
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
                <ArrowUpRight size={17} />
              </Link>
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
      {form && (
        <Modal
          drawer
          title={form === 'note' ? 'Log activity' : contact ? 'Edit contact' : 'Add contact'}
          close={() => {
            if (!pending) open('');
          }}
        >
          <form className={'stack ' + styles.form} onSubmit={submit} noValidate>
            {form === 'contact' ? (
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
              {form === 'note' ? 'Save activity' : 'Save contact'}
            </button>
          </form>
        </Modal>
      )}
    </div>
  );
}
