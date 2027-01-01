'use client';

import { useEffect, useRef, useState, type ReactNode } from 'react';
import {
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  ChevronLeft,
  ChevronRight,
  ChevronsLeft,
  ChevronsRight,
  Columns3,
  Download,
  GripVertical,
  Search,
  Bookmark,
} from 'lucide-react';
import { api, useDesk } from './client';
import { Empty, Failure, Modal, Skeleton } from './Controls';
import styles from './DataTable.module.css';
import { Choices } from './ChartControls';

type Row = Record<string, any>;
type Props = {
  section: string;
  onOpen?: (row: Row) => void;
  actions?: (row: Row) => ReactNode;
  version?: number;
  bulk?: (rows: Row[]) => ReactNode;
};
type Layout = {
  order: string[];
  visible: string[];
  widths: Record<string, number>;
  pins: Record<string, string>;
  density: string;
  size: number;
};
type View = { name: string; layout: Layout; sort: string; dir: string; facet: string; archive: boolean };
type Prefs = Layout & { views: View[] };
type Result = {
  columns: string[];
  rows: Row[];
  page: number;
  pages: number;
  size: number;
  total: number;
  facet: string;
  options: (string | number)[];
  prefs: Prefs | null;
};
type Filters = {
  q: string;
  dir: string;
  sort: string;
  page: number;
  facet: string;
  archive: boolean;
  size: number;
};
type Job = {
  token: string;
  state: string;
  format: string;
  processed: number;
  total: number;
  created: string;
  expires: string;
};
const label = (s: string) =>
  s === 'id'
    ? 'ID'
    : s
        .replaceAll('_', ' ')
        .replace(/^is /, '')
        .replace(/\b\w/g, (c) => c.toUpperCase());
const defaults = (columns: string[]): Prefs => ({
  order: columns,
  visible: columns.slice(0, 5),
  widths: {},
  pins: {},
  size: 20,
  density: 'normal',
  views: [],
});
const pageSizes = [10, 20, 50, 100];

function initialFilters(section: string): Filters {
  const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
  const read = (key: string) => params.get(section + '.' + key) || '';
  return {
    q: read('q'),
    sort: read('sort') || 'id',
    dir: read('dir') || 'desc',
    page: Number(read('page')) || 1,
    facet: read('facet'),
    archive: read('archive') === '1',
    size: Number(read('size')) || 0,
  };
}

function format(key: string, value: unknown) {
  if (value === null || value === undefined || value === '') return '—';
  if (key.startsWith('is_') || key === 'featured') return Number(value) ? 'Yes' : 'No';
  if (key === 'file_size') return Math.ceil(Number(value) / 1024).toLocaleString() + ' KB';
  return ['status', 'stage', 'state', 'priority', 'role'].includes(key)
    ? label(String(value))
    : String(value);
}

function ColumnSettings({
  prefs,
  columns,
  save,
  close,
}: {
  prefs: Prefs;
  columns: string[];
  save: (p: Prefs) => void;
  close: () => void;
}) {
  const [draft, set] = useState(prefs);
  const [drag, setDrag] = useState('');
  const adjust = (key: string, by: number) => {
    const order = draft.order.slice(),
      index = order.indexOf(key);
    if (index < 0 || index + by < 0 || index + by >= order.length) return;
    order.splice(index, 1);
    order.splice(index + by, 0, key);
    set({ ...draft, order });
  };
  return (
    <Modal title="Table settings" close={close} wide>
      <div className="stack">
        <div className="row">
          <Choices
            label="Table density"
            value={draft.density}
            options={{ compact: 'Compact', normal: 'Normal', spacious: 'Spacious' }}
            onChange={(density) => set({ ...draft, density })}
          />
          <button className="btn" onClick={() => set({ ...defaults(columns), views: prefs.views })}>
            Reset defaults
          </button>
        </div>
        <div className={styles.options}>
          {draft.order.map((key, i) => {
            const checked = draft.visible.includes(key);
            return (
              <div
                key={key}
                className={styles.option}
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => {
                  e.preventDefault();
                  adjust(drag, i - draft.order.indexOf(drag));
                  setDrag('');
                }}
              >
                <span
                  draggable
                  onDragStart={(e) => {
                    setDrag(key);
                    e.dataTransfer.setData('text/plain', key);
                  }}
                >
                  <GripVertical size={17} />
                </span>
                <label>
                  <input
                    type="checkbox"
                    checked={checked}
                    disabled={checked && draft.visible.length === 1}
                    onChange={() =>
                      set({
                        ...draft,
                        visible: checked ? draft.visible.filter((k) => k !== key) : [...draft.visible, key],
                      })
                    }
                  />{' '}
                  {label(key)}
                </label>
                <button
                  className="icon-btn"
                  aria-label={'Move ' + label(key) + ' up'}
                  disabled={i === 0}
                  onClick={() => adjust(key, -1)}
                >
                  <ArrowUp size={15} />
                </button>
                <button
                  className="icon-btn"
                  aria-label={'Move ' + label(key) + ' down'}
                  disabled={i === draft.order.length - 1}
                  onClick={() => adjust(key, 1)}
                >
                  <ArrowDown size={15} />
                </button>
                <Choices
                  label={'Pin ' + label(key)}
                  options={{ '': 'Unpinned', left: 'Left', right: 'Right' }}
                  value={draft.pins[key] || ''}
                  onChange={(side) => set({ ...draft, pins: { ...draft.pins, [key]: side } })}
                />
              </div>
            );
          })}
        </div>
        <div className="row">
          <button
            className="btn primary"
            onClick={() => {
              save(draft);
              close();
            }}
          >
            Save changes
          </button>
          <button className="btn" onClick={close}>
            Cancel
          </button>
        </div>
      </div>
    </Modal>
  );
}

function Exports({
  path,
  filters,
  visible,
  columns,
  checked,
  rows,
  close,
}: {
  path: string;
  filters: Filters;
  visible: string[];
  columns: string[];
  checked: number[];
  rows: Row[];
  close: () => void;
}) {
  const { toast } = useDesk();
  const [jobs, setJobs] = useState<Job[]>([]);
  const [format, setFormat] = useState('xlsx');
  const [range, setRange] = useState(checked.length ? 'selected' : 'all');
  const [fields, setFields] = useState(visible);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const pending = jobs.some((j) => ['queued', 'creating'].includes(j.state));
  useEffect(() => {
    let active = true;
    const read = () =>
      api<{ jobs: Job[] }>(path)
        .then((data) => {
          if (active) setJobs(data.jobs);
        })
        .catch((e) => {
          if (active) setError(e.message);
        });
    read();
    const timer = pending ? setInterval(read, 5000) : undefined;
    return () => {
      active = false;
      clearInterval(timer);
    };
  }, [path, pending]);
  async function generate() {
    setBusy(true);
    setError('');
    try {
      const ids = range === 'all' ? undefined : range === 'page' ? rows.map((r) => r.id) : checked;
      const result = await api<{ jobs: Job[] }>(path, {
        ...filters,
        archive: Number(filters.archive),
        format,
        ids,
        columns: fields,
      });
      setJobs(result.jobs);
      toast('Export requested');
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  async function download(job: Job) {
    setError('');
    try {
      const response = await fetch('/api/v1/admin' + path + '/' + job.token, {
        cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!response.ok) throw new Error((await response.json()).error);
      const url = URL.createObjectURL(await response.blob()),
        link = document.createElement('a');
      link.href = url;
      link.download = 'creatsify-' + path.split('/')[2] + '-' + job.created.slice(0, 10) + '.' + job.format;
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 30000);
    } catch (e) {
      setError((e as Error).message);
    }
  }
  return (
    <Modal title="Export records" close={close}>
      <div className="stack">
        <div className="row">
          <Choices
            label="Format"
            options={{ xlsx: 'Excel (.xlsx)', csv: 'CSV', pdf: 'PDF' }}
            value={format}
            onChange={setFormat}
          />
          <Choices
            label="Records"
            options={{
              all: 'All filtered records',
              page: 'Current page',
              ...(checked.length ? { selected: checked.length + ' selected' } : {}),
            }}
            value={range}
            onChange={setRange}
          />
        </div>
        <details>
          <summary>Choose columns ({fields.length})</summary>
          <div className={styles.fields}>
            {columns.map((k) => (
              <label key={k}>
                <input
                  type="checkbox"
                  checked={fields.includes(k)}
                  onChange={(e) =>
                    setFields(e.target.checked ? [...fields, k] : fields.filter((f) => f !== k))
                  }
                />{' '}
                {label(k)}
              </label>
            ))}
          </div>
        </details>
        <button className="btn primary" disabled={busy || !fields.length || !rows.length} onClick={generate}>
          Create export
        </button>
        {error && <p role="alert">{error}</p>}
        <h3>Recent exports</h3>
        <small>Downloads expire after 24 hours. Queued files require the export worker.</small>
        {jobs.map((job) => (
          <div key={job.token} className="row spread">
            <span>
              {job.format.toUpperCase()} · {job.created}
            </span>
            {job.state === 'ready' ? (
              <button className="btn" onClick={() => download(job)}>
                Download
              </button>
            ) : (
              <small>
                {label(job.state)} · {job.processed}/{job.total}
              </small>
            )}
          </div>
        ))}
      </div>
    </Modal>
  );
}

export default function DataTable(props: Props) {
  return <Table key={props.section} {...props} />;
}
function Table({ section, onOpen, actions, version, bulk }: Props) {
  const { can, toast } = useDesk(),
    path = '/lists/' + section;
  const [filters, setFilters] = useState(() => initialFilters(section));
  const [input, setInput] = useState(filters.q);
  const [result, setResult] = useState<Result>();
  const [prefs, setPrefs] = useState<Prefs>();
  const [error, setError] = useState('');
  const [reload, retry] = useState(0);
  const [modal, setModal] = useState('');
  const [name, setName] = useState('');
  const [checked, select] = useState<number[]>([]);
  const [loading, setLoading] = useState(true);
  const latest = useRef(prefs);
  const change = (values: Partial<Filters>) => setFilters((old) => ({ ...old, page: 1, ...values }));
  const write = (next: Prefs) => {
    setPrefs(next);
    latest.current = next;
    api(path + '/settings', { prefs: next }).catch((e) => toast(e.message));
  };
  useEffect(() => {
    if (input === filters.q) return;
    const timer = setTimeout(() => change({ q: input }), 320);
    return () => clearTimeout(timer);
  }, [input, filters.q]);
  useEffect(() => {
    let active = true;
    setLoading(true);
    setError('');
    select([]);
    const query = new URLSearchParams();
    const url = new URL(window.location.href);
    for (const [key, value] of Object.entries(filters)) {
      if (value) query.set(key, String(value === true ? 1 : value));
      if (value) url.searchParams.set(section + '.' + key, query.get(key)!);
      else url.searchParams.delete(section + '.' + key);
    }
    if (url.href !== window.location.href) window.history.replaceState(window.history.state, '', url);
    api<Result>(path + '?' + query.toString())
      .then((data) => {
        if (!active) return;
        if (!latest.current) {
          const preset = data.prefs;
          const base = defaults(data.columns);
          const order = Array.isArray(preset?.order)
            ? preset.order.filter((k) => data.columns.includes(k))
            : [];
          const visible = Array.isArray(preset?.visible)
            ? preset.visible.filter((k) => data.columns.includes(k))
            : [];
          latest.current = {
            ...base,
            ...preset,
            order: [...new Set([...order, ...data.columns])],
            visible: visible.length ? visible : base.visible,
            size: data.size,
          };
          setPrefs(latest.current);
        }
        setResult(data);
      })
      .catch((e) => {
        if (active) setError(e.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [filters, path, section, version, reload]);
  if (error) return <Failure message={error} retry={() => retry(reload + 1)} />;
  if (!result || !prefs) return <Skeleton />;
  const { page, pages, size, total, rows, columns } = result;
  const rank = (key: string) => (prefs.pins[key] === 'left' ? -1 : prefs.pins[key] === 'right' ? 1 : 0);
  const visible = prefs.order.filter((k) => prefs.visible.includes(k)).sort((a, b) => rank(a) - rank(b));
  const width = (k: string) => prefs.widths[k] ?? (k === columns[0] ? 217 : k === 'id' ? 100 : 163);
  function pinned(key: string, index: number) {
    const side = rank(key);
    if (side === 0) return {};
    const group = side === -1 ? visible.slice(0, index) : visible.slice(index + 1);
    return {
      position: 'sticky' as const,
      [side === -1 ? 'left' : 'right']: group.reduce((a, k) => a + width(k), 0),
    };
  }
  function resize(key: string, value: number) {
    if (!latest.current) return;
    latest.current = {
      ...latest.current,
      widths: { ...latest.current.widths, [key]: Math.max(96, Math.min(480, value)) },
    };
    setPrefs(latest.current);
  }
  const sort = (key: string) =>
    change({ sort: key, dir: filters.sort === key && filters.dir === 'asc' ? 'desc' : 'asc' });
  const toggle = (id: number) =>
    select(checked.includes(id) ? checked.filter((i) => i !== id) : [...checked, id]);
  const exportable = can(
    (section === 'campaigns' ? 'newsletter' : section === 'pipeline' ? 'inquiries' : section) + '.export',
  );
  const selectable = exportable || Boolean(bulk);
  const pageNumbers = Array.from(
    { length: Math.min(5, pages) },
    (_, i) => Math.max(1, Math.min(page - 2, pages - 4)) + i,
  );
  const layout = { ...prefs, views: undefined };
  const saveView = () => {
    const entry = {
      name: name.trim(),
      layout,
      sort: filters.sort,
      dir: filters.dir,
      facet: filters.facet,
      archive: filters.archive,
    };
    write({ ...prefs, views: [entry, ...prefs.views.filter((v) => v.name !== entry.name)].slice(0, 10) });
    setModal('');
    setName('');
  };
  return (
    <div className={'panel stack ' + styles.root} aria-busy={loading}>
      <div className="row spread">
        <div className={styles.search}>
          <Search size={17} />
          <input
            className="field"
            type="search"
            placeholder="Search records"
            aria-label="Search records"
            value={input}
            maxLength={120}
            onChange={(e) => setInput(e.target.value)}
          />
        </div>
        <div className="row">
          {result.options.length <= 4 ? (
            <Choices
              label={'Filter by ' + label(result.facet)}
              value={filters.facet}
              onChange={(facet) => change({ facet })}
              options={{
                '': label(result.facet) + ' · All',
                ...Object.fromEntries(result.options.map((opt) => [opt, format(result.facet, opt)])),
              }}
            />
          ) : (
            <select
              className="field"
              aria-label={'Filter by ' + label(result.facet)}
              value={filters.facet}
              onChange={(e) => change({ facet: e.target.value })}
            >
              <option value="">{label(result.facet)} · All</option>
              {result.options.map((opt) => (
                <option value={opt} key={opt}>
                  {format(result.facet, opt)}
                </option>
              ))}
            </select>
          )}
          {section === 'inquiries' && (
            <label>
              <input
                type="checkbox"
                checked={filters.archive}
                onChange={(e) => change({ archive: e.target.checked })}
              />{' '}
              Archived
            </label>
          )}
          <button className="btn" onClick={() => setModal('columns')}>
            <Columns3 size={16} /> Columns
          </button>
          <button className="btn" onClick={() => setModal('views')}>
            <Bookmark size={16} /> Views
          </button>
          {exportable && (
            <button className="btn" onClick={() => setModal('exports')}>
              <Download size={16} /> Export{checked.length ? ' (' + checked.length + ')' : ''}
            </button>
          )}
        </div>
      </div>
      {checked.length > 0 && bulk?.(rows.filter((row) => checked.includes(row.id)))}
      {rows.length > 0 && (
        <div className={styles.mobileTools}>
          {selectable && (
            <label>
              <input type="checkbox" checked={checked.length === rows.length}
                onChange={(e) => select(e.target.checked ? rows.map((r) => r.id) : [])} />
              Select page
            </label>
          )}
          <button type="button" className="btn" onClick={() => setModal('sort')}>
            {filters.sort ? (filters.dir === 'asc' ? <ArrowUp size={16} /> : <ArrowDown size={16} />) : <ArrowUpDown size={16} />}
            Sort{filters.sort && visible.includes(filters.sort) ? ' · ' + label(filters.sort) : ''}
          </button>
        </div>
      )}
      <div
        className={styles.scroller}
        data-density={prefs.density}
        tabIndex={0}
        role="region"
        aria-label={label(section) + ' records'}
        aria-busy={loading}
      >
        <table
          aria-label={label(section) + ' records'}
          style={{
            width: visible.reduce((a, k) => a + width(k), 0) + (selectable ? 50 : 0) + (actions ? 170 : 0),
          }}
        >
          <thead>
            <tr>
              {selectable && (
                <th scope="col" style={{ width: 50 }}>
                  <input
                    type="checkbox"
                    aria-label="Select page"
                    checked={rows.length > 0 && checked.length === rows.length}
                    onChange={(e) => select(e.target.checked ? rows.map((r) => r.id) : [])}
                  />
                </th>
              )}
              {visible.map((key, i) => (
                <th
                  scope="col"
                  key={key}
                  style={{ width: width(key), ...pinned(key, i) }}
                  aria-sort={
                    filters.sort !== key ? undefined : filters.dir === 'asc' ? 'ascending' : 'descending'
                  }
                >
                  <button className={styles.sort} onClick={() => sort(key)}>
                    {label(key)}
                    {filters.sort !== key ? (
                      <ArrowUpDown size={14} />
                    ) : filters.dir === 'asc' ? (
                      <ArrowUp size={14} />
                    ) : (
                      <ArrowDown size={14} />
                    )}
                  </button>
                  <span
                    role="separator"
                    aria-label={'Resize ' + label(key)}
                    aria-orientation="vertical"
                    tabIndex={0}
                    aria-valuenow={width(key)}
                    aria-valuemin={96}
                    aria-valuemax={480}
                    className={styles.grip}
                    onPointerDown={(e) => {
                      const start = e.clientX,
                        w = width(key);
                      e.currentTarget.setPointerCapture(e.pointerId);
                      e.currentTarget.onpointermove = (p) => resize(key, w + p.clientX - start);
                    }}
                    onLostPointerCapture={(e) => {
                      e.currentTarget.onpointermove = null;
                      write(latest.current ?? prefs);
                    }}
                    onKeyDown={(e) => {
                      if (['ArrowLeft', 'ArrowRight'].includes(e.key)) {
                        e.preventDefault();
                        resize(key, width(key) + (e.key === 'ArrowLeft' ? -12 : 12));
                      }
                    }}
                    onBlur={() => write(latest.current ?? prefs)}
                  />
                </th>
              ))}
              {actions && (
                <th scope="col" style={{ width: 170 }}>
                  Actions
                </th>
              )}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}>
                {selectable && (
                  <td>
                    <input
                      type="checkbox"
                      aria-label={'Select row ' + row.id}
                      checked={checked.includes(row.id)}
                      onChange={() => toggle(row.id)}
                    />
                  </td>
                )}
                {visible.map((key, i) => {
                  const value = format(key, row[key]);
                  return (
                    <td key={key} data-label={label(key)} style={pinned(key, i)}>
                      {i === 0 && onOpen ? (
                        <button className={styles.open} onClick={() => onOpen(row)}>
                          {value}
                        </button>
                      ) : (
                        <span
                          title={value}
                          className={['stage', 'status', 'state'].includes(key) ? styles.state : undefined}
                        >
                          {value}
                        </span>
                      )}
                    </td>
                  );
                })}
                {actions && (
                  <td>
                    <div className="row">{actions(row)}</div>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
        {!rows.length && (
          <Empty>{filters.q || filters.facet ? 'No matching records.' : 'No records yet.'}</Empty>
        )}
      </div>
      <div className={'row spread ' + styles.footer}>
        <div className="row">
          <small>Rows per page</small>
          <Choices
            label="Rows per page"
            value={String(size)}
            options={Object.fromEntries(pageSizes.map((n) => [n, String(n)]))}
            onChange={(value) => {
              const size = Number(value);
              write({ ...prefs, size });
              change({ size });
            }}
          />
        </div>
        <span aria-live="polite">
          {total ? (page - 1) * size + 1 : 0}–{Math.min(page * size, total)} of {total.toLocaleString()}
        </span>
        {pages > 1 && <nav aria-label="Table pages">
          <button aria-label="First page" disabled={page === 1} onClick={() => change({ page: 1 })}>
            <ChevronsLeft size={16} />
          </button>
          <button aria-label="Previous page" disabled={page === 1} onClick={() => change({ page: page - 1 })}>
            <ChevronLeft size={16} />
          </button>
          {pageNumbers.map((n) => (
            <button
              key={n}
              aria-current={page === n ? 'page' : undefined}
              onClick={() => change({ page: n })}
            >
              {n}
            </button>
          ))}
          <button aria-label="Next page" disabled={page === pages} onClick={() => change({ page: page + 1 })}>
            <ChevronRight size={16} />
          </button>
          <button aria-label="Last page" disabled={page === pages} onClick={() => change({ page: pages })}>
            <ChevronsRight size={16} />
          </button>
        </nav>}
        {pages > 5 && (
          <form
            noValidate
            onSubmit={(e) => {
              e.preventDefault();
              change({
                page: Math.min(
                  pages,
                  Math.max(1, Math.trunc(Number(new FormData(e.currentTarget).get('jump'))) || 1),
                ),
              });
            }}
          >
            <input
              name="jump"
              inputMode="numeric"
              className="field"
              placeholder="Page"
              aria-label="Page number"
            />
            <button className="btn">Go</button>
          </form>
        )}
      </div>
      {modal === 'sort' && (
        <Modal title="Sort records" close={() => setModal('')}>
          <div className={styles.sortChoices}>
            {visible.map((key) => (
              <div key={key}>
                <b>{label(key)}</b>
                {(['asc', 'desc'] as const).map((dir) => (
                  <button type="button" key={dir} className="icon-btn"
                    aria-label={label(key) + (dir === 'asc' ? ' ascending' : ' descending')}
                    aria-pressed={filters.sort === key && filters.dir === dir}
                    onClick={() => { change({ sort: key, dir }); setModal(''); }}>
                    {dir === 'asc' ? <ArrowUp /> : <ArrowDown />}
                  </button>
                ))}
              </div>
            ))}
          </div>
        </Modal>
      )}
      {modal === 'columns' && (
        <ColumnSettings
          close={() => setModal('')}
          prefs={prefs}
          columns={columns}
          save={(p) => {
            write(p);
            change({ size: p.size });
          }}
        />
      )}
      {modal === 'exports' && (
        <Exports
          close={() => setModal('')}
          path={path + '/exports'}
          filters={filters}
          visible={visible}
          columns={columns}
          checked={checked}
          rows={rows}
        />
      )}
      {modal === 'views' && (
        <Modal title="Saved views" close={() => setModal('')}>
          <div className="stack">
            <small>Save the layout, sorting and filters for this table. Search text stays private.</small>
            <div className="row">
              <input
                className="field"
                placeholder="View name"
                aria-label="View name"
                value={name}
                maxLength={40}
                onChange={(e) => setName(e.target.value)}
              />
              <button className="btn primary" disabled={!name.trim()} onClick={saveView}>
                Save view
              </button>
            </div>
            {prefs.views.map((v) => (
              <div key={v.name} className="row spread">
                <button
                  className="btn"
                  onClick={() => {
                    write({ ...v.layout, views: prefs.views });
                    change({
                      sort: v.sort,
                      dir: v.dir,
                      facet: v.facet,
                      archive: v.archive,
                      size: v.layout.size,
                    });
                    setModal('');
                  }}
                >
                  {v.name}
                </button>
                <button
                  className="btn"
                  onClick={() => write({ ...prefs, views: prefs.views.filter((view) => view !== v) })}
                >
                  Remove
                </button>
              </div>
            ))}
          </div>
        </Modal>
      )}
    </div>
  );
}
