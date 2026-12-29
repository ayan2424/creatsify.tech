'use client';

import { useEffect, useState } from 'react';
import { Download, RefreshCw, WifiOff, X } from 'lucide-react';
import styles from './InstallApp.module.css';

type Offer = Event & {prompt():Promise<void>};

export function InstallApp({staff=false}:{staff?:boolean}){
  const [offer,setOffer]=useState<Offer>();
  const [upgrade,setUpgrade]=useState<ServiceWorkerRegistration>();
  const [offline,setOffline]=useState(false);
  const [dismissed,dismiss]=useState(false);
  const [enabled,enable]=useState(false);
  useEffect(()=>{
    if (!('serviceWorker' in navigator) || !window.isSecureContext) return;
    let alive=true;
    let requestReload=false;
    const network=()=>setOffline(!navigator.onLine);
    const reconnect=()=>{
      network();
      navigator.serviceWorker.getRegistration().then(r=>r?.update()).catch(()=>{});
    };
    const installed=()=>setOffer(undefined);
    const before=(e:Event)=>{
      if (matchMedia('(display-mode: standalone)').matches) return;
      e.preventDefault();
      setOffer(e as Offer);
    };
    const switched=()=>{if(requestReload)location.reload()};
    const activate=()=>{requestReload=true};
    window.addEventListener('beforeinstallprompt',before);
    window.addEventListener('appinstalled',installed);
    window.addEventListener('online',reconnect);
    window.addEventListener('offline',network);
    window.addEventListener('creatsify-update',activate);
    navigator.serviceWorker.addEventListener('controllerchange',switched);
    network();
    try{dismiss(sessionStorage.getItem('studio-install-dismissed')==='yes')}catch{}
    fetch('/api/v1/seo?path=site',{credentials:'omit',cache:'no-store'})
      .then(r=>r.ok?r.json():null)
      .then(data=>{if(alive) enable(staff?data?.adminInstall!==false:data?.siteInstall!==false)})
      .catch(()=>{});
    navigator.serviceWorker.register('/studio-worker',{scope:'/',updateViaCache:'none'}).then(registration=>{
      const watch=()=>{
        if(alive && registration.waiting && navigator.serviceWorker.controller) setUpgrade(registration);
      };
      watch();
      registration.addEventListener('updatefound',()=>registration.installing?.addEventListener('statechange',watch));
    }).catch(()=>{});
    return ()=>{
      alive=false;
      window.removeEventListener('beforeinstallprompt',before);
      window.removeEventListener('appinstalled',installed);
      window.removeEventListener('online',reconnect);
      window.removeEventListener('offline',network);
      window.removeEventListener('creatsify-update',activate);
      navigator.serviceWorker.removeEventListener('controllerchange',switched);
    };
  },[staff]);

  if(offline)return <div className={styles.banner} role="status"><WifiOff size={17}/>Offline · reconnect to sync</div>;
  if(dismissed || (!upgrade && (!enabled || !offer)))return null;
  function hide(){
    dismiss(true);
    try{sessionStorage.setItem('studio-install-dismissed','yes')}catch{}
  }
  return <div className={styles.banner}>
    {upgrade?<button onClick={()=>{
      window.dispatchEvent(new Event('creatsify-update'));
      upgrade.waiting?.postMessage('activate');
    }}><RefreshCw size={16}/>Reload to update</button>:
      <button onClick={()=>{offer?.prompt().catch(()=>{});hide()}}><Download size={16}/>Install {staff?'Studio':'Creatsify'}</button>}
    <button aria-label="Dismiss" onClick={hide}><X size={16}/></button>
  </div>;
}
