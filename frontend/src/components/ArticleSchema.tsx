import { publicOrigin } from '@/lib/siteMetadata';

export function ArticleSchema({type,title,path,description,author,date,image}:{
  type:'BlogPosting'|'CreativeWork';title:string;path:string;description?:string|null;
  author?:string|null;date?:string|null;image?:string|null;
}){
  const structured = {
    '@context':'https://schema.org','@type':type,
    headline:title,url:publicOrigin+path,
    author:author?{'@type':'Person',name:author}:{'@type':'Organization',name:'Creatsify'},
    description:description||undefined,
    datePublished:date?.replace(' ','T'),
    image:image?.startsWith('/')?publicOrigin+image:image||undefined,
  };
  return <script type="application/ld+json" dangerouslySetInnerHTML={{__html:JSON.stringify(structured).replace(/</g,'\\u003c')}}/>;
}
