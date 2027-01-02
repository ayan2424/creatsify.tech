'use client';
import Link from 'next/link';
import { useEffect, useState } from 'react';
import { ArrowUpRight, CalendarClock, Gauge, MessagesSquare, Receipt, RefreshCw } from 'lucide-react';
import { api } from './client';
import { Failure, Skeleton, Empty } from './Controls';
import css from './ActionQueue.module.css';

const icons = { Chat: MessagesSquare, Capacity: Gauge, Milestone: CalendarClock, Invoice: Receipt };
const steps = { Chat: 'Reply', Capacity: 'Rebalance', Milestone: 'Review delay', Invoice: 'Follow up' };
type Action = {
  kind: keyof typeof icons;
  id: number;
  path: string;
  owner: string | null;
  title: string;
  due: string;
  urgent: boolean;
};
type Queue = { items: Action[]; page: { page: number; pages: number; total: number }; zone: string };

export function ActionQueue() {
  const [page, go] = useState(1);
  const [version, reload] = useState(0);
  const [data, set] = useState<Queue>();
  const [error, fail] = useState('');
  const refresh = () => reload((v) => v + 1);
  useEffect(() => {
    let active = true;
    fail('');
    set(undefined);
    api<Queue>('/actions?size=10&page=' + page)
      .then((result) => active && set(result))
      .catch((e) => active && fail(e.message));
    return () => { active = false; };
  }, [page, version]);
  if (error) return <Failure message={error} retry={refresh} />;
  if (!data) return <Skeleton />;
  const current = data.page.page;
  return (
    <section className="panel stack" aria-label="Action queue">
      <div className="row spread">
        <h2>Action queue <small>· {data.page.total}</small></h2>
        <button className="btn" onClick={refresh} aria-label="Refresh actions"><RefreshCw size={16} /></button>
      </div>
      {!data.items.length && <Empty>No outstanding actions in your workspace.</Empty>}
      <div>
        {data.items.map((a) => {
          const Icon = icons[a.kind];
          return (
            <Link className={css.item} href={a.path} key={a.kind + a.id}>
              <Icon size={19} aria-hidden />
              <div>
                <small>{a.kind} · {a.owner || 'Unassigned'}</small>
                <strong>{a.title}</strong>
              </div>
              <div className={css.deadline}>
                <small>Due {a.due}</small>
                <strong className={a.urgent ? 'negative' : ''}>{a.urgent && 'Escalate · '}{steps[a.kind]}</strong>
              </div>
              <ArrowUpRight size={16} aria-hidden />
            </Link>
          );
        })}
      </div>
      {data.items.some((a) => a.kind === 'Chat') && (
        <small>Chat replies are due in 15 working minutes. Mon–Fri, 09:00–17:00 ({data.zone}).</small>
      )}
      {data.page.pages > 1 && (
        <div className="row spread">
          <button className="btn" disabled={current === 1} onClick={() => go(current - 1)}>Previous</button>
          <small>{current} / {data.page.pages}</small>
          <button className="btn" disabled={current === data.page.pages} onClick={() => go(current + 1)}>Next</button>
        </div>
      )}
    </section>
  );
}
