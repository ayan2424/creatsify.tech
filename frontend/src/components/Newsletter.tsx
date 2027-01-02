'use client';

import { useEffect, useRef, useState } from 'react';
import { ArrowRight, CheckCircle2, LoaderCircle } from 'lucide-react';
import { fetchClientCsrfToken } from '@/lib/api';
import styles from './Newsletter.module.css';

type Action = 'subscribe'|'confirm'|'unsubscribe';
type Link = { action:Action; token:string };

export function Newsletter({ showChecklist = false }: { showChecklist?: boolean }){
  const [link,setLink] = useState<Link>({action:'subscribe',token:''});
  const [feedback,setFeedback] = useState('');
  const [busy,setBusy] = useState(false);
  const [done,setDone] = useState(false);
  const [enabled,enable] = useState(false);
  const container = useRef<HTMLElement>(null);
  const {action,token} = link;

  useEffect(()=>{
    function checkLink(){
      const parts = location.hash.match(/^#newsletter-(confirm|unsubscribe)-(\d+\.[a-f0-9]{64})$/);
      if (!parts) return;
      // A mail scanner opening the link cannot grant or revoke consent.
      setLink({action:parts[1] as Action,token:parts[2]});
      setDone(false);
      setFeedback('');
      requestAnimationFrame(()=>container.current?.focus());
    }
    checkLink();
    const controller = new AbortController();
    fetch('/api/v1/newsletter',{signal:controller.signal,cache:'no-store'})
      .then(res=>res.ok?res.json():null).then(data=>enable(data?.enabled===true)).catch(()=>{});
    window.addEventListener('hashchange',checkLink);
    return ()=>{controller.abort();window.removeEventListener('hashchange',checkLink)};
  },[]);

  async function submit(event: React.FormEvent<HTMLFormElement>){
    event.preventDefault();
    if (busy) return;
    const form = new FormData(event.currentTarget);
    const email = String(form.get('email')||'').trim();
    if (action==='subscribe' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setFeedback('Enter a valid email address.');
      return;
    }
    setBusy(true);
    setFeedback('');
    try {
      const csrf = await fetchClientCsrfToken();
      if (!csrf) throw new Error('Please refresh and try again.');
      const response = await fetch('/api/v1/newsletter',{
        method:'POST',credentials:'same-origin',
        headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,'X-Requested-With':'XMLHttpRequest'},
        body:JSON.stringify({action,token,email,segment:form.get('segment'),
          checklist:action==='subscribe' && showChecklist && form.has('checklist'),consent:action==='subscribe',_hp_check:form.get('_hp_check')})
      });
      const result = await response.json().catch(()=>null);
      if (!response.ok || !result?.success) throw new Error(result?.error||'Please try again later.');
      setDone(true);
      setFeedback(action==='subscribe'?'If you’re new here, check your inbox to confirm.':action==='confirm'?'You’re subscribed. Welcome to Creatsify.':'You’re unsubscribed.');
      if(token) history.replaceState(history.state,'',location.pathname+location.search);
    } catch (err) {
      setFeedback(err instanceof Error?err.message:'Please try again later.');
    } finally { setBusy(false); }
  }

  if(!enabled && !token) return null;
  return <section ref={container} className={styles.band} tabIndex={-1} aria-label="Newsletter">
    <div>
      <h3>{action==='subscribe'?'Studio newsletter':action==='confirm'?'Confirm your subscription':'Leave the newsletter'}</h3>
      <p>{action==='subscribe'?'Choose the updates you want by email. Unsubscribe anytime.':
        action==='confirm'?'Confirm to start receiving emails from Creatsify.':'Stop receiving marketing emails from Creatsify.'}</p>
    </div>
    <div>
      {!done && <form onSubmit={submit} noValidate>
        <input name="_hp_check" autoComplete="off" hidden tabIndex={-1} />
        {action==='subscribe' && <>
          <select name="segment" aria-label="Email topics"><option>Studio updates</option><option>Product news</option></select>
          <input name="email" aria-label="Email address for newsletter" type="email" placeholder="Email address" maxLength={254} autoComplete="email" />
          {showChecklist && <label className={styles.checklist}>
            <input type="checkbox" name="checklist" />
            Include one project checklist email with my new subscription.
          </label>}
        </>}
        <button disabled={busy} type="submit">
          {action==='subscribe'?'Subscribe':action==='confirm'?'Confirm subscription':'Unsubscribe'}
          {busy?<LoaderCircle size={17}/>:<ArrowRight size={17}/>}
        </button>
      </form>}
      <div role="status" className={styles.feedback}>{done && <CheckCircle2 size={18}/>}{feedback}</div>
    </div>
  </section>;
}
export default Newsletter;
