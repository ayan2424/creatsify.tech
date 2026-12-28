import { useEffect, useRef, useState } from 'react';

type ChatMsg = { id: number; sender_type: 'visitor' | 'bot' | 'admin'; message: string };
type Snapshot = {
  messages: ChatMsg[];
  status: 'assistant' | 'waiting' | 'assigned' | 'closed';
  rated: boolean;
};

const storageKey = 'creatsify_chat_token';
function key() {
  return Array.from(crypto.getRandomValues(new Uint8Array(20)), b => b.toString(16).padStart(2, '0')).join('');
}
function token(reset=false) {
  const fresh = 'cs_' + key();
  try {
    const old = localStorage.getItem(storageKey);
    if (!reset && old && /^cs_[a-z0-9_-]{14,61}$/i.test(old)) return old;
    localStorage.setItem(storageKey, fresh);
  } catch { /* In private mode keep a tab-local token. */ }
  return fresh;
}

export function useLiveChat(open: boolean) {
  const [messages,setMessages] = useState<ChatMsg[]>([]);
  const [status,setStatus] = useState<Snapshot['status']>('assistant');
  const [rated,setRated] = useState(false);
  const [input,setInput] = useState('');
  const [sending,setSending] = useState(false);
  const [unread,setUnread] = useState(0);
  const [error,setError] = useState('');
  const [offline,setOffline] = useState(false);
  const secret = useRef('');
  const last = useRef(0);
  const writing = useRef(false);
  const generation = useRef(0);
  const pending = useRef({message:'',request_id:''});

  useEffect(() => { secret.current = token(); }, []);
  useEffect(() => { if (open) setUnread(0); }, [open]);

  useEffect(() => {
    if (sending || status==='closed') return;
    const controller = new AbortController();
    let timer: ReturnType<typeof setTimeout>;
    let busy = false;
    let delay = 5500;
    const version = generation.current;
    const poll = async () => {
      if (busy || document.hidden || writing.current) return;
      clearTimeout(timer);
      busy = true;
      try {
        const res = await fetch('/api/chat/poll?last_id='+last.current,{
          headers:{'X-Chat-Token':secret.current}, cache:'no-store',
          signal:AbortSignal.any([controller.signal,AbortSignal.timeout(12000)]),
        });
        if (!res.ok) throw Error();
        const data: Snapshot = await res.json();
        if (controller.signal.aborted || version!==generation.current) return;
        setOffline(false);
        delay = 5500;
        setStatus(data.status);
        setRated(data.rated);
        const next = data.messages.filter(m=>Number(m.id)>last.current);
        if (next.length) {
          last.current = Number(next[next.length-1].id);
          setMessages(prev=>[...prev,...next]);
          if (!open) setUnread(n=>n+next.filter(m=>m.sender_type==='admin').length);
        }
        if (!open && (data.status==='assistant' || data.status==='closed')) return;
      } catch {
        if (!controller.signal.aborted) setOffline(true);
        delay = Math.min(60000,delay*2);
      } finally {
        busy = false;
      }
      if (!controller.signal.aborted) timer = setTimeout(poll, delay);
    };
    void poll();
    document.addEventListener('visibilitychange',poll);
    return () => {
      controller.abort();
      clearTimeout(timer);
      document.removeEventListener('visibilitychange',poll);
    };
  },[open,sending,status]);

  async function submit(path:'send'|'rate',body:object) {
    if (writing.current) return;
    writing.current = true;
    generation.current++;
    setSending(true);
    setError('');
    try {
      const res = await fetch('/api/chat/'+path,{
        method:'POST', headers:{'Content-Type':'application/json','X-Chat-Token':secret.current},
        body:JSON.stringify(body), signal:AbortSignal.timeout(15000),
      });
      const data = await res.json();
      if (path==='rate' && res.ok) { setRated(true); return; }
      if (!res.ok && data.status!=='closed') {
        setError(data.error || 'Unable to save. Please try again.');
        return;
      }
      setMessages(data.messages);
      last.current = Number(data.messages.at(-1)?.id || 0);
      setStatus(data.status);
      setRated(data.rated);
      if (res.ok) {
        setInput('');
        pending.current = {message:'',request_id:''};
      }
    } catch {
      setError('Connection interrupted. Please retry.');
    } finally {
      setSending(false);
      writing.current = false;
    }
  }

  function sendMessage(text:string) {
    const message = text.trim();
    if (!message || writing.current || status==='closed') return;
    setInput(message);
    if (pending.current.message!==message) pending.current = {message,request_id:key()};
    void submit('send',pending.current);
  }

  function restart() {
    secret.current = token(true);
    last.current = 0;
    pending.current = {message:'',request_id:''};
    setMessages([]);
    setStatus('assistant');
    setRated(false);
    setError('');
    setOffline(false);
  }

  return {messages,status,rated,input,setInput,sending,unread,error,offline,sendMessage,restart,
    rate:(rating:number)=>submit('rate',{rating})};
}
