'use client';
import { useEffect, useState, type FormEvent } from 'react';
import { Fingerprint, KeyRound, MonitorSmartphone, Plus, ShieldCheck, UserRound } from 'lucide-react';
import { api, useDesk } from './client';
import { Failure, Modal, Skeleton } from './Controls';
import './security.css';

type Session = { current: boolean; agent: string; started: number; last_seen: number };
type Protection = { enabled: boolean; available: boolean; remaining: number; sessions: Session[] };
type Role = {
  slug: string;
  name: string;
  builtin: boolean;
  permissions: string[];
  scopes: Record<string, string>;
};
type Access = { roles: Role[]; catalog: Record<string, string[]>; assignable: string[] };
type Staff = { id: number; name: string; email: string; phone: string; role: string; status: string };
type Directory = {
  users: Staff[];
  roles: Pick<Role, 'slug' | 'name'>[];
  members: { id: number; name: string; user_id: number | null }[];
};
const label = (key: string) => key.replaceAll('-', ' ').replace(/\b\w/g, (c) => c.toUpperCase());
const info = (error: unknown) =>
  error instanceof Error ? error.message : 'Unable to complete your request.';
const requirements = 'At least 12 characters, up to 72 bytes.';
const dateTime = (time: number) =>
  new Date(time * 1000).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });

function useData<T>(path: string) {
  const [data, set] = useState<T>(),
    [error, fail] = useState(''),
    [revision, bump] = useState(0);
  useEffect(() => {
    let live = true;
    fail('');
    api<T>(path)
      .then((result) => {
        if (live) set(result);
      })
      .catch((e) => {
        if (live) fail(info(e));
      });
    return () => {
      live = false;
    };
  }, [path, revision]);
  const reload = () => bump((v) => v + 1);
  return { data, reload, placeholder: error ? <Failure message={error} retry={reload} /> : <Skeleton /> };
}

function ProtectionPanel() {
  const { user, toast, confirm } = useDesk();
  const { data, reload, placeholder } = useData<Protection>('/security');
  const [action, choose] = useState(''),
    [secret, setup] = useState(''),
    [codes, store] = useState<string[]>([]);
  const [busy, wait] = useState(false),
    [error, fail] = useState('');
  if (!data) return placeholder;
  function close() {
    choose('');
    setup('');
    store([]);
    fail('');
  }
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const fields = Object.fromEntries(new FormData(event.currentTarget));
    if (fields.newPassword && fields.newPassword !== fields.repeat) {
      fail('The passwords don’t match.');
      return;
    }
    wait(true);
    fail('');
    try {
      const result = await api<{ key?: string; codes?: string[] }>('/security', { action, ...fields });
      if (result.key) {
        setup(result.key);
        choose('enable');
        return;
      }
      if (result.codes?.length) {
        store(result.codes);
        setup('');
        choose('codes');
      } else close();
      reload();
      toast('Security settings updated.');
    } catch (e) {
      fail(info(e));
    } finally {
      wait(false);
    }
  }
  async function revoke() {
    if (!(await confirm('Sign out of every other device?'))) return;
    try {
      await api('/security', { action: 'revoke' });
      reload();
      toast('Other sessions ended.');
    } catch (e) {
      toast(info(e));
    }
  }
  const titles: Record<string, string> = {
    password: 'Change password',
    setup: 'Connect authenticator',
    enable: 'Verify authenticator',
    disable: 'Turn off two-factor',
    codes: 'Save recovery codes',
  };
  return (
    <div className="stack">
      <div className="security-grid">
        <section className="panel stack">
          <KeyRound className="accent" />
          <h2>Account password</h2>
          <p>{user.email}</p>
          <button className="btn" onClick={() => choose('password')}>
            Change password
          </button>
        </section>
        <section className="panel stack">
          <Fingerprint className="accent" />
          <h2>Two-factor sign-in</h2>
          <p>
            {data.enabled
              ? 'Enabled · ' + data.remaining + ' recovery codes left'
              : data.available
                ? 'Verify your identity with an authenticator app.'
                : 'Ask the server owner to configure DESK_MFA_KEY and PHP sodium.'}
          </p>
          {data.enabled && !data.available && <p>The authenticator is unavailable. Use a recovery code.</p>}
          {(data.enabled || data.available) && (
            <button className="btn" onClick={() => choose(data.enabled ? 'disable' : 'setup')}>
              {data.enabled ? 'Turn off two-factor' : 'Set up authenticator'}
            </button>
          )}
        </section>
      </div>
      <section className="panel stack">
        <div className="row spread">
          <h2>Active sessions</h2>
          {data.sessions.length > 1 && (
            <button className="btn" onClick={revoke}>
              Sign out other devices
            </button>
          )}
        </div>
        {data.sessions.map((row, i) => (
          <div key={i} className="security-entry">
            <MonitorSmartphone size={22} />
            <div>
              <b>{row.current ? 'This device' : 'Other device'}</b>
              <p>{row.agent || 'Unknown browser'}</p>
              <small>
                Last active {dateTime(row.last_seen)} · Signed in {dateTime(row.started)}
              </small>
            </div>
          </div>
        ))}
      </section>
      {action && (
        <Modal
          title={titles[action]}
          close={() => {
            if (!busy) close();
          }}
        >
          {action === 'codes' ? (
            <div className="stack">
              <p>Save each single-use code securely. You won’t see these again.</p>
              <div className="security-codes">
                {codes.map((c) => (
                  <code key={c}>{c}</code>
                ))}
              </div>
              <button className="btn primary" onClick={close}>
                I saved my codes
              </button>
            </div>
          ) : (
            <form className="stack" onSubmit={submit}>
              <label>
                Current password
                <input
                  className="field"
                  type="password"
                  name="password"
                  autoComplete="current-password"
                  required
                />
              </label>
              {action === 'password' && (
                <>
                  <label>
                    New password
                    <input
                      className="field"
                      type="password"
                      name="newPassword"
                      autoComplete="new-password"
                      minLength={12}
                      required
                    />
                  </label>
                  <small>{requirements}</small>
                  <label>
                    Repeat new password
                    <input
                      className="field"
                      type="password"
                      name="repeat"
                      autoComplete="new-password"
                      required
                    />
                  </label>
                </>
              )}
              {secret && (
                <>
                  <p>
                    In your authenticator app, add Creatsify as a time-based account using this setup key.
                  </p>
                  <code className="security-key">{secret}</code>
                </>
              )}
              {(data.enabled || secret) && (
                <label>
                  {secret ? 'Six-digit code' : 'Authenticator or recovery code'}
                  <input className="field" name="code" autoComplete="one-time-code" required />
                </label>
              )}
              {error && <p role="alert">{error}</p>}
              <button type="submit" className="btn primary" disabled={busy}>
                {busy ? 'Checking…' : titles[action]}
              </button>
            </form>
          )}
        </Modal>
      )}
    </div>
  );
}

function StaffPanel() {
  const { user, toast, confirm } = useDesk();
  const { data, reload, placeholder } = useData<Directory>('/users');
  const [editing, edit] = useState<Staff>(),
    [search, filter] = useState(''),
    [error, fail] = useState(''),
    [busy, wait] = useState(false);
  if (!data) return placeholder;
  const mine = editing?.id === user.id;
  const roles = new Map(data.roles.map((role) => [role.slug, role.name]));
  const rows = data.users.filter((r) =>
    [r.name, r.email, roles.get(r.role)].join(' ').toLowerCase().includes(search.toLowerCase()),
  );
  function open(row?: Staff) {
    edit(row);
    fail('');
  }
  async function save(fields: Record<string, unknown>) {
    if (
      !editing ||
      (fields.remove && !(await confirm('Remove ' + editing.name + ' and end all their sessions?')))
    )
      return;
    wait(true);
    fail('');
    try {
      await api('/users', { ...editing, ...fields });
      open();
      reload();
      toast(fields.remove ? 'Account removed.' : 'Staff account saved.');
    } catch (e) {
      fail(info(e));
    } finally {
      wait(false);
    }
  }
  return (
    <section className="panel stack">
      <div className="row spread">
        <input
          className="field"
          type="search"
          placeholder="Search staff"
          aria-label="Search staff"
          value={search}
          onChange={(e) => filter(e.target.value)}
        />
        <button
          className="btn primary"
          onClick={() => open({ id: 0, name: '', email: '', phone: '', role: 'editor', status: 'active' })}
        >
          <Plus size={16} />
          Add staff
        </button>
      </div>
      {!rows.length && <p>No staff match this search.</p>}
      {rows.map((row) => (
        <div className="security-entry" key={row.id}>
          <UserRound className="accent" />
          <div>
            <b>
              {row.name}
              {row.id === user.id ? ' (you)' : ''}
            </b>
            <p>{row.email}</p>
            <small>
              {roles.get(row.role)} · {label(row.status)}
            </small>
          </div>
          <button className="btn" onClick={() => open(row)}>
            Edit
          </button>
        </div>
      ))}
      {editing && (
        <Modal
          title={editing.id ? 'Edit staff' : 'Add staff'}
          close={() => {
            if (!busy) open();
          }}
        >
          <form
            className="stack"
            onSubmit={(e) => {
              e.preventDefault();
              save(Object.fromEntries(new FormData(e.currentTarget)));
            }}
          >
            <label>
              Full name
              <input className="field" name="name" required maxLength={100} defaultValue={editing.name} />
            </label>
            <label>
              Email
              <input
                className="field"
                type="email"
                name="email"
                required
                maxLength={150}
                readOnly={mine}
                defaultValue={editing.email}
              />
            </label>
            <label>
              Phone
              <input
                className="field"
                name="phone"
                type="tel"
                maxLength={50}
                defaultValue={editing.phone || ''}
              />
            </label>
            <div className="security-grid">
              <label>
                Role
                <select className="field" name="role" disabled={mine} defaultValue={editing.role}>
                  {data.roles.map((r) => (
                    <option key={r.slug} value={r.slug}>
                      {r.name}
                    </option>
                  ))}
                </select>
              </label>
              <label>
                Status
                <select className="field" name="status" disabled={mine} defaultValue={editing.status}>
                  {['active', 'inactive', 'suspended'].map((s) => (
                    <option key={s} value={s}>
                      {label(s)}
                    </option>
                  ))}
                </select>
              </label>
            </div>
            <label>
              Team profile
              <select
                className="field"
                name="member"
                defaultValue={data.members.find((m) => m.user_id === editing.id)?.id || 0}
              >
                <option value={0}>Unlinked</option>
                {data.members
                  .filter((m) => !m.user_id || m.user_id === editing.id)
                  .map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.name}
                    </option>
                  ))}
              </select>
            </label>
            {!mine && (
              <>
                <label>
                  {editing.id ? 'New password (optional)' : 'Password'}
                  <input
                    name="password"
                    type="password"
                    className="field"
                    required={!editing.id}
                    minLength={12}
                    autoComplete="new-password"
                  />
                </label>
                <small>{requirements}</small>
              </>
            )}
            {error && <p role="alert">{error}</p>}
            <div className="row">
              <button className="btn primary" disabled={busy}>
                Save account
              </button>
              {!!editing.id && !mine && editing.role !== 'super_admin' && (
                <button type="button" className="btn" disabled={busy} onClick={() => save({ remove: true })}>
                  Delete account
                </button>
              )}
            </div>
          </form>
        </Modal>
      )}
    </section>
  );
}

const emptyRole: Role = { slug: '', name: '', builtin: false, permissions: [], scopes: {} };
function RolePanel() {
  const { toast, confirm } = useDesk();
  const { data, reload, placeholder } = useData<Access>('/roles');
  const [role, edit] = useState<Role>(),
    [error, fail] = useState(''),
    [busy, wait] = useState(false);
  if (!data) return placeholder;
  function open(r?: Role) {
    edit(r);
    fail('');
  }
  async function save(remove = false) {
    if (!role || (remove && !(await confirm('Delete this role?')))) return;
    wait(true);
    fail('');
    try {
      await api('/roles', { ...role, remove });
      open();
      reload();
      toast(remove ? 'Role deleted.' : 'Permissions saved.');
    } catch (e) {
      fail(info(e));
    } finally {
      wait(false);
    }
  }
  function toggle(module: string, action: string, enabled: boolean) {
    if (!role) return;
    const key = module + '.' + action;
    const permissions = enabled
      ? [...role.permissions, key]
      : role.permissions.filter((p) => (action === 'view' ? !p.startsWith(module + '.') : p !== key));
    const scopes = { ...role.scopes };
    if (action === 'view' && enabled) scopes[module] = data?.assignable.includes(module) ? 'assigned' : 'all';
    edit({ ...role, permissions, scopes });
  }
  return (
    <section className="panel stack">
      <div className="row spread">
        <h2>Staff roles</h2>
        <button className="btn primary" onClick={() => open(emptyRole)}>
          <Plus size={16} />
          New role
        </button>
      </div>
      {data.roles.map((r) => (
        <div className="security-entry" key={r.slug}>
          <ShieldCheck className="accent" />
          <div>
            <b>{r.name}</b>
            <p>
              {r.builtin ? 'Built-in' : 'Custom'} · {Object.keys(r.scopes).length} modules
            </p>
          </div>
          <button className="btn" onClick={() => open(r)}>
            {r.builtin ? 'View' : 'Edit'}
          </button>
        </div>
      ))}
      {role && (
        <Modal
          title={role.builtin ? role.name : role.slug ? 'Edit role' : 'New role'}
          wide
          close={() => {
            if (!busy) open();
          }}
        >
          {role.builtin ? (
            <div className="stack">
              <p>Built-in access is fixed. Create a custom role for narrower access.</p>
              <div className="security-grid">
                {Object.keys(role.scopes).map((module) => (
                  <b key={module}>{label(module)}</b>
                ))}
              </div>
            </div>
          ) : (
            <form
              className="stack"
              onSubmit={(event) => {
                event.preventDefault();
                save();
              }}
            >
              <label>
                Role name
                <input
                  className="field"
                  required
                  maxLength={50}
                  value={role.name}
                  onChange={(e) => edit({ ...role, name: e.target.value })}
                />
              </label>
              <p>Select View to unlock additional actions. Changes sign affected staff out.</p>
              {Object.entries(data.catalog).map(([module, actions]) => {
                const enabled = role.permissions.includes(module + '.view');
                return (
                  <div className="security-module" key={module}>
                    <b>{label(module)}</b>
                    <div className="row">
                      {actions.map((action) => (
                        <label key={action}>
                          <input
                            type="checkbox"
                            aria-label={label(module) + ' ' + action}
                            checked={role.permissions.includes(module + '.' + action)}
                            disabled={action !== 'view' && !enabled}
                            onChange={(e) => toggle(module, action, e.target.checked)}
                          />
                          {label(action)}
                        </label>
                      ))}
                      {enabled && data.assignable.includes(module) && (
                        <select
                          className="field"
                          aria-label={label(module) + ' scope'}
                          value={role.scopes[module]}
                          onChange={(e) =>
                            edit({ ...role, scopes: { ...role.scopes, [module]: e.target.value } })
                          }
                        >
                          <option value="assigned">Assigned only</option>
                          <option value="all">All records</option>
                        </select>
                      )}
                    </div>
                  </div>
                );
              })}
              {error && <p role="alert">{error}</p>}
              <div className="row">
                <button className="btn primary" disabled={busy}>
                  Save role
                </button>
                {role.slug && (
                  <button className="btn" type="button" disabled={busy} onClick={() => save(true)}>
                    Delete role
                  </button>
                )}
              </div>
            </form>
          )}
        </Modal>
      )}
    </section>
  );
}

export default function Security({ section }: { section: string }) {
  return (
    <div className="desk-security">
      {section === 'users' ? <StaffPanel /> : section === 'roles' ? <RolePanel /> : <ProtectionPanel />}
    </div>
  );
}
