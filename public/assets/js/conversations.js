(() => {
    const panel = document.querySelector('[data-chat]');
    if (!panel || panel.dataset.status === 'closed') return;
    const {chat: session_id, owner, status, agent} = panel.dataset;
    const feedback = panel.querySelector('[role=status]');
    const log = panel.querySelector('[role=log]');
    const form = panel.querySelector('form');
    const input = form?.querySelector('textarea');
    const storage = 'desk.chat.' + agent + '.' + session_id;
    let last = Number(log.lastElementChild?.dataset.id || 0);
    let pending, busy = false, polling = false, timer, stopped = false, delay = 4500;
    log.scrollTop = log.scrollHeight;
    if (input) {
        try {
            pending = JSON.parse(sessionStorage.getItem(storage));
            input.value = pending?.message || '';
            if (input.value) input.dispatchEvent(new Event('input'));
        } catch { /* Storage unavailable */ }
        input.addEventListener('input', () => {
            pending = {message:input.value, request_id:crypto.randomUUID()};
            try { sessionStorage.setItem(storage,JSON.stringify(pending)); } catch {}
        });
    }

    async function request(path, body) {
        const res = await fetch('/admin/chat/'+path, {
            method:body ? 'POST':'GET',
            headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest',
                'X-CSRF-Token':document.querySelector('meta[name=csrf-token]').content},
            body:body ? JSON.stringify({session_id,...body}) : undefined,
            signal:AbortSignal.timeout(15000),cache:'no-store'
        });
        if (!res.headers.get('content-type')?.includes('application/json')) throw Error('Refresh to sign in again.');
        const data = await res.json();
        if (!data.success) throw Error(data.error || 'Refresh the conversation.');
        return data;
    }

    async function poll() {
        if (polling || document.hidden || stopped) return;
        clearTimeout(timer);
        polling = true;
        try {
            const data = await request('fetch?session_id='+session_id+'&last_id='+last);
            if (String(data.owner)!==owner || data.status!==status) {
                stopped = true;
                location.reload();
                return;
            }
            const nearBottom = log.scrollHeight-log.scrollTop-log.offsetHeight<80;
            for (const msg of data.messages) {
                if (Number(msg.id)<=last) continue;
                const article = document.createElement('article');
                const label = document.createElement('small');
                const text = document.createElement('p');
                article.dataset.id = msg.id;
                article.dataset.from = msg.sender_type;
                label.textContent = msg.sender_name+' · '+msg.created_at.slice(11,16);
                text.textContent = msg.message;
                const day = msg.created_at.slice(0,10);
                if ([...log.querySelectorAll('time')].at(-1)?.dateTime!==day) {
                    const stamp = document.createElement('time');
                    stamp.dateTime = day;
                    stamp.className = 'conversation-day';
                    stamp.textContent = new Date(day+'T12:00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'});
                    log.append(stamp);
                }
                text.dir = 'auto';
                article.append(text,label);
                log.append(article);
                last = Number(msg.id);
            }
            if (nearBottom) log.scrollTop = log.scrollHeight;
            if (feedback.textContent==='Reconnecting…') feedback.textContent = '';
            delay = 4500;
        } catch {
            delay = Math.min(60000,delay*2);
            if (!feedback.textContent) feedback.textContent = 'Reconnecting…';
        } finally {
            polling = false;
            if (!stopped) timer = setTimeout(poll,delay);
        }
    }
    document.addEventListener('visibilitychange',poll);
    timer = setTimeout(poll,delay);

    async function run(task) {
        if (busy || stopped) return;
        busy = true;
        feedback.textContent = '';
        try { await task(); }
        catch (e) { feedback.textContent = e.message || 'Unable to save. Retry when connected.'; }
        finally { busy = false; }
    }
    panel.querySelectorAll('[data-action]').forEach(button=>button.onclick=()=>run(async()=>{
        const action = button.dataset.action;
        if (action==='close' && !confirm('Resolve this conversation?')) return;
        await request('action',{action});
        if (action==='close') location.assign('/admin/chat');
        else location.reload();
    }));
    panel.querySelectorAll('[data-draft]').forEach(button=>button.onclick=()=>run(async()=>{
        if (input.value.trim()) throw Error('Clear your current draft first.');
        const checkpoint = last;
        feedback.textContent = 'Preparing draft…';
        const data = await request('draft',{last_id:last,rewrite:button.dataset.draft==='ai'});
        if (input.value || checkpoint!==last) throw Error('Draft skipped because this conversation changed.');
        input.value = data.text;
        input.dispatchEvent(new Event('input'));
        feedback.textContent = data.label+' · review before sending';
        input.focus();
    }));
    form?.addEventListener('submit',e=>{
        e.preventDefault();
        run(async()=>{
            if (!input.value.trim()) return;
            if (pending?.message!==input.value) input.dispatchEvent(new Event('input'));
            const sent = pending;
            await request('reply',sent);
            if (pending===sent) {
                input.value = '';
                input.style.height = '';
                pending = null;
                try { sessionStorage.removeItem(storage); } catch {}
            }
            await poll();
        });
    });
})();
