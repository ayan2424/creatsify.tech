(() => {
    const root = document.querySelector('[data-traffic]');
    const table = root.querySelector('.report-table');
    const plot = root.querySelector('[data-plot]');
    const style = root.querySelector('[data-style]');
    const output = root.querySelector('output');
    const metrics = [...root.querySelectorAll('[data-metric]')];
    const rows = [...table.querySelectorAll('tbody tr')];
    const dates = rows.map(row => row.querySelector('th').textContent);
    const small = matchMedia('(max-width:660px)');
    let key = 'sessions';
    let selected = rows.length - 1;
    style.value = 'Area';
    try {
        const saved = localStorage.getItem('desk:chart');
        if (['Area','Line','Bars','Table'].includes(saved)) style.value = saved;
    } catch {}

    function render() {
        const asTable = style.value === 'Table';
        table.hidden = !asTable;
        plot.hidden = asTable;
        output.textContent = '';
        metrics.forEach(button => button.setAttribute('aria-pressed', button.dataset.metric === key));
        const values = rows.map(row => {
            const cell = row.querySelector('[data-value="' + key + '"]');
            row.querySelectorAll('td').forEach(other => other.classList.toggle('highlight',other===cell));
            return cell.textContent;
        });
        if (asTable) return;
        const nums = values.map(value => parseFloat(value));
        const ceiling = Math.max(4, Math.ceil(Math.max(...nums.filter(Number.isFinite),0)/4)*4);
        const step = 1000 / rows.length;
        const targets = document.createElement('div');
        targets.className = 'plot-targets';
        plot.replaceChildren();
        const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
        svg.setAttribute('viewBox','0 0 1000 250');
        svg.setAttribute('preserveAspectRatio','none');
        svg.setAttribute('aria-hidden','true');
        plot.append(svg,targets);
        function draw(name, attrs) {
            const node = document.createElementNS(svg.namespaceURI,name);
            for (const [attr,v] of Object.entries(attrs)) node.setAttribute(attr,v);
            node.setAttribute('vector-effect','non-scaling-stroke');
            svg.append(node);
        }
        for (let i=0; i<=4; i++) {
            const label = document.createElement('span');
            label.className = 'plot-tick';
            label.textContent = (ceiling*i/4).toLocaleString() + (key==='rate'?'%':'');
            label.style.top = (100-25*i)+'%';
            plot.append(label);
            draw('line',{x1:0,x2:1000,y1:250-62.5*i,y2:250-62.5*i,stroke:'var(--adm-line)'});
        }
        function inspect(i) {
            selected = i;
            output.textContent = dates[i] + ' · ' + values[i];
            [...targets.children].forEach((button,j) => button.setAttribute('aria-pressed',i===j));
        }
        let d = '', lastX = 0, firstX = 0, lastY = 0;
        function finishCurve() {
            if (!d) return;
            if (style.value==='Area') {
                draw('path',{d:d+' L'+lastX+' 250 L'+firstX+' 250 Z',fill:'var(--adm-accent)',opacity:0.14});
            }
            draw('path',{d,stroke:'var(--adm-accent)','stroke-width':2.5,fill:'none'});
            d = '';
        }
        nums.forEach((value,i) => {
            const x = step*(i+.5);
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('aria-label', dates[i]+' · '+values[i]);
            button.onfocus = button.onclick = button.onpointerenter = () => inspect(i);
            button.onkeydown = event => {
                if (event.key === 'ArrowLeft') button.previousElementSibling?.focus();
                if (event.key === 'ArrowRight') button.nextElementSibling?.focus();
            };
            targets.append(button);
            const stride = Math.ceil((rows.length-1)/(small.matches ? 2 : 6));
            if (i === rows.length-1 || (i%stride===0 && i<=rows.length-1-stride)) {
                const label = document.createElement('span');
                label.textContent = dates[i];
                button.append(label);
            }
            if (!Number.isFinite(value)) { finishCurve(); return; }
            const y = 250*(1-value/ceiling);
            button.style.setProperty('--value', y/2.5+'%');
            button.dataset.point = '';
            if (style.value === 'Bars') {
                draw('rect',{x:x-step*.32,y,width:step*.64,height:250-y,rx:4,fill:'var(--adm-accent)'});
            } else {
                const mid = x - step/2;
                if (!d) firstX=x;
                d += !d ? 'M'+x+' '+y+' ' : style.value==='Area'
                    ? 'C'+mid+' '+lastY+' '+mid+' '+y+' '+x+' '+y+' '
                    : 'L'+x+' '+y+' ';
                lastX = x;
                lastY = y;
                draw('circle',{cx:x,cy:y,r:3,fill:'var(--adm-accent)'});
            }
        });
        finishCurve();
        inspect(selected);
    }
    metrics.forEach(button=>button.onclick=()=>{key=button.dataset.metric;render()});
    style.onchange = () => {
        try { localStorage.setItem('desk:chart',style.value); } catch {}
        render();
    };
    small.addEventListener('change',render);
    render();

    const expand = root.querySelector('[data-expand]');
    const graph = root.querySelector('[data-graph]');
    const modal = document.createElement('dialog');
    modal.className = 'expanded-graph insights';
    modal.setAttribute('aria-label','Daily activity');
    graph.after(modal);
    expand.hidden = false;
    expand.onclick = () => {
        if (modal.open) { modal.close(); return; }
        modal.append(graph);
        expand.textContent = 'Close view';
        modal.showModal();
        expand.focus();
    };
    modal.onclose = () => {
        modal.before(graph);
        expand.textContent = 'Full view';
        expand.focus({preventScroll:true});
    };
    const pulse = document.querySelector('[data-pulse]');
    let pending = false;
    async function refresh() {
        if (pending || document.hidden) return;
        pending = true;
        try {
            const res = await fetch(pulse.dataset.pulse, {cache:'no-store'});
            const data = await res.json();
            if (!res.ok || !Number.isInteger(data.recent)) throw Error();
            pulse.textContent = data.recent;
        } catch { pulse.textContent = '—'; }
        finally { pending = false; }
    }
    document.addEventListener('visibilitychange',refresh);
    setInterval(refresh,60000);
})();
