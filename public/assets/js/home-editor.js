(() => {
    const list = document.querySelector('#blockOrder');
    const preview = document.querySelector('#homePreview');
    const frame = preview.querySelector('iframe');
    const status = document.querySelector('#moveStatus');
    let dragged;
    function move(row, target, after) {
        if (!target || row === target) return;
        const rows = [...list.children].filter(item => item !== row);
        rows.splice(rows.indexOf(target) + Number(after), 0, row);
        const keys = rows.map(item => item.dataset.key);
        if (keys[0] !== 'hero' || keys.at(-1) !== 'contact' || keys.indexOf('services') > keys.indexOf('work')) {
            status.textContent = 'Keep Hero first, Contact last and Services before Work.';
            return;
        }
        target[after ? 'after' : 'before'](row);
        status.textContent = row.querySelector('label').textContent.trim() + ' moved to position ' + (keys.indexOf(row.dataset.key) + 1);
    }
    list.addEventListener('click', e => {
        const by = Number(e.target.dataset.move);
        if (!by) return;
        const row = e.target.closest('[data-key]');
        move(row, by > 0 ? row.nextElementSibling : row.previousElementSibling, by > 0);
        e.target.focus();
    });
    list.addEventListener('dragstart', e => {
        if (!e.target.matches('.editor-grip')) return;
        dragged = e.target.closest('[data-key]');
        e.dataTransfer.setData('text/plain', dragged.dataset.key);
    });
    list.addEventListener('dragend', () => { dragged = null; });
    list.addEventListener('dragover', e => { if (dragged) e.preventDefault(); });
    list.addEventListener('drop', e => {
        if (!dragged) return;
        e.preventDefault();
        const target = e.target.closest('[data-key]');
        if (!target) return;
        const box = target.getBoundingClientRect();
        move(dragged, target, e.clientY > box.top + box.height / 2);
    });
    window.addEventListener('message', e => {
        if (!preview.open || e.origin !== location.origin || e.source !== frame.contentWindow || e.data !== 'homepage-ready') return;
        const layout = [...list.children].map(row => ({
            key: row.dataset.key, active: row.querySelector('[type=checkbox]').checked,
            title: row.querySelector('[maxlength="64"]')?.value || '',
            subtitle: row.querySelector('[maxlength="180"]')?.value || ''
        }));
        frame.contentWindow.postMessage({layout}, location.origin);
    });
    document.querySelectorAll('[data-preview]').forEach(button => button.onclick = () => {
        frame.width = button.dataset.preview;
        frame.src = frame.dataset.home;
        preview.showModal();
    });
    preview.onclose = () => frame.removeAttribute('src');
})();
