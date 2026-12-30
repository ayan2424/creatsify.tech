'use client';
import { useEffect, useState } from 'react';
import { BookOpen, Plus, Trash2 } from 'lucide-react';
import { api } from './client';
import { Empty, Failure, Modal, Skeleton } from './Controls';
import styles from './Proposals.module.css';

export type Line = { description: string; price: number; qty: number; amount: number; catalogue?: string };
type Offer = { description: string; currency: string; price: number; catalogue: string };
type Entry = { key: number; description: string; price: string; qty: string; catalogue?: string };
export const money = (n: number) => Math.floor(n / 100) + '.' + String(n % 100).padStart(2, '0');
export function readItems(form: FormData) {
  return form.getAll('lineId').map((key) => ({
    description: form.get('description' + key),
    price: form.get('price' + key),
    qty: form.get('qty' + key),
    catalogue: form.get('catalogue' + key) ?? undefined,
  }));
}
function Catalogue({
  currency,
  choose,
  close,
}: {
  currency: string;
  choose: (item: Offer) => void;
  close: () => void;
}) {
  const [query, search] = useState('');
  const [page, go] = useState(1);
  const [version, retry] = useState(0);
  const [data, set] = useState<{ rows: Offer[]; more: boolean }>();
  const [error, fail] = useState('');
  useEffect(() => {
    let live = true;
    fail('');
    set(undefined);
    const timeout = setTimeout(
      () =>
        api<{ rows: Offer[]; more: boolean }>(
          '/proposals/catalogue?' + new URLSearchParams({ currency, q: query, page: String(page) }),
        )
          .then((value) => {
            if (live) set(value);
          })
          .catch((e) => {
            if (live) fail(e.message);
          }),
      180,
    );
    return () => {
      live = false;
      clearTimeout(timeout);
    };
  }, [currency, query, page, version]);
  return (
    <Modal wide title={'Catalogue · ' + currency} close={close}>
      <div className="stack">
        <input
          type="search"
          className="field"
          aria-label="Search catalogue"
          placeholder="Search packages and software"
          data-initial-focus
          maxLength={100}
          value={query}
          onKeyDown={(e) => {
            if (e.key === 'Enter') e.preventDefault();
          }}
          onChange={(e) => {
            search(e.target.value);
            go(1);
          }}
        />
        <small>Only fixed prices in {currency} are listed. Use a manual item for custom quotes.</small>
        {error ? (
          <Failure message={error} retry={() => retry((v) => v + 1)} />
        ) : !data ? (
          <Skeleton />
        ) : (
          <>
            {!data.rows.length ? (
              <Empty>No matching offers.</Empty>
            ) : (
              <div>
                {data.rows.map((item) => (
                  <button
                    type="button"
                    key={item.catalogue}
                    className={styles.row}
                    onClick={() => choose(item)}
                  >
                    <span>
                      {item.description}
                      <small>{item.catalogue.startsWith('package:') ? 'Service package' : 'Software'}</small>
                    </span>
                    <b>
                      {currency} {money(item.price)}
                    </b>
                  </button>
                ))}
              </div>
            )}
            {(page > 1 || data.more) && (
              <div className="row spread">
                <button type="button" className="btn" disabled={page === 1} onClick={() => go(page - 1)}>
                  Previous
                </button>
                <small>Page {page}</small>
                <button className="btn" type="button" disabled={!data.more} onClick={() => go(page + 1)}>
                  Next
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </Modal>
  );
}

const empty = (key: number): Entry => ({ key, description: '', price: '', qty: '1' });
export function ProposalItems({
  draft,
  currencies,
  disabled,
}: {
  draft?: { currency: string; lines: Line[] };
  currencies: string[];
  disabled: boolean;
}) {
  const [rows, set] = useState<Entry[]>(
    () =>
      draft?.lines.map((line, key) => ({
        key,
        description: line.description,
        price: money(line.price),
        qty: String(line.qty),
        catalogue: line.catalogue,
      })) ?? [empty(0)],
  );
  const [currency, change] = useState(draft?.currency ?? currencies[0]);
  const [target, select] = useState<number>();
  const locked = rows.some((row) => row.catalogue);
  const next = () => Math.max(...rows.map((r) => r.key)) + 1;
  function update(key: number, fields: Partial<Entry>) {
    set((prev) => prev.map((row) => (row.key === key ? { ...row, ...fields } : row)));
  }
  function choose(offer: Offer) {
    const fields = { description: offer.description, price: money(offer.price), catalogue: offer.catalogue };
    if (target === -1) set([...rows, { ...empty(next()), ...fields }]);
    else if (target !== undefined) update(target, fields);
    select(undefined);
  }
  const unused = rows.find((row) => !row.description && !row.price && !row.catalogue);
  return (
    <>
      <label className={styles.currency}>
        Currency
        <select
          className="field"
          name={locked ? undefined : 'currency'}
          value={currency}
          disabled={locked || disabled}
          onChange={(e) => change(e.target.value)}
        >
          {currencies.map((c) => (
            <option key={c}>{c}</option>
          ))}
        </select>
        {locked && (
          <>
            <input type="hidden" name="currency" value={currency} />
            <small>Linked items fix the currency.</small>
          </>
        )}
      </label>
      {rows.map(({ key, description, price, qty, catalogue }, index) => (
        <div className={styles.item} key={key}>
          <input type="hidden" name="lineId" value={key} />
          {catalogue && <input type="hidden" name={'catalogue' + key} value={catalogue} />}
          <label>
            Service or item
            <input
              className="field"
              name={'description' + key}
              value={description}
              onChange={(e) => update(key, { description: e.target.value })}
              readOnly={!!catalogue}
              maxLength={180}
            />
          </label>
          <label>
            Quantity
            <input
              className="field"
              inputMode="numeric"
              name={'qty' + key}
              value={qty}
              onChange={(e) => update(key, { qty: e.target.value })}
            />
          </label>
          <label>
            Unit price
            <input
              className="field"
              inputMode="decimal"
              name={'price' + key}
              value={price}
              onChange={(e) => update(key, { price: e.target.value })}
              readOnly={!!catalogue}
            />
          </label>
          <button
            type="button"
            className="icon-btn"
            disabled={disabled || (rows.length === 1 && !catalogue)}
            aria-label={'Remove item ' + (index + 1)}
            onClick={() => set(rows.length === 1 ? [empty(0)] : rows.filter((x) => x.key !== key))}
          >
            <Trash2 />
          </button>
          {catalogue && (
            <div className={'row ' + styles.linked}>
              <small>
                {catalogue.startsWith('package:') ? 'Service package' : 'Software'} · {currency}
              </small>
              <button className="btn" type="button" disabled={disabled} onClick={() => select(key)}>
                Replace
              </button>
              <button
                className="btn"
                type="button"
                disabled={disabled}
                onClick={() => update(key, { catalogue: undefined })}
              >
                Make manual
              </button>
            </div>
          )}
        </div>
      ))}
      <div className="row">
        <button
          type="button"
          className="btn"
          disabled={disabled || (!unused && rows.length === 30)}
          onClick={() => select(unused?.key ?? -1)}
        >
          <BookOpen />
          Choose from catalogue
        </button>
        <button
          type="button"
          className="btn"
          disabled={disabled || rows.length === 30}
          onClick={() => set([...rows, empty(next())])}
        >
          <Plus />
          Add item
        </button>
      </div>
      {target !== undefined && (
        <Catalogue currency={currency} choose={choose} close={() => select(undefined)} />
      )}
    </>
  );
}
