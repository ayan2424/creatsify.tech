'use client';
import { useEffect, useState } from 'react';
import { api } from './client';
import { Failure, Skeleton } from './Controls';
import styles from './BusinessSummary.module.css';

const columns = {
  leads: 'Inquiries',
  transfers: 'CRM transfers',
  started: 'Projects added',
  delivered: 'Delivered',
  replies: 'First staff replies',
};
type Period = { from: string; to: string } & Record<keyof typeof columns, number>;
const keys = Object.keys(columns) as (keyof typeof columns)[];
const format = new Intl.DateTimeFormat('en-GB', { month: 'short', day: 'numeric', year: '2-digit' });
const date = (value: string) => format.format(new Date(value + 'T12:00:00'));

export function BusinessSummary() {
  const [period, select] = useState('week');
  const [rows, setRows] = useState<Period[]>();
  const [error, fail] = useState('');
  const [version, refresh] = useState(0);
  useEffect(() => {
    let active = true;
    fail('');
    setRows(undefined);
    api<{ periods: Period[] }>('/business?period=' + period)
      .then((result) => {
        if (active) setRows(result.periods);
      })
      .catch((error) => {
        if (active) fail(error.message);
      });
    return () => {
      active = false;
    };
  }, [period, version]);
  return (
    <section className="panel stack">
      <div className="row spread">
        <h2>Agency activity</h2>
        <select
          className="field"
          aria-label="Activity period"
          value={period}
          onChange={(e) => select(e.target.value)}
        >
          <option value="week">Weekly</option>
          <option value="month">Monthly</option>
        </select>
      </div>
      {error ? (
        <Failure message={error} retry={() => refresh((v) => v + 1)} />
      ) : !rows ? (
        <Skeleton rows={2} />
      ) : (
        <table className={styles.summary} aria-label="Agency activity">
          <thead>
            <tr>
              <th scope="col">Period</th>
              {keys.map((key) => (
                <th scope="col" key={key}>
                  {columns[key]}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.from}>
                <th scope="row">
                  {date(row.from)} – {date(row.to)}
                </th>
                {keys.map((key) => (
                  <td key={key} data-label={columns[key]}>
                    {row[key].toLocaleString()}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      )}
      <small>
        Current period through today. Inquiries exclude archived records. CRM transfers count inquiries linked
        to new client records.
      </small>
    </section>
  );
}
