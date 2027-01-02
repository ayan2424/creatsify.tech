'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { Clock3, Megaphone, X } from 'lucide-react';
import styles from './SiteNotice.module.css';

export type Notice = {
  version:number; mode:'announcement'|'maintenance'|'off'; message:string; starts:number; expires:number;
};

export function NoticeView({slot, dismiss}:{slot:Notice; dismiss?:()=>void}) {
  if (slot.mode==='maintenance') return (
    <section className={styles.maintenance} aria-label="Planned maintenance">
      <div>
        <strong>Creatsify</strong>
        <h1>Studio maintenance</h1>
        <p>{slot.message}</p>
        {slot.expires>0 && <small><Clock3 size={16}/> Back by {new Date(slot.expires*1000).toUTCString()}</small>}
        {dismiss && <a href="/">Check again</a>}
      </div>
    </section>
  );
  return <aside className={styles.bar} aria-label="Announcement">
    <Megaphone size={18} /><span>{slot.message}</span>
    {dismiss && <button aria-label="Dismiss announcement" onClick={dismiss}><X size={17}/></button>}
  </aside>;
}

export function SiteNotice({slot}:{slot:Notice}) {
  const router=useRouter();
  const [hidden, hide]=useState(false);
  useEffect(()=>{
    let timer:number;
    function check(){
      clearTimeout(timer);
      const remaining=slot.expires*1000-Date.now();
      if (remaining<=0) {
        hide(true);
        router.refresh();
      } else {
        timer=window.setTimeout(check,Math.min(remaining,2147483647));
      }
    }
    check();
    const refresh=()=>router.refresh();
    window.addEventListener('focus',refresh);
    const poll=slot.mode==='maintenance' ? window.setInterval(refresh,60000) : undefined;
    return ()=>{
      clearInterval(poll);
      clearTimeout(timer);
      window.removeEventListener('focus',refresh);
    };
  },[slot.expires,slot.mode,router]);
  return hidden && slot.mode!=='maintenance' ? null : <NoticeView slot={slot} dismiss={()=>hide(true)} />;
}
