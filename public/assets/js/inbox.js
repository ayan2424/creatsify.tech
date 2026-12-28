(() => {
    const desk = document.querySelector('.conversation-desk');
    const log = desk.querySelector('.conversation-log');
    const filter = desk.querySelector('.thread-search input');
    const links = [...desk.querySelectorAll('.conversation-list a')];
    const menu = document.querySelector('[data-show-list]');
    const back = desk.querySelector('[data-show-thread]');
    const active = desk.querySelector('[aria-current=page]');
    const phone = matchMedia('(max-width:760px)');
    menu.setAttribute('aria-expanded','false');
    if (log) {
        // A layout change can emit a scroll event before ResizeObserver runs.
        let atEnd = true, width = log.clientWidth, height = log.clientHeight;
        const toEnd = () => { log.scrollTop = log.scrollHeight; };
        toEnd();
        log.addEventListener('scroll',() => {
            if (log.clientHeight && height===log.clientHeight && width===log.clientWidth) {
                atEnd = log.scrollHeight-log.scrollTop-height < 48;
            }
        },{passive:true});
        new ResizeObserver(() => {
            width = log.clientWidth;
            height = log.clientHeight;
            if (atEnd && height) toEnd();
        }).observe(log);
        document.fonts.ready.then(() => { if (atEnd) toEnd(); });
    }
    const openList = open => {
        desk.classList.toggle('is-list',open);
        menu.setAttribute('aria-expanded',String(open));
        if (open) {
            filter.focus({preventScroll:true});
            if (active && !active.hidden) active.parentElement.scrollTop = Math.max(0,active.offsetTop-80);
        } else menu.focus({preventScroll:true});
    };
    menu.onclick = () => openList(!desk.classList.contains('is-list'));
    back.onclick = () => openList(false);
    desk.addEventListener('keydown',e=>{
        if (e.key==='Escape' && desk.classList.contains('is-list')) openList(false);
    });
    filter.oninput = () => {
        const term = filter.value.trim().toLowerCase();
        links.forEach(link=>link.hidden = !link.textContent.toLowerCase().includes(term));
        desk.querySelector('.no-threads').hidden = !links.length || links.some(link=>!link.hidden);
    };
    if (active && !phone.matches) active.parentElement.scrollTop = Math.max(0,active.offsetTop-80);
    const field = desk.querySelector('textarea');
    if (!field) return;
    const picker = desk.querySelector('select');
    const out = desk.querySelector('output');
    const update = () => {
        field.style.height = 'auto';
        field.style.height = Math.min(116,field.scrollHeight+2)+'px';
        if (desk.dataset.channel==='sms') {
            const {kind,units,segments} = smsEstimate(field.value.trim());
            out.textContent = kind+' · '+units+' units · ~'+segments+' segment'+(segments===1?'':'s');
        } else if (out) out.textContent = field.value.length+' / '+field.maxLength;
    };
    if (picker) picker.onchange = () => {
        if (picker.value && (!field.value || confirm('Replace your current draft?'))) field.value = picker.value;
        picker.selectedIndex = 0;
        field.focus();
        update();
    };
    field.addEventListener('input',update);
    update();
})();
