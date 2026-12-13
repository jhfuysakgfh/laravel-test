const uploads = document.querySelector('.teacher-uploads');
for (const form of uploads.querySelectorAll('form')) {
    const kind = form.elements._upload_form.value;
    const panel = form.closest('section');
    const trigger = document.querySelector('.teacher-actions a[href="#' + kind + '-title"]');
    if (!trigger) continue;

    panel.id = kind + '-panel';
    trigger.setAttribute('aria-controls', panel.id);
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'upload-close';
    close.textContent = 'Close';
    panel.prepend(close);

    function showPanel(open) {
        panel.hidden = !open;
        trigger.setAttribute('aria-expanded', String(open));
    }

    function revealTarget() {
        if (panel.contains(document.querySelector(':target'))) {
            showPanel(true);
            panel.scrollIntoView({ block: 'start' });
        }
    }

    showPanel(uploads.dataset.activeUpload === kind || !!panel.querySelector('[aria-invalid="true"]'));
    revealTarget();
    window.addEventListener('hashchange', revealTarget);
    trigger.addEventListener('click', event => {
        event.preventDefault();
        showPanel(true);
        document.getElementById(kind + '-title').focus({ preventScroll: true });
        panel.scrollIntoView({ block: 'start' });
    });
    close.addEventListener('click', () => {
        showPanel(false);
        trigger.focus();
    });
}
