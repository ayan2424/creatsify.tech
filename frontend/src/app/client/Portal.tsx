'use client';
import { FluffyGreeting } from '@/components/ui/FluffyGreeting';
import { Support } from './Support';
import { Software } from './Software';
import { Billing } from './Billing';
import { Projects } from './Projects';
import { Overview } from './Overview';
import { useEffect, useState, type FormEvent } from 'react';
import { ShieldCheck, LogOut, ArrowRight, Monitor } from 'lucide-react';
import { request, type Session, type User } from './session';
import './portal.css';

function Auth({
  registration,
  proof,
  refresh,
}: {
  registration: string;
  proof: string;
  refresh: () => Promise<void>;
}) {
  const [mode, set] = useState(proof ? 'password' : 'login'),
    [note, show] = useState(''),
    [busy, wait] = useState(false);
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    wait(true);
    show('');
    const data = new FormData(e.currentTarget);
    if (mode === 'password') data.set('token', proof);
    try {
      await request(mode, data);
      if (mode === 'login') await refresh();
      else {
        show(
          mode === 'password'
            ? 'Password saved. Sign in to continue.'
            : 'If the details match, check your email for a private link.',
        );
        set('login');
      }
    } catch (e) {
      show((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <section className="gate card">
      <div className="portrait">
        <FluffyGreeting thinking={busy || mode !== 'login'} />
        <div>
          <small>CREATSIFY STUDIO</small>
          <h1>Your client workspace</h1>
          <p>Follow projects, review files and keep track of invoices.</p>
        </div>
      </div>
      <form onSubmit={submit} key={mode} className="stack">
        <ShieldCheck size={30} />
        <h2>
          {mode === 'login'
            ? 'Welcome back'
            : mode === 'forgot'
              ? 'Reset password'
              : mode === 'password'
                ? 'Choose a password'
                : 'Request access'}
        </h2>
        {mode !== 'password' && (
          <label>
            Email address
            <input autoComplete="email" type="email" name="email" required />
          </label>
        )}
        {mode === 'request' && (
          <label>
            Verified Gumroad sale ID
            <input name="sale" required />
          </label>
        )}
        {(mode === 'login' || mode === 'password') && (
          <label>
            {mode === 'password' ? 'New password · at least 12 characters' : 'Password'}
            <input
              type="password"
              name="password"
              required
              minLength={12}
              maxLength={72}
              autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
            />
          </label>
        )}
        {mode === 'login' && (
          <details>
            <summary>Use an authenticator or recovery code</summary>
            <input aria-label="Verification code" name="code" autoComplete="one-time-code" />
          </details>
        )}
        {note && <p role="status">{note}</p>}
        <button disabled={busy} className="primary">
          {busy
            ? 'Please wait…'
            : mode === 'login'
              ? 'Sign in'
              : mode === 'password'
                ? 'Save password'
                : 'Send link'}
          <ArrowRight size={17} />
        </button>
        <button
          type="button"
          onClick={() => {
            show('');
            set(mode === 'login' ? 'forgot' : 'login');
          }}
        >
          {mode === 'login' ? 'Forgot password?' : 'Back to sign in'}
        </button>
        {mode === 'login' &&
          (registration === 'purchase' ? (
            <button type="button" onClick={() => set('request')}>
              Activate a purchase
            </button>
          ) : registration === 'approval' ? (
            <a href="/support">Request access from the studio</a>
          ) : (
            <small>New here? Use the invitation in your email. <a href="/support">Get help</a></small>
          ))}
      </form>
    </section>
  );
}

function Security({ user, refresh }: { user: User; refresh: () => Promise<void> }) {
  const [key, set] = useState(''),
    [codes, save] = useState<string[]>([]),
    [note, show] = useState('');
  async function run(action: string, data: FormData | Record<string, unknown> = {}) {
    try {
      show('');
      const result = await request(action, data);
      if (result.key) set(result.key);
      else {
        if (result.codes) {
          save(result.codes);
          set('');
          show('Security settings saved.');
        }
        await refresh();
      }
    } catch (e) {
      show((e as Error).message);
    }
  }
  return (
    <div className="grid">
      <section className="stack card">
        <ShieldCheck />
        <h2>Account security</h2>
        <p>{user.email}</p>
        <p>Authenticator · {user.mfa ? 'On' : 'Off'}</p>
        {note && <p role="status">{note}</p>}
        {codes.length > 0 && (
          <div>
            <strong>Save these one-time recovery codes now</strong>
            {codes.map((c) => (
              <pre key={c}>{c}</pre>
            ))}
            <button onClick={() => save([])}>I saved them</button>
          </div>
        )}
        {!user.mfa &&
          !key &&
          (user.available ? (
            <button onClick={() => run('setup')}>Set up authenticator</button>
          ) : (
            <p>Authenticator setup is unavailable. Contact the studio.</p>
          ))}
        {key && (
          <p>
            Enter this time-based key in your authenticator within 10 minutes. <strong>{key}</strong>
          </p>
        )}
        {(key || !!user.mfa) && (
          <form
            className="stack"
            onSubmit={(e) => {
              e.preventDefault();
              run('security', new FormData(e.currentTarget));
              e.currentTarget.reset();
            }}
          >
            <label>
              Current password
              <input name="password" type="password" autoComplete="current-password" required />
            </label>
            <label>
              Verification code
              <input name="code" autoComplete="one-time-code" required />
            </label>
            <button>{user.mfa ? 'Disable authenticator' : 'Confirm and enable'}</button>
          </form>
        )}
        <button
          onClick={() =>
            request('forgot', { email: user.email })
              .then(() => show('Check your inbox for a password reset link.'))
              .catch((e) => show(e.message))
          }
        >
          Email password reset link
        </button>
      </section>
      <section className="card stack">
        <Monitor />
        <h2>Signed-in devices</h2>
        {user.devices.map((d) => (
          <article key={d.id}>
            <small>
              {d.current ? 'This device' : 'Other device'} · {new Date(d.seen * 1000).toLocaleString()}
            </small>
            <p>{d.agent}</p>
            {!d.current && <button onClick={() => run('remove', { device: d.id })}>Sign out device</button>}
          </article>
        ))}
      </section>
    </div>
  );
}

export default function Portal() {
  const [session, set] = useState<Session>(),
    [issue, fail] = useState(''),
    [proof, remember] = useState(''),
    [tab, go] = useState('Overview');
  async function refresh() {
    set(await request<Session>('session'));
    fail('');
  }
  useEffect(() => {
    const value = new URLSearchParams(location.hash.slice(1)).get('access');
    if (value) {
      remember(value);
      history.replaceState(null, '', '/client');
    }
    refresh().catch(() => fail('Unable to open the workspace.'));
    function restore(e: PageTransitionEvent) {
      if (e.persisted) location.reload();
    }
    window.addEventListener('pageshow', restore);
    return () => window.removeEventListener('pageshow', restore);
  }, []);
  const user = session?.user;
  return (
    <main className="portal">
      <div className="wrap">
        <header>
          <a href="/">
            <img width="142" alt="Creatsify" src="/assets/brand/creatsify-logo-dark.svg" />
          </a>
          {user && (
            <button onClick={() => request('logout', {}).finally(() => location.replace('/client'))}>
              <LogOut size={16} />
              Sign out
            </button>
          )}
        </header>
        {issue ? (
          <button onClick={() => location.reload()}>{issue} Retry</button>
        ) : !session ? (
          <div className="card" role="status">
            Opening your workspace…
          </div>
        ) : !user ? (
          <Auth registration={session.registration} proof={proof} refresh={refresh} />
        ) : (
          <>
            <small>{user.company || 'Client workspace'}</small>
            <h1>{user.name}</h1>
            <nav aria-label="Workspace">
              {['Overview', 'Projects', 'Billing', 'Software', 'Support', 'Security'].map((item) => (
                <button key={item} aria-current={tab === item ? 'page' : undefined} onClick={() => go(item)}>
                  {item}
                </button>
              ))}
            </nav>
            {tab === 'Overview' && <Overview user={user} refresh={refresh} />}
            {tab === 'Projects' && <Projects />}
            {tab === 'Billing' && <Billing />}
            {tab === 'Software' && <Software />}
            {tab === 'Support' && <Support />}
            {tab === 'Security' && <Security user={user} refresh={refresh} />}
          </>
        )}
      </div>
    </main>
  );
}
