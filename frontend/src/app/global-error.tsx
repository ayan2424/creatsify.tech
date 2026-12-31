'use client';

// The root layout, providers and stylesheets may all be unavailable here.
export default function RootError({ reset }: { reset: () => void }) {
  return <html lang="en"><body style={{margin:0,background:'#091323',color:'#f6faff',font:'1rem/1.6 system-ui'}}>
    <main style={{maxWidth:'32rem',margin:'auto',padding:'16vh 1.5rem'}} role="alert">
      <strong style={{color:'#86e6ff'}}>Creatsify</strong>
      <h1>The page stopped responding</h1>
      <p>If you submitted a request, check for confirmation before sending it again.</p>
      <button onClick={reset} style={{border:0,padding:'14px 24px',borderRadius:32,background:'#86e6ff',color:'#091323',cursor:'pointer'}}>Try again</button>
      <a style={{marginLeft:24,color:'inherit'}} href="/">Back to home</a>
    </main>
  </body></html>;
}
