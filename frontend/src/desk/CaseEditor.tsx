import { useState } from 'react';
import { CaseStory, sections, type Study } from '@/components/ui/CaseStory';
import styles from '@/components/ui/CaseStory.module.css';
import { api, useDesk } from './client';

export type CaseRevision = {revision:number; action:string; created_at:string; blocks:Study; source_ref:string};
const empty = { industry:'', problem:'', solution:'', evidence:'', outcome:'' };
const limits = { industry:60, problem:600, solution:900, evidence:500, outcome:500, source_ref:160 };
const labels = { industry:'Industry', ...sections, source_ref:'Private evidence reference' };
const content = (item?:CaseRevision) => ({...(item?.blocks ?? empty), source_ref:item?.source_ref ?? ''});

export function CaseEditor({id, initial, mark}: {id:number; initial:CaseRevision[]; mark:(v:boolean)=>void}) {
  const {can, confirm, toast} = useDesk();
  const [history, setHistory] = useState(initial);
  const [fields, setFields] = useState(content(initial[0]));
  const [busy, wait] = useState(false);
  const [error, fail] = useState('');
  const publish = can('projects.publish');
  function update(next:typeof fields) {
    setFields(next);
    mark(true);
  }
  async function save(mode:string) {
    if (mode==='publish' && !await confirm('I verified the evidence and have permission to publish these results. Publish this case?')) return;
    if (mode==='withdraw' && !await confirm('Remove this case from the website now? Private revisions will be kept.')) return;
    wait(true);
    fail('');
    try {
      const data = await api<{cases:CaseRevision[]}>('/cms/projects',{
        action:'case', mode, id, blocks:fields, approved:mode==='publish', version:history[0]?.revision ?? 0,
      });
      setHistory(data.cases);
      setFields(content(data.cases[0]));
      mark(false);
      toast(mode==='draft' ? 'Private draft saved.' : mode==='publish' ? 'Case published.' : 'Case withdrawn.');
    } catch (e) { fail(e instanceof Error ? e.message : 'Could not save the case.'); }
    finally { wait(false); }
  }
  return <details className={styles.editor}>
    <summary>Case study · {history[0] ? 'Revision '+history[0].revision+' · '+history[0].action : 'Add story'}</summary>
    <div className={styles.columns}>
      <div className="stack">
        <small>Save this story separately. Only verified results may be published.</small>
        {(Object.keys(labels) as (keyof typeof labels)[]).map(key =>
          <label key={key}>{labels[key]}
            <textarea className="field" disabled={busy} rows={limits[key]>200 ? 3 : 1} value={fields[key]}
              maxLength={limits[key]} onChange={e=>update({...fields,[key]:e.target.value})} />
          </label>)}
      </div>
      <div className="stack"><small>Reader preview</small><CaseStory study={fields} /></div>
    </div>
    <div className="row" style={{flexWrap:'wrap'}}>
      <button type="button" className="btn" disabled={busy} onClick={()=>save('draft')}>Save case draft</button>
      {publish && <>
        <button type="button" className="btn" disabled={busy} onClick={()=>save('publish')}>Publish case</button>
        {!!history.length && <button type="button" className="btn" disabled={busy} onClick={()=>save('withdraw')}>Withdraw consent</button>}
      </>}
    </div>
    {error && <p role="alert">{error}</p>}
    {history.length>0 && <details><summary>Restore a revision for editing</summary>
      {history.filter(h=>h.action!=='withdraw').map(h=>
        <button key={h.revision} className="btn" type="button" disabled={busy}
          onClick={()=>update(content(h))}>Restore #{h.revision} · {h.created_at}</button>)}
    </details>}
  </details>;
}
