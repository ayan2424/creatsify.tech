'use client';
import { WorkspaceArt } from '@/components/ui/WorkspaceArt';
import { FluffyGreeting } from '@/components/ui/FluffyGreeting';
import { useState, type FormEvent } from 'react';
import { ArrowRight, Eye, EyeOff, LockKeyhole, Mail, ShieldCheck } from 'lucide-react';
import Recovery from './Recovery';
import { api, type Session } from './client';

export default function Login({
  signedIn,
  expired,
}: {
  signedIn: (data: Session) => void;
  expired: boolean;
}) {
  const [show, reveal] = useState(false),
    [code, challenge] = useState(false),
    [busy, wait] = useState(false);
  const [error, setError] = useState(expired ? 'Session expired. Sign in again.' : '');
  async function login(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const fields = Object.fromEntries(new FormData(e.currentTarget));
    wait(true);
    setError('');
    try {
      if (!fields.email || !fields.password) throw Error('Enter your email and password.');
      const data = await api<Session>('/login', fields);
      if (data.requiresCode) {
        challenge(true);
        return;
      }
      if (data.user) signedIn(data);
    } catch (err) {
      setError((err as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <main className="desk-login">
      <div className="login-pair panel">
        <aside>
          <WorkspaceArt />
          <a href="/">
            <img width="148" src="/assets/brand/creatsify-logo-dark.svg" alt="Creatsify" />
          </a>
          <FluffyGreeting className="login-fluffy" thinking={!!error || code || busy} />
          <div>
            <b>Creatsify Studio</b>
            <p>Projects, conversations and the people behind them.</p>
          </div>
        </aside>
        <form className="stack" noValidate onSubmit={login}>
          <div>
            <ShieldCheck size={30} className="accent" />
            <h1>{code ? 'Verify your sign-in' : 'Welcome back'}</h1>
            <p>
              {code ? 'Use your authenticator app or a recovery code.' : 'Sign in to your studio workspace.'}
            </p>
          </div>
          <div hidden={code}>
            <label htmlFor="email">Email address</label>
            <div className="login-input">
              <Mail />
              <input
                id="email"
                type="email"
                name="email"
                autoComplete="username"
                placeholder="you@company.com"
              />
            </div>
            <label htmlFor="password">Password</label>
            <div className="login-input">
              <LockKeyhole />
              <input
                id="password"
                name="password"
                autoComplete="current-password"
                type={show ? 'text' : 'password'}
                placeholder="Your password"
              />
              <button
                className="icon-btn"
                type="button"
                onClick={() => reveal(!show)}
                aria-label={show ? 'Hide password' : 'Show password'}
              >
                {show ? <EyeOff /> : <Eye />}
              </button>
            </div>
          </div>
          {code && (
            <>
              <input
                className="field"
                aria-label="Verification code"
                name="code"
                autoComplete="one-time-code"
                autoFocus
              />
              <button className="btn" type="button" onClick={() => challenge(false)}>
                Back
              </button>
            </>
          )}
          {error && <span role="alert">{error}</span>}
          <button className="btn primary" type="submit" disabled={busy}>
            {busy ? 'Checking…' : code ? 'Verify' : 'Sign in'} <ArrowRight size={17} />
          </button>
          <Recovery />
          {!code && <a className="btn" href="/client">Looking for the client portal?</a>}
        </form>
      </div>
    </main>
  );
}
