'use client';
import { CaseEditor, type CaseRevision } from './CaseEditor';
import { useEffect, useState, type FormEvent } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { ArrowLeft, Copy, FilePlus, ImagePlus, Pencil, Plus, Trash2, Upload } from 'lucide-react';
import { api, useDesk } from './client';
import { Failure, Modal, Skeleton } from './Controls';
import DataTable from './DataTable';
import SectionEditor from './SectionEditor';
import styles from './Cms.module.css';

const names: Record<string, string> = {
  projects: 'Work & software',
  services: 'Services',
  posts: 'Blog posts',
  team: 'Team profiles',
  packages: 'Service packages',
  reviews: 'Client reviews',
  media: 'Media library',
};
const singular: Record<string, string> = {
  projects: 'project',
  services: 'service',
  posts: 'article',
  team: 'team member',
  packages: 'package',
  reviews: 'review',
  media: 'asset',
  portfolio: 'portfolio project',
};
const labels: Record<string, string> = {
  cta_text: 'Button label',
  track: 'Service track',
  tech_stack: 'Technologies',
  tier_badge: 'Badge',
  is_software: 'Ready-made software',
  is_featured: 'Featured',
  is_published: 'Published',
  is_active: 'Active',
  is_popular: 'Popular',
  cover_image: 'Cover image',
  image_url: 'Project image',
  live_url: 'Live URL',
  price: 'License price with currency',
  promo_price: 'Promotional price with currency',
  promo_until_utc: 'Promotion ends in UTC (YYYY-MM-DD HH:MM)',
  gumroad_url: 'Gumroad URL',
  linkedin_url: 'LinkedIn URL',
  github_url: 'GitHub URL',
  project_url: 'Project URL',
  profile_public: 'Show profile and featured work on About (obtain permission first)',
  cv_url: 'Public CV · approved PDF path from Media',
  image_alt: 'Describe the project image for screen readers',
  portfolio_url: 'Portfolio URL',
};
const label = (name: string) =>
  labels[name] || name.replaceAll('_', ' ').replace(/^./, (c) => c.toUpperCase());
const err = (e: unknown) => (e instanceof Error ? e.message : 'Try again.');
type Field = {
  type: string;
  options?: Record<string, string>;
  required: boolean;
  max: number;
  default: string | number;
};
type Item = { id: number; title: string; is_featured: number };
type Data = {
  cases?: CaseRevision[] | null;
  checkout?: { edition: string; verified: boolean; direct: boolean; problem: string | null } | null;
  fields?: Record<string, Field>;
  row: Record<string, string | number>;
  portfolio: Item[];
  live: boolean;
};
type Draft = Record<string, string | number>;
const accepted = '.jpg,.jpeg,.png,.gif,.webp,.ico,.pdf,.mp4';
async function upload(file: File) {
  if (file.size > 20 * 1024 * 1024) throw Error('Choose a file up to 20 MB.');
  const payload = new FormData();
  payload.set('file', file);
  payload.set('action', 'upload');
  return api<{ path: string; id: number }>('/cms/media', payload);
}

function Editor({
  section,
  id,
  member,
  go,
  saved,
}: {
  section: string;
  id: number;
  member: number;
  go: (path: string) => void;
  saved: () => void;
}) {
  const { can, confirm, toast } = useDesk();
  const [data, load] = useState<Data>(),
    [fields, set] = useState<Draft>({}),
    [error, fail] = useState(''),
    [busy, wait] = useState(false),
    [dirty, mark] = useState(false);
  const [retry, again] = useState(0);
  const [caseDirty, caseMark] = useState(false);
  const kind = member ? 'portfolio' : section;
  const path = '/cms/' + section;
  const title = singular[kind];
  const back = member ? member + '/edit' : '';
  const publish = can(section + '.publish');
  const editable = can(section + (id ? '.edit' : '.create')) && (!data?.live || publish);
  useEffect(() => {
    let live = true;
    fail('');
    api<Data>(path + '?id=' + id + '&member=' + member)
      .then((result) => {
        if (!live) return;
        const values: Draft = {};
        for (const [key, spec] of Object.entries(result.fields || {})) {
          const value = result.row[key] ?? spec.default;
          values[key] = spec.type === 'checkbox' ? Number(value) : value;
        }
        if (kind === 'reviews') {
          for (const key of ['evidence_ref', 'case_slug', 'photo_path', 'video_url']) {
            values[key] = String(result.row[key] ?? '');
          }
        }
        set(values);
        load(result);
      })
      .catch((e) => {
        if (live) fail(err(e));
      });
    return () => {
      live = false;
    };
  }, [id, path, member, retry]);
  function update(name: string, value: string | number) {
    set((prev) => ({ ...prev, [name]: value }));
    mark(true);
  }
  async function change(to: string) {
    if (!busy && (!(dirty || caseDirty) || (await confirm('Discard unsaved changes?')))) go(to);
  }
  async function mutate(action: string, more: Record<string, unknown> = {}) {
    if (
      action === 'delete' &&
      !(await confirm(
        kind === 'team' ? 'Delete this profile and its portfolio?' : 'Delete this ' + title + '?',
      ))
    )
      return;
    if (caseDirty && !await confirm('Discard unsaved case study edits?')) return;
    wait(true);
    fail('');
    try {
      await api(path, { action, id, member, fields, ...more });
      saved();
      toast(action === 'delete' ? 'Deleted.' : 'Changes saved.');
      if (action === 'verify_checkout' || (section === 'reviews' && action !== 'delete')) again((n) => n + 1);
      else go(back);
    } catch (e) {
      fail(err(e));
    } finally {
      wait(false);
    }
  }
  async function addImage(name: string, file?: File) {
    if (!file) return;
    wait(true);
    fail('');
    try {
      update(name, (await upload(file)).path);
    } catch (e) {
      fail(err(e));
    } finally {
      wait(false);
    }
  }
  function control(name: string, field: Field) {
    const { type, required, max } = field;
    const props = { id: 'cms-' + name, name, required, value: fields[name] ?? '', disabled: !editable };
    const value = String(props.value);
    if (type === 'checkbox')
      return (
        <label className={styles.check} key={name}>
          <input
            type="checkbox"
            name={name}
            checked={!!fields[name]}
            disabled={!editable || (!publish && ['is_active', 'is_published'].includes(name))}
            onChange={(e) => update(name, Number(e.target.checked))}
          />
          {label(name)}
        </label>
      );
    return (
      <div key={name} className={type === 'textarea' || type === 'image' ? styles.wide : undefined}>
        <label htmlFor={props.id}>
          {label(name)}
          {required ? ' *' : ''}
        </label>
        {field.options ? (
          <select className="field" {...props} onChange={(e) => update(name, e.target.value)}>
            {Object.entries(field.options).map(([key, name]) => (
              <option value={key} key={key}>
                {name}
              </option>
            ))}
          </select>
        ) : type === 'textarea' ? (
          <textarea
            {...props}
            className="field"
            maxLength={max}
            rows={name === 'content' ? 10 : 3}
            placeholder={name === 'features' ? 'One feature per line' : undefined}
            onChange={(e) => update(name, e.target.value)}
          />
        ) : (
          <input
            {...props}
            className="field"
            type={type === 'image' ? 'text' : type}
            maxLength={max}
            placeholder={
              name === 'slug' ? 'Generated if blank' : type === 'image' ? '/assets/… or https://…' : undefined
            }
            onChange={(e) => update(name, e.target.value)}
          />
        )}
        {type === 'image' && (
          <div className="row">
            {/^(\/[^/]|https?:\/\/)/.test(value) && (
              <img src={value} referrerPolicy="no-referrer" className={styles.thumb} alt="Selected asset" />
            )}
            {editable && can('media.create') && (
              <label className={'btn ' + styles.upload}>
                <ImagePlus size={16} />
                Upload image
                <input
                  type="file"
                  disabled={busy}
                  accept=".jpg,.jpeg,.png,.webp,.gif,.ico"
                  onChange={(e) => {
                    addImage(name, e.target.files?.[0]);
                    e.target.value = '';
                  }}
                />
              </label>
            )}
          </div>
        )}
      </div>
    );
  }
  const row = data?.row;
  const remove =
    id > 0 && can(section + '.delete') ? (
      <button type="button" className="btn" disabled={busy} onClick={() => mutate('delete')}>
        <Trash2 size={15} />
        Delete
      </button>
    ) : null;
  return (
    <Modal
      title={(id ? (editable && data?.fields ? 'Edit ' : 'View ') : 'New ') + title}
      close={() => change(back)}
      wide={!!data?.fields}
    >
      {!data || !row ? (
        error ? (
          <Failure message={error} retry={() => again((n) => n + 1)} />
        ) : (
          <Skeleton />
        )
      ) : (
        <div className={'stack ' + styles.editor}>
          {member > 0 && (
            <button className="btn" type="button" onClick={() => change(back)}>
              <ArrowLeft size={16} />
              Back to profile
            </button>
          )}
          {kind === 'reviews' ? (
            <>
              <h3>{row.review_title}</h3>
              <p>{row.review_text}</p>
              <p>
                {row.client_name} · {row.company_name} · {row.rating}/5
              </p>
              <small>
                {row.service_category} · {row.client_email}
              </small>
              <b>
                {label(String(row.status))} {row.is_featured ? ' · Featured' : ''}
              </b>
              {publish && (
                <div className="row">
                  {row.status !== 'approved' && <fieldset className="grid w-full gap-3">
                    <legend>Publication checks</legend>
                    {Object.entries({
                      evidence_ref: 'Private project or order reference',
                      case_slug: 'Related project slug (optional)',
                      photo_path: 'Approved photo path from the media library (optional)',
                      video_url: 'Approved HTTPS testimonial video (optional)',
                    }).map(([key, text]) => <label key={key}>{text}
                      <input className="field" value={fields[key] ?? ''} onChange={e => update(key, e.target.value)} />
                    </label>)}
                    <label><input type="checkbox" checked={fields.consent === 1} onChange={e => update('consent', Number(e.target.checked))} /> I verified the outcome, evidence and permission to publish this review and its media.</label>
                  </fieldset>}
                  {['approved', 'rejected', 'pending']
                    .filter((s) => s !== row.status)
                    .map((s) => (
                      <button
                        key={s}
                        className={'btn ' + (s === 'approved' ? 'primary' : '')}
                        disabled={busy}
                        onClick={() => mutate('status', { status: s })}
                      >
                        {s === 'approved' ? 'Approve' : s === 'rejected' ? 'Reject' : 'Mark pending'}
                      </button>
                    ))}
                  <button className="btn" disabled={busy} onClick={() => mutate('feature')}>
                    {row.is_featured ? 'Unfeature' : 'Feature'}
                  </button>
                </div>
              )}
              {remove}
            </>
          ) : kind === 'media' ? (
            <>
              {String(row.mime_type).startsWith('image/') && (
                <img className={styles.asset} src={String(row.path)} alt={String(row.original_name)} />
              )}
              <b>{row.original_name}</b>
              {['image/png','image/jpeg','image/webp'].includes(String(row.mime_type)) && <>
                {row.social ? <figure><img className={styles.asset} src={String(row.social)} alt="Social sharing preview" />
                  <figcaption>Sharing preview · 1200 × 630</figcaption></figure>
                  : <small>Only the original is available. Rebuild to generate mobile and social sizes.</small>}
                <div className="row">
                  <a className="btn" href={String(row.path)} download={String(row.original_name)}>Download original</a>
                  {can('media.create') && <button className="btn" type="button" disabled={busy} onClick={async()=>{
                    wait(true);
                    try { await api(path,{id,action:'variants'}); again(n=>n+1); fail(''); toast('Image sizes rebuilt.'); }
                    catch (e) { fail(err(e)); }
                    finally { wait(false); }
                  }}>Rebuild sizes</button>}
                </div>
              </>}
              <small>
                {row.mime_type} · {(Number(row.file_size) / 1024).toFixed(1)} KB
              </small>
              <input
                className="field"
                aria-label="Asset path"
                readOnly
                value={row.path}
                onFocus={(e) => e.target.select()}
              />
              <div className="row">
                <button
                  className="btn"
                  onClick={async () => {
                    try {
                      await navigator.clipboard.writeText(String(row.path));
                      toast('Path copied.');
                    } catch {
                      fail('Select the path and copy it manually.');
                    }
                  }}
                >
                  <Copy size={16} />
                  Copy path
                </button>
                {remove}
              </div>
            </>
          ) : (
            <>
              {data.cases && <CaseEditor key={id} id={id} initial={data.cases} mark={caseMark} />}
              {data.checkout && (
                <section className="stack" aria-label="Gumroad checkout">
                  <strong>{data.checkout.edition} · {data.checkout.direct ? 'Direct checkout' : 'Direct checkout off'}</strong>
                  <small>{dirty ? 'Save your changes before verifying.' : data.checkout.problem ||
                    (data.checkout.verified ? 'Seller and product verified. Check the sale mode before publishing.' :
                      'Verify this saved product against your seller account. Direct mode requires a verified link.')}</small>
                  {publish && !data.checkout.problem && (
                    <button className="btn" type="button" disabled={busy || dirty}
                      onClick={async () => {
                        if (await confirm('Verify the saved seller and product on Gumroad? In direct mode a successful check will enable the purchase link.')) await mutate('verify_checkout');
                      }}>
                      Verify on Gumroad
                    </button>
                  )}
                </section>
              )}
              {!editable && <p>Read only. Editing live content requires editing and publishing access.</p>}
              {!editable && publish && id > 0 && (
                <div className="row">
                  {['services', 'posts', 'team', 'packages'].includes(kind) && (
                    <button disabled={busy} className="btn" onClick={() => mutate('toggle')}>
                      {data.live ? 'Unpublish' : 'Publish'}
                    </button>
                  )}
                  {['projects', 'portfolio'].includes(kind) && (
                    <button disabled={busy} className="btn" onClick={() => mutate('feature')}>
                      {row.featured || row.is_featured ? 'Unfeature' : 'Feature'}
                    </button>
                  )}
                  {kind === 'packages' && (
                    <button disabled={busy} className="btn" onClick={() => mutate('popular')}>
                      {row.is_popular ? 'Remove popular flag' : 'Mark popular'}
                    </button>
                  )}
                </div>
              )}
              <form
                className="stack"
                onSubmit={(e: FormEvent) => {
                  e.preventDefault();
                  mutate('save');
                }}
              >
                <div className={styles.grid}>
                  {Object.entries(data.fields ?? {}).map(([name, field]) => control(name, field))}
                </div>
                <div className="row">
                  {editable && (
                    <button type="submit" className="btn primary" disabled={busy}>
                      {busy ? 'Saving…' : 'Save ' + title}
                    </button>
                  )}
                  {remove}
                </div>
              </form>
              {kind === 'team' && !!id && (
                <>
                  <div className="row spread">
                    <h3>Member portfolio</h3>
                    {can('team.create') && publish && (
                      <button className="btn" onClick={() => change(id + '/portfolio/create')}>
                        <Plus size={16} />
                        Add work
                      </button>
                    )}
                  </div>
                  {data.portfolio.map((item) => (
                    <button
                      key={item.id}
                      className="btn"
                      onClick={() => change(id + '/portfolio/' + item.id + '/edit')}
                    >
                      {item.title}
                      {item.is_featured ? ' · Featured' : ''}
                    </button>
                  ))}
                  {!data.portfolio.length && <p>No portfolio entries yet.</p>}
                </>
              )}
            </>
          )}
          {error && <p role="alert">{error}</p>}
        </div>
      )}
    </Modal>
  );
}

function Catalog({ section }: { section: string }) {
  const { can, toast } = useDesk();
  const [version, refresh] = useState(0),
    [busy, wait] = useState(false);
  const pathname = usePathname(),
    router = useRouter();
  const base = '/admin/' + section;
  const tail = pathname.slice(base.length + 1).split('/');
  const portfolio = section === 'team' && tail[1] === 'portfolio' && tail.length > 2;
  const key = tail[portfolio ? 2 : 0];
  const id = Number(key);
  const media = section === 'media';
  const visible = Number.isSafeInteger(id) && id > 0;
  const create =
    !media &&
    section !== 'reviews' &&
    can(section + '.create') &&
    (section !== 'projects' || can('projects.publish'));
  function go(link: string) {
    router.replace(base + (link ? '/' + link : '') + location.search, { scroll: false });
  }
  function saved() {
    refresh((n) => n + 1);
  }
  async function add(file?: File) {
    if (!file) return;
    wait(true);
    try {
      const result = await upload(file);
      saved();
      toast('File uploaded.');
      go(String(result.id));
    } catch (e) {
      toast(err(e));
    } finally {
      wait(false);
    }
  }
  return (
    <div className="stack">
      <div className="row spread">
        <h1>{names[section]}</h1>
        {section === 'reviews' && can('reviews.publish') && (
          <button className="btn" onClick={async () => {
            try {
              await navigator.clipboard.writeText('Please share your experience working with Creatsify. We welcome honest feedback. ' + location.origin + '/reviews#submit-review');
              toast('Invitation copied.');
            } catch {
              toast('Share the link to /reviews#submit-review.');
            }
          }}><Copy size={16} /> Copy review invitation</button>
        )}
        {create && (
          <button className="btn primary" onClick={() => go('create')}>
            <FilePlus size={17} />
            New {singular[section]}
          </button>
        )}
        {media && can('media.create') && (
          <label className={'btn primary ' + styles.upload}>
            <Upload size={16} />
            {busy ? 'Uploading…' : 'Upload file'}
            <input
              type="file"
              disabled={busy}
              accept={accepted}
              onChange={(e) => {
                add(e.target.files?.[0]);
                e.target.value = '';
              }}
            />
          </label>
        )}
      </div>
      {media && <p>JPEG, PNG, WebP, GIF, ICO, PDF or MP4 · Up to 20 MB</p>}
      <DataTable
        section={section}
        version={version}
        onOpen={(row) => go(row.id + '/edit')}
        actions={(row) => (
          <button className="btn" onClick={() => go(row.id + '/edit')}>
            <Pencil size={15} />
            {can(section + '.edit') && section !== 'reviews' ? 'Edit' : 'Open'}
          </button>
        )}
      />
      {(visible || (key === 'create' && create)) && (
        <Editor
          key={pathname}
          section={section}
          id={visible ? id : 0}
          member={portfolio ? Number(tail[0]) : 0}
          go={go}
          saved={saved}
        />
      )}
    </div>
  );
}

export default function Cms({ section }: { section: string }) {
  return section === 'sections' ? <SectionEditor /> : <Catalog key={section} section={section} />;
}
