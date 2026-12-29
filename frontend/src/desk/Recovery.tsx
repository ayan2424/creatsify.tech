'use client';
import { useEffect, useState, type FormEvent } from 'react';
import { createPortal } from 'react-dom';
import { api } from './client';
import { Modal } from './Controls';

export default function Recovery() {
  const [open, show] = useState(false),
    [token, save] = useState(''),
    [busy, wait] = useState(false);
  const [error, fail] = useState(''),
    [done, complete] = useState(false);
  useEffect(() => {
    const match = location.hash.match(/^#reset=([a-f0-9]{64})$/);
    if (match) {
      save(match[1]);
      show(true);
      history.replaceState(history.state, '', location.pathname);
    }
  }, []);
  function close() {
    if (!busy) {
      show(false);
      save('');
      fail('');
      complete(false);
    }
  }
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    event.stopPropagation();
    const fields = new FormData(event.currentTarget);
    if (token && fields.get('password') !== fields.get('repeat')) {
      fail('The passwords don’t match.');
      return;
    }
    wait(true);
    fail('');
    try {
      if (token) await api('/reset', { token, password: fields.get('password') });
      else await api('/forgot', { email: fields.get('email') });
      complete(true);
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <>
      <button className="btn" type="button" onClick={() => show(true)}>
        Forgot password?
      </button>
      {open &&
        createPortal(
          <Modal title={token ? 'Set new password' : 'Recover account'} close={close}>
            {done ? (
              <div className="stack">
                <p>
                  {token
                    ? 'Password changed. Sign in again with your new password.'
                    : 'If your staff account is eligible, check your email for a link that expires in 15 minutes.'}
                </p>
                <button type="button" className="btn primary" onClick={close}>
                  Back to sign-in
                </button>
              </div>
            ) : (
              <form className="stack" onSubmit={submit}>
                {token ? (
                  <>
                    <label>
                      New password
                      <input
                        className="field"
                        name="password"
                        type="password"
                        autoComplete="new-password"
                        required
                        minLength={12}
                      />
                    </label>
                    <small>At least 12 characters, up to 72 bytes.</small>
                    <label>
                      Repeat password
                      <input
                        className="field"
                        name="repeat"
                        type="password"
                        autoComplete="new-password"
                        required
                      />
                    </label>
                  </>
                ) : (
                  <label>
                    Staff email
                    <input className="field" type="email" name="email" autoComplete="email" required />
                  </label>
                )}
                {error && <p role="alert">{error}</p>}
                <button className="btn primary" disabled={busy}>
                  {busy ? 'Please wait…' : token ? 'Reset password' : 'Send reset link'}
                </button>
              </form>
            )}
          </Modal>,
          document.body,
        )}
    </>
  );
}
