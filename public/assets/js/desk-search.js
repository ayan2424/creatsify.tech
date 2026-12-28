(() => {
    const dialog = document.querySelector('#deskFinder');
    const input = dialog.querySelector('input');
    const results = dialog.querySelector('[data-results]');
    const status = dialog.querySelector('[role=status]');
    const {user,role,endpoint} = dialog.dataset;
    const editor = role === 'editor';
    const pages = [...document.querySelectorAll('.sidebar-menu .nav-link')].flatMap(link => {
        const slug = link.pathname.split('/admin')[1].slice(1);
        if (editor && !['projects','services','packages','reviews','posts','media','sections'].includes(slug)) return [];
        if (role !== 'super_admin' && ['users','audit-logs','settings'].includes(slug)) return [];
        return [{label:link.querySelector('.nav-link-content span')?.textContent.trim() || link.textContent.trim(),
            href:link.href,slug,group:'Page',active:link.classList.contains('active')}];
    });
    const key = 'studio:pages:' + user;
    let prefs = {recent:[],pins:[]};
    try {
        const stored = JSON.parse(localStorage.getItem(key));
        if (Array.isArray(stored?.recent) && Array.isArray(stored?.pins)) prefs = stored;
    } catch {}
    function save() {
        try { localStorage.setItem(key,JSON.stringify(prefs)); } catch {}
    }
    const active = pages.find(page => page.active);
    if (active) {
        prefs.recent = [active.slug,...prefs.recent.filter(slug => slug !== active.slug)].slice(0,5);
        save();
    }
    function add(item) {
        const row = document.createElement('div');
        const link = document.createElement('a');
        const group = document.createElement('small');
        link.href = item.href;
        link.textContent = item.label;
        group.textContent = item.group;
        link.append(group);
        row.append(link);
        if (item.group === 'Page') {
            const pin = document.createElement('button');
            const pinned = prefs.pins.includes(item.slug);
            pin.type = 'button';
            pin.textContent = pinned ? 'Unpin' : 'Pin';
            pin.setAttribute('aria-label', pin.textContent+' '+item.label);
            pin.onclick = () => {
                prefs.pins = pinned ? prefs.pins.filter(s => s!==item.slug) : [item.slug,...prefs.pins];
                save();
                search();
                input.focus();
            };
            row.append(pin);
        }
        results.append(row);
    }
    let timer, controller;
    function stop() {
        clearTimeout(timer);
        controller?.abort();
    }
    function search() {
        stop();
        results.replaceChildren();
        const q = input.value.trim().toLowerCase();
        const rank = slug => [prefs.pins,prefs.recent].reduce((n,arr,i) => arr.includes(slug) ? Math.min(n,i*100+arr.indexOf(slug)) : n,500);
        pages.filter(p => (p.label+' '+p.slug).toLowerCase().includes(q))
            .sort((a,b)=>rank(a.slug)-rank(b.slug)).forEach(add);
        status.textContent = results.children.length ? '' : 'No matching pages.';
        if (editor || q.length<2) return;
        controller = new AbortController();
        const {signal} = controller;
        status.textContent = 'Looking for records…';
        timer = setTimeout(async () => {
            try {
                const response = await fetch(endpoint+'?q='+encodeURIComponent(q),{signal,cache:'no-store'});
                if (!response.ok) throw Error();
                const records = await response.json();
                if (signal.aborted) return;
                records.forEach(add);
                status.textContent = results.children.length ? '' : 'No matches. Try a client, project or ticket.';
            } catch {
                if (!signal.aborted) status.textContent = 'Record lookup unavailable. Try again.';
            }
        },250);
    }
    function open() {
        if (dialog.open) return;
        input.value = '';
        search();
        dialog.showModal();
        input.focus();
    }
    dialog.addEventListener('close', stop);
    input.addEventListener('input', search);
    document.querySelectorAll('#adminGlobalSearch,#mobileSearchToggle').forEach(button=>button.addEventListener('click',open));
    document.addEventListener('keydown', e=>{
        if ((e.ctrlKey||e.metaKey) && e.key.toLowerCase()==='k') { e.preventDefault(); open(); }
    });
    dialog.addEventListener('keydown',e=>{
        if (e.target===input && e.key==='Enter') {
            e.preventDefault();
            results.querySelector('a')?.click();
        }
        if (!['ArrowDown','ArrowUp'].includes(e.key)) return;
        e.preventDefault();
        const choices = [input,...results.querySelectorAll('a')];
        const i = choices.indexOf(document.activeElement);
        choices[(i+(e.key==='ArrowDown'?1:-1)+choices.length)%choices.length].focus();
    });
})();
