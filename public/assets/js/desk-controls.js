document.querySelectorAll('[data-password-toggle]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    button.hidden = false;
    button.addEventListener('click', () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.textContent = reveal ? 'Hide' : 'Show';
        button.setAttribute('aria-label', button.textContent + ' password');
    });
});

// The desktop links and table headings supply the mobile labels.
document.querySelectorAll('.crm-filter-pills').forEach(group => {
    const links = Array.from(group.querySelectorAll('a.crm-filter-pill'));
    if (!links.length) return;
    const select = document.createElement('select');
    select.className = 'desk-filter-select form-control';
    select.setAttribute('aria-label', group.getAttribute('aria-label') || 'Filter this list');
    for (const link of links) {
        const option = new Option(link.textContent.trim().replace(/\s+/g, ' '), link.href);
        option.selected = link.classList.contains('active');
        select.add(option);
    }
    select.addEventListener('change', () => location.assign(select.value));
    group.before(select);
    group.classList.add('has-select');
});

document.querySelectorAll('table.data-table').forEach(table => {
    const headers = table.tHead?.rows[0]?.cells;
    if (!headers?.length) return;
    const labels = Array.from(headers, cell => cell.textContent.trim());
    for (const body of table.tBodies) {
        for (const row of body.rows) {
            if (row.cells.length !== labels.length) continue;
            Array.from(row.cells).forEach((cell, index) => { cell.dataset.label = labels[index]; });
        }
    }
    table.classList.add('desk-records');
});

document.querySelectorAll('[data-page-size]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
