import type { Metadata } from 'next';
import { redirect } from 'next/navigation';

type Overrides = {
  title?:string; description?:string; image?:string; alt?:string; verification?:string;
  noindex?:boolean; nofollow?:boolean; canonical?:string; redirect?:string;
};
export const publicOrigin=(process.env.NEXT_PUBLIC_SITE_URL || 'https://www.creatsify.tech').replace(/\/$/,'');
const backend=(process.env.PHP_BACKEND_URL || 'http://127.0.0.1:8090').replace(/\/$/,'');

export async function searchSettings(path:string):Promise<Overrides>{
  try{
    const res=await fetch(backend+'/api/v1/seo?path='+encodeURIComponent(path),{next:{revalidate:60},signal:AbortSignal.timeout(2500)});
    if(res.ok)return await res.json();
  }catch{ /* Preserve page metadata during backend maintenance. */ }
  return {};
}

export async function pageMetadata(path:string,title:string,description:string,image?:string|null):Promise<Metadata>{
  const [site,page]=await Promise.all([searchSettings('site'),searchSettings(path)]);
  // Temporary redirects allow editors to undo a change without stale browser redirects.
  if(page.redirect && page.redirect!==path && /^\/(?:[a-z0-9_-]+\/?)*$/i.test(page.redirect))redirect(page.redirect);
  const fullTitle=page.title || (path==='/' && site.title) || title;
  const summary=page.description || (path==='/' && site.description) || description || site.description;
  const canonical=page.canonical || path;
  const images=[{url:page.image || image || site.image || '/assets/brand/og-image.png',alt:page.alt || fullTitle}];
  return {
    title:page.title || path==='/'?{absolute:fullTitle}:fullTitle,
    description:summary,
    alternates:{canonical},
    robots:{index:!page.noindex,follow:!page.nofollow},
    openGraph:{
      type:path.startsWith('/blog/')?'article':'website',
      title:fullTitle,description:summary,url:canonical,siteName:'Creatsify',images,
    },
    twitter:{card:'summary_large_image',title:fullTitle,description:summary,images},
  };
}
