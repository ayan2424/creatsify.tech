(() => {
    const all = document.querySelector('[data-all]');
    if (all) {
        const checks = [...document.querySelectorAll('[form=lead-assign]')];
        const count = () => {
            const selected = checks.filter(c=>c.checked).length;
            all.checked = selected===checks.length;
            all.indeterminate = selected>0 && !all.checked;
            document.querySelector('#lead-assign output').textContent = selected+' selected';
            document.querySelector('#lead-assign button').disabled = !selected;
        };
        all.onchange = () => { checks.forEach(c=>c.checked=all.checked); count(); };
        checks.forEach(c=>c.onchange=count);
        window.addEventListener('pageshow',count);
        count();
    }
    const form = document.querySelector('[data-views]');
    const key = 'lead-view.'+form.dataset.views;
    const trigger = document.querySelector('[data-save-view]');
    const hint = trigger.nextElementSibling;
    // Only structured preferences, never contact names or search terms.
    function render() {
        hint.replaceChildren();
        const raw = localStorage.getItem(key);
        if (!raw) return;
        const saved = JSON.parse(raw);
        const params = new URLSearchParams();
        const names = [];
        for (const field of ['owner','status']) {
            const option = [...form.elements[field].options].find(o=>o.value===saved[field]);
            if (!option) return;
            params.set(field,option.value);
            names.push(option.textContent);
        }
        if (saved.archive) params.set('archive','1');
        const link = document.createElement('a');
        link.href='/admin/inquiries?'+params;
        link.textContent=(saved.archive?'Archive · ':'')+names.join(' · ');
        const clear = document.createElement('button');
        clear.type='button';
        clear.textContent='Remove';
        clear.onclick=()=>{localStorage.removeItem(key);render();};
        hint.append(link,' · ',clear);
    }
    trigger.onclick=()=>{
        try {
            const {owner,status,archive} = form.elements;
            localStorage.setItem(key,JSON.stringify({owner:owner.value,status:status.value,archive:!!archive}));
            render();
        } catch { hint.textContent='Storage unavailable in this browser.'; }
    };
    try { render(); } catch { hint.textContent='Storage unavailable in this browser.'; }
})();
