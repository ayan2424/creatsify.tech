import { useState } from 'react';
import { type Notice, NoticeView } from '@/components/SiteNotice';
import { api, useDesk } from './client';
import { Modal } from './Controls';
import styles from './NoticeEditor.module.css';

function local(seconds:number) {
  if (!seconds) return '';
  const date = new Date(seconds*1000);
  return new Date(date.getTime()-date.getTimezoneOffset()*60000).toISOString().slice(0,16);
}
const stamp = (value:string)=>Math.floor(Date.parse(value)/1000);

export function NoticeEditor({initial}:{initial:Notice}) {
  const {toast,confirm,user}=useDesk();
  const [slot, setSlot]=useState(initial);
  const [mode, select]=useState<Notice['mode']>(initial.mode==='off' || user.role!=='super_admin'?'announcement':initial.mode);
  const [message, type]=useState(initial.message);
  const [start, from]=useState(local(initial.starts));
  const [end, until]=useState(local(initial.expires));
  const [busy, wait]=useState(false);
  const [error, fail]=useState('');
  const [preview, show]=useState(false);
  const draft={mode,message,version:slot.version,starts:start?stamp(start):0,expires:end?stamp(end):0};
  async function submit(off:boolean) {
    fail('');
    if (!off && (!message.trim() || !draft.expires || draft.expires<=Math.max(Date.now()/1000,draft.starts))) {
      fail('Add a message and an end time after the start and the current time.');
      return;
    }
    if (!await confirm(off?'Clear the current notice and schedule?':mode==='maintenance'
      ?'Replace the public pages with this maintenance screen during the selected window?'
      :'Publish this announcement during the selected window?')) return;
    wait(true);
    try {
      const response=await api<{notice:Notice}>('/cms/sections',{
        action:'notice',version:slot.version,notice:off?{mode:'off'}:{...draft,starts:start?draft.starts:undefined},
      });
      setSlot(response.notice);
      if (off) { type('');from('');until('');select('announcement'); }
      toast(off?'Public notice cleared.':'Notice saved.');
    } catch(e) { fail(e instanceof Error ? e.message : 'Could not save the notice.'); }
    finally { wait(false); }
  }
  if (user.role!=='super_admin' && slot.mode==='maintenance' && slot.expires>Date.now()/1000)
    return <p>Only a Super Admin can change the current maintenance window.</p>;
  return <details className={'panel '+styles.controls}>
    <summary>Site notices · {slot.mode==='off'?'Off':slot.mode+' until '+new Date(slot.expires*1000).toLocaleString()}</summary>
    <div className="stack">
      <div className="row" role="group" aria-label="Notice type">
        {(['announcement','maintenance'] as const).map(value=><button key={value} type="button"
          disabled={value==='maintenance' && user.role!=='super_admin'} title={value==='maintenance'?'Super Admin only':undefined}
          className={'btn'+(value===mode?' primary':'')} aria-pressed={value===mode}
          onClick={()=>select(value)}>{value==='announcement'?'Announcement':'Maintenance'}</button>)}
      </div>
      <small>{mode==='maintenance'?'Replaces public pages for up to 24 hours. Admin, client accounts, APIs and callbacks stay available.':'Shows a dismissible message on the public website.'} Saving replaces the previous notice. Times use your local time zone.</small>
      <label>Public message<textarea className="field" value={message} maxLength={180} rows={3} onChange={e=>type(e.target.value)}/></label>
      <div className={styles.dates}>
        <label>Start · leave blank for now<input className="field" type="datetime-local" value={start} onChange={e=>from(e.target.value)}/></label>
        <label>End<input className="field" type="datetime-local" value={end} onChange={e=>until(e.target.value)}/></label>
      </div>
      <div className="row">
        <button type="button" className="btn" disabled={!message.trim()} onClick={()=>show(true)}>Preview notice</button>
        <button type="button" className="btn primary" disabled={busy} onClick={()=>submit(false)}>Save notice</button>
        {slot.mode!=='off' && <button type="button" className="btn" disabled={busy} onClick={()=>submit(true)}>Turn off</button>}
      </div>
      {error && <p role="alert">{error}</p>}
      {preview && <Modal title="Private preview" wide close={()=>show(false)}>
        <div className={styles.preview}><NoticeView slot={draft}/></div>
      </Modal>}
    </div>
  </details>;
}
