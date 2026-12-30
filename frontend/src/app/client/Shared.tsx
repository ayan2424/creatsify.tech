import { useState, useEffect, type ReactNode, type FormEvent } from 'react';
import { request } from './session';

export function Feed<T>({
  path,
  children,
}: {
  path: string;
  children: (data: T, refresh: () => void) => ReactNode;
}) {
  const [result, set] = useState<{ path: string; value: T }>(),
    [error, fail] = useState(''),
    [version, update] = useState(0);
  const refresh = () => update((n) => n + 1);
  useEffect(() => {
    let active = true;
    fail('');
    request<T>(path)
      .then((value) => {
        if (active) set({ path, value });
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [path, version]);
  if (error)
    return (
      <div role="alert">
        {error} <button onClick={refresh}>Retry</button>
      </div>
    );
  if (result?.path !== path)
    return (
      <div className="card skeleton" role="status">
        Loading…
      </div>
    );
  return children(result.value, refresh);
}
export function Action({
  path,
  children,
  done,
}: {
  path: string;
  children: ReactNode;
  done: (result: any) => void;
}) {
  const [error, fail] = useState(''),
    [busy, wait] = useState(false);
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    if (busy) return;
    const data = new FormData(form, (e.nativeEvent as SubmitEvent).submitter);
    wait(true);
    fail('');
    try {
      const result = await request(path, data);
      form.reset();
      done(result);
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <form className="stack" onSubmit={submit}>
      <fieldset className="stack" disabled={busy}>
        {children}
      </fieldset>
      {error && <p role="alert">{error}</p>}
    </form>
  );
}
export function money(currency: string, minor: number) {
  return (
    currency +
    ' ' +
    (minor / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  );
}
export function label(value: string) {
  return value.replaceAll('_', ' ');
}
