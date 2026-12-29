'use client';

import { useEffect, useState } from 'react';
import { ArrowUpRight, Search, Smartphone, Globe, FileSearch, ShieldCheck } from 'lucide-react';
import { api, useDesk } from './client';
import { Failure, Skeleton } from './Controls';
import styles from './SEO.module.css';

type Settings = {
  title: string;
  description: string;
  image: string;
  alt?: string;
  revision: number;
  canonical?: string;
  redirect?: string;
  noindex?: boolean;
  nofollow?: boolean;
  adminInstall?: boolean;
  siteInstall?: boolean;
  verification?: string;
};
type Info = { paths: string[]; values: Settings; excluded: string[] };
type Check = { path: string; problems: string[] };

const headings = {
  site: 'Site defaults',
  page: 'Page metadata',
  audit: 'Site check',
  pwa: 'App settings',
};
type Tab = keyof typeof headings;

async function auditPage(path: string, signal: AbortSignal, seen: Map<string, string>): Promise<Check> {
  const problems: string[] = [];
  try {
    const result = await fetch(path, { cache: 'no-store', credentials: 'omit', signal, redirect: 'manual' });
    if (result.type === 'opaqueredirect') return { path, problems: ['Redirected page'] };
    if (!result.ok || !result.headers.get('content-type')?.includes('text/html'))
      return { path, problems: ['Unavailable'] };
    const template = document.createElement('template');
    template.innerHTML = await result.text();
    const page = template.content;
    const title = page.querySelector('title')?.textContent?.trim();
    if (!title) problems.push('Missing title');
    else if (seen.has(title)) problems.push('Same title as ' + seen.get(title));
    else seen.set(title, path);
    if (!page.querySelector('meta[name="description"]')?.getAttribute('content')?.trim())
      problems.push('Missing description');
    const canonical = page.querySelector('link[rel="canonical"]')?.getAttribute('href');
    if (!canonical || !/^https?:\/\//i.test(canonical)) problems.push('Check canonical URL');
    const count = page.querySelectorAll('img:not([alt])').length;
    if (count) problems.push(count + ' images without alt attributes');
  } catch {
    problems.push('Could not load');
  }
  return { path, problems };
}

function Audit({ paths, excluded }: Pick<Info, 'paths' | 'excluded'>) {
  const [checks, record] = useState<Check[]>([]),
    [running, start] = useState(false);
  useEffect(() => {
    if (!running) return;
    const task = new AbortController();
    const titles = new Map<string, string>();
    record([]);
    (async () => {
      for (const path of paths) {
        if (task.signal.aborted) return;
        if (!/^\/(?:[a-z0-9_-]+\/?)*$/i.test(path)) continue;
        const value = await auditPage(path, task.signal, titles);
        if (task.signal.aborted) return;
        record((rows) => [...rows, value]);
      }
      start(false);
    })();
    return () => task.abort();
  }, [paths, running]);
  const issues = checks.filter((c) => c.problems.length > 0);
  return (
    <section className="panel stack">
      <div className="row spread">
        <h2>Published pages</h2>
        <button className="btn primary" onClick={() => start(!running)}>
          <FileSearch size={16} />
          {running ? 'Stop scan' : 'Scan pages'}
        </button>
      </div>
      <p>Check titles, descriptions, canonical URLs, image labels and page availability.</p>
      <span role="status">
        {checks.length} of {paths.length} checked · {issues.length} to review
      </span>
      <div className={styles.results}>
        {issues.map((item) => (
          <div className="row spread" key={item.path}>
            <b>{item.path}</b>
            <span>{item.problems.join(' · ')}</span>
          </div>
        ))}
      </div>
      <h3>Sitemap exclusions</h3>
      <p>{excluded.length ? excluded.join(', ') : 'No page exclusions.'}</p>
      <a className="btn" href="/sitemap.xml" target="_blank" rel="noopener">
        Open XML sitemap <ArrowUpRight size={15} />
      </a>
    </section>
  );
}

export default function SEO() {
  const { can, user, toast, confirm } = useDesk();
  const [tab, choose] = useState<Tab>('site'),
    [page, pick] = useState('/');
  const [report, load] = useState<Info>(),
    [value, edit] = useState<Settings>();
  const [error, fail] = useState(''),
    [busy, save] = useState(false),
    [revision, reload] = useState(0);
  const path = tab === 'page' ? page : 'site';
  const permitted = can('seo.edit');
  const owner = user.role === 'super_admin';
  const dirty = report && value && JSON.stringify(report.values) !== JSON.stringify(value);
  const change = (update: Partial<Settings>) => edit((v) => v && { ...v, ...update });
  const discard = async () => !dirty || (await confirm('Discard these unsaved settings?'));
  useEffect(() => {
    let active = true;
    load(undefined);
    edit(undefined);
    fail('');
    api<Info>('/seo?path=' + encodeURIComponent(path))
      .then((info) => {
        if (active) {
          load(info);
          edit(info.values);
        }
      })
      .catch((err) => {
        if (active) fail(err.message);
      });
    return () => {
      active = false;
    };
  }, [path, revision, tab]);
  async function apply() {
    if (!value || !permitted || busy) return;
    if (
      (value.redirect || value.noindex) &&
      !(await confirm('This change can remove the page from search results. Continue?'))
    )
      return;
    save(true);
    try {
      await api('/seo', { path, values: value });
      toast('Saved. Public metadata refreshes after revalidation.');
      reload((r) => r + 1);
    } catch (e) {
      toast((e as Error).message);
    } finally {
      save(false);
    }
  }
  const site = path === 'site';
  return (
    <div className={'stack ' + styles.editor}>
      <header className="row spread">
        <h1>SEO manager</h1>
        {permitted && tab !== 'audit' && (
          <button className="btn primary" disabled={busy || !dirty} onClick={apply}>
            Save changes
          </button>
        )}
      </header>
      <nav className="row" aria-label="Search and installation settings">
        {(Object.keys(headings) as Tab[]).map((k) => (
          <button
            className={'btn ' + (tab === k ? 'primary' : '')}
            key={k}
            aria-pressed={tab === k}
            disabled={busy}
            onClick={async () => {
              if (tab !== k && (await discard())) choose(k);
            }}
          >
            {headings[k]}
          </button>
        ))}
      </nav>
      {error ? (
        <Failure message={error} retry={() => reload((r) => r + 1)} />
      ) : !report || !value ? (
        <Skeleton />
      ) : tab === 'audit' ? (
        <Audit paths={report.paths} excluded={report.excluded} />
      ) : tab === 'pwa' ? (
        <section className="panel stack">
          <h2 className="row">
            <Smartphone size={21} />
            Installable apps
          </h2>
          <p>
            Choose where to offer installation on supported browsers. Users can also install from their
            browser menu.
          </p>
          <label className="row">
            <input
              type="checkbox"
              disabled={!permitted}
              checked={!!value.siteInstall}
              onChange={(e) => change({ siteInstall: e.target.checked })}
            />
            Offer Creatsify on the public site
          </label>
          <label className="row">
            <input
              type="checkbox"
              disabled={!permitted || !owner}
              checked={!!value.adminInstall}
              onChange={(e) => change({ adminInstall: e.target.checked })}
            />
            Offer Studio on the staff dashboard
          </label>
          <p className="row">
            <ShieldCheck size={18} />
            Staff records require a connection. Only static app resources and the offline notice are cached.
          </p>
        </section>
      ) : (
        <div className={styles.columns}>
          <section className="panel stack">
            {site ? (
              <h2>Website identity</h2>
            ) : (
              <label>
                Published page
                <select
                  className="field"
                  disabled={busy}
                  value={page}
                  onChange={async (e) => {
                    const next = e.target.value;
                    if (await discard()) pick(next);
                  }}
                >
                  {report.paths.map((p) => (
                    <option key={p}>{p}</option>
                  ))}
                </select>
              </label>
            )}
            <p>Leave fields empty to keep the original content.</p>
            <fieldset className="stack" disabled={busy || !permitted}>
              <label>
                <span className="row spread">
                  {site ? 'Homepage title' : 'Page title'}
                  <small>{value.title.length} / 150</small>
                </span>
                <input
                  className="field"
                  value={value.title}
                  maxLength={150}
                  onChange={(e) => change({ title: e.target.value })}
                />
              </label>
              <label>
                <span className="row spread">
                  Meta description<small>{value.description.length} / 350</small>
                </span>
                <textarea
                  className="field"
                  rows={4}
                  value={value.description}
                  maxLength={350}
                  onChange={(e) => change({ description: e.target.value })}
                />
              </label>
              <label>
                Social share image
                <input
                  className="field"
                  placeholder="/uploads/cover.webp"
                  value={value.image}
                  onChange={(e) => change({ image: e.target.value })}
                />
              </label>
              {site ? (
                owner && (
                  <label>
                    Google site verification token
                    <input
                      className="field"
                      value={value.verification || ''}
                      onChange={(e) => change({ verification: e.target.value })}
                    />
                  </label>
                )
              ) : (
                <>
                  <label>
                    Social image alt text
                    <input
                      className="field"
                      value={value.alt || ''}
                      maxLength={160}
                      onChange={(e) => change({ alt: e.target.value })}
                    />
                  </label>
                  <label>
                    Canonical page
                    <select
                      className="field"
                      value={value.canonical}
                      onChange={(e) => change({ canonical: e.target.value })}
                    >
                      <option value="">Current page</option>
                      {report.paths
                        .filter((p) => p !== page)
                        .map((p) => (
                          <option key={p}>{p}</option>
                        ))}
                    </select>
                  </label>
                  {page !== '/' && (
                    <label>
                      Temporary redirect
                      <select
                        className="field"
                        value={value.redirect}
                        onChange={(e) => change({ redirect: e.target.value })}
                      >
                        <option value="">No redirect</option>
                        {report.paths
                          .filter((p) => p !== page)
                          .map((p) => (
                            <option key={p}>{p}</option>
                          ))}
                      </select>
                    </label>
                  )}
                  <label className="row">
                    <input
                      type="checkbox"
                      checked={!!value.noindex}
                      onChange={(e) => change({ noindex: e.target.checked })}
                    />
                    Exclude page from indexing
                  </label>
                  <label className="row">
                    <input
                      type="checkbox"
                      checked={!!value.nofollow}
                      onChange={(e) => change({ nofollow: e.target.checked })}
                    />
                    Ask crawlers not to follow links
                  </label>
                </>
              )}
            </fieldset>
          </section>
          <aside className="panel stack">
            <h2 className="row">
              <Search size={18} />
              Search preview
            </h2>
            <div className={styles.preview}>
              <small>
                <Globe size={13} /> Creatsify · {value.canonical || (site ? '/' : page)}
              </small>
              <h3>{value.title || 'Original page title'}</h3>
              <p>{value.description || 'The current page description will be used.'}</p>
            </div>
            <h3>Social preview</h3>
            <div className={styles.card}>
              <img
                alt={value.alt || ''}
                src={
                  /^\/(assets|uploads)\/[a-z0-9/_.-]+\.(jpe?g|png|webp)$/i.test(value.image) &&
                  !value.image.includes('..')
                    ? value.image
                    : '/assets/brand/og-image.png'
                }
              />
              <strong>{value.title || 'Original page title'}</strong>
            </div>
          </aside>
        </div>
      )}
    </div>
  );
}
