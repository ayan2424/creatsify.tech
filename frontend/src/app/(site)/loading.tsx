export default function Loading(){
 return <section aria-label="Loading page" role="status" className="mx-auto grid min-h-screen content-start max-w-6xl gap-6 px-6 py-32 motion-safe:animate-pulse">
  <div className="h-10 w-7/12 rounded-full bg-slate-400/20"/>
  <div className="h-5 w-1/2 rounded-full bg-slate-400/15"/>
  <div className="grid gap-6 md:grid-cols-2">{[0,1].map(i=><div key={i} className="h-64 rounded-3xl bg-slate-400/15"/>)}</div>
 </section>
}
