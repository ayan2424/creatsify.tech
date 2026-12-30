import { useState } from 'react';
import { api, useDesk } from './client';
import { Modal } from './Controls';

type Person = { contact: number; account: number | null; email: string; state: string };
export function PortalAccess({ client }: { client: number }) {
  const { user, toast, confirm } = useDesk();
  const [people, set] = useState<Person[]>(),
    [busy, wait] = useState(false),
    [error, fail] = useState('');
  if (user.role !== 'super_admin') return null;
  async function manage(p?: Person, action?: string) {
    if (
      p &&
      !(await confirm(
        action === 'invite'
          ? 'Give ' +
              p.email +
              ' access to all client-facing projects, billing, support and software on this account?'
          : 'Revoke this login and all its devices?',
      ))
    )
      return;
    wait(true);
    fail('');
    try {
      set(
        (
          await api(
            '/portal?client=' + client,
            p ? { client, contact: p.contact, account: p.account ?? 0, action } : undefined,
          )
        ).people,
      );
      if (p) toast(action === 'invite' ? 'Invitation sent' : 'Access revoked');
    } catch (e) {
      fail((e as Error).message);
      if (!p) set([]);
    } finally {
      wait(false);
    }
  }
  return (
    <>
      <button className="btn" disabled={busy} onClick={() => manage()}>
        Portal access
      </button>
      {people && (
        <Modal title="Portal access" close={() => set(undefined)}>
          <div className="stack">
            <p>Invitations expire after 24 hours. Each contact can see all shared records for this client.</p>
            {people.map((p) => (
              <div className="row spread" key={p.contact}>
                <span style={{ overflowWrap: 'anywhere' }}>
                  {p.email} · {p.account ? p.state : 'No access'}
                </span>
                {p.state !== 'Active' && (
                  <button className="btn" disabled={busy || !p.email} onClick={() => manage(p, 'invite')}>
                    {p.account ? 'Resend' : 'Invite'}
                  </button>
                )}
                {!!p.account && (
                  <button className="btn" disabled={busy} onClick={() => manage(p, 'revoke')}>
                    Revoke
                  </button>
                )}
              </div>
            ))}
            {error && <p role="alert">{error}</p>}
          </div>
        </Modal>
      )}
    </>
  );
}
