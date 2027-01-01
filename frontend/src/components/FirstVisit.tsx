import styles from './FirstVisit.module.css';

// Before hydration, opt in only once per tab. CSS also dismisses on stalled scripts.
const intro=`try{if(!sessionStorage.getItem('creatsify-intro')&&!matchMedia('(prefers-reduced-motion: reduce)').matches){document.getElementById('studio-welcome').hidden=false;sessionStorage.setItem('creatsify-intro','1')}}catch{}`;
export default function FirstVisit(){
  return <>
    <div className={styles.intro} aria-hidden="true" id="studio-welcome" hidden suppressHydrationWarning>
      <img alt="" width={94} height={94} src="/fluffy/poster-face.webp?v=7.4"/>
      <img alt="" width={168} height={56} src="/assets/brand/creatsify-logo-dark.svg"/>
    </div>
    <script dangerouslySetInnerHTML={{__html:intro}}/>
  </>;
}
