document.querySelectorAll('[data-breakdown]').forEach(card => {
    const controls = card.querySelectorAll('button[data-mode]');
    controls.forEach(button => button.addEventListener('click', () => {
        card.dataset.mode = button.dataset.mode;
        controls.forEach(control => control.setAttribute('aria-pressed',String(control===button)));
    }));
});
