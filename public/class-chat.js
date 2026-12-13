const room = document.querySelector('.class-chat-room');
if (room) {
    const history = document.getElementById('class-chat-history');
    const messages = document.getElementById('class-chat-messages');
    const empty = document.getElementById('class-chat-empty');
    const form = document.getElementById('class-chat-compose');
    const input = document.getElementById('class-chat-message');
    const status = document.getElementById('class-chat-status');
    const send = form.querySelector('button[type="submit"]');
    let cursor = messages.dataset.lastId;
    let checking = false;
    let accessLost = false;

    function displayStatus(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    const files = [...form.querySelectorAll('input[type=file]')];
    const preview = document.getElementById('chat-preview');
    const thumbnail = preview.querySelector('img');
    const remove = preview.querySelector('button');
    function clearPreview() {
        if (thumbnail.src) URL.revokeObjectURL(thumbnail.src);
        thumbnail.removeAttribute('src');
        thumbnail.hidden = true;
        preview.hidden = true;
    }

    files.forEach(field => field.addEventListener('change', () => {
        clearPreview();
        displayStatus('');
        const file = field.files[0];
        if (!file) return;
        files.forEach(other => { if (other !== field) other.value = ''; });
        if (field.name === 'image') {
            if (file.type && !['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                field.value = '';
                displayStatus('Choose a JPG, PNG or WebP image.');
                return;
            }
            thumbnail.src = URL.createObjectURL(file);
            thumbnail.hidden = false;
        }
        preview.querySelector('span').textContent = file.name;
        preview.hidden = false;
    }));
    remove.addEventListener('click', () => {
        files.forEach(field => { field.value = ''; });
        clearPreview();
        displayStatus('');
        input.focus();
    });
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 2 + 'px';
    });

    const viewer = document.getElementById('chat-viewer');
    messages.addEventListener('click', event => {
        const link = event.target.closest('.chat-photo-link');
        if (!link || !viewer?.showModal || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        viewer.querySelector('img').src = link.querySelector('img').src;
        viewer.querySelector('a').href = link.href;
        viewer.showModal();
    });
    viewer.addEventListener('close', () => viewer.querySelector('img').removeAttribute('src'));

    // Keep the latest bubble visible as photos load unless the reader scrolls up.
    let followLatest = !!room.dataset.chatUpdates;
    history.addEventListener('scroll', () => {
        followLatest = history.scrollHeight - history.scrollTop - history.clientHeight < 40;
    });
    new ResizeObserver(() => {
        if (followLatest) history.scrollTop = history.scrollHeight;
    }).observe(messages);

    function appendMessage(message) {
        const bubble = document.createElement('article');
        bubble.className = message.mine ? 'class-chat-message class-chat-message-own' : 'class-chat-message';
        const author = document.createElement('strong');
        author.textContent = (message.mine ? 'You' : message.author) + (message.isTeacher ? ' · Teacher' : '');
        bubble.append(author);
        if (message.body !== '') {
            const body = document.createElement('p');
            body.textContent = message.body;
            bubble.append(body);
        }
        if (message.attachmentUrl) {
            const attachment = document.createElement('a');
            attachment.href = message.attachmentUrl;
            if (message.isImage) {
                const image = document.createElement('img');
                image.className = 'chat-photo';
                image.alt = 'Shared class image';
                image.src = message.attachmentUrl + '?preview=1';
                attachment.className = 'chat-photo-link';
                attachment.setAttribute('aria-label', 'Open shared image');
                attachment.append(image);
                author.after(attachment);
            } else {
                attachment.textContent = 'Download attachment';
                bubble.append(attachment);
            }
        }
        const time = document.createElement('time');
        time.dateTime = message.timestamp;
        time.textContent = message.time;
        bubble.append(time);
        messages.append(bubble);
        cursor = message.id;
    }

    async function refresh() {
        if (!room.dataset.chatUpdates || checking || accessLost || document.hidden) return;
        checking = true;
        try {
            const url = new URL(room.dataset.chatUpdates, window.location.href);
            url.searchParams.set('after', cursor);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (response.redirected || [401, 403, 404].includes(response.status)) {
                accessLost = true;
                send.disabled = true;
                displayStatus('This chat is unavailable. Check your subscription or sign in again.');
                return;
            }
            if (!response.ok) return;
            const data = await response.json();
            const nearBottom = history.scrollHeight - history.scrollTop - history.clientHeight < 80;
            data.messages.forEach(appendMessage);
            if (data.messages.length) empty.hidden = true;
            if (nearBottom) history.scrollTop = history.scrollHeight;
        } catch {
            // Keep the current history and try again on the next refresh.
        } finally {
            checking = false;
        }
    }

    form.addEventListener('submit', async event => {
        if (!room.dataset.chatUpdates) return;
        event.preventDefault();
        if (send.disabled) return;
        send.disabled = true;
        displayStatus('');
        const body = new FormData(form);
        if (files.some(field => field.files.length)) displayStatus('Sending attachment...');
        files.forEach(field => { field.disabled = true; });
        remove.disabled = true;
        input.readOnly = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.status === 201) {
                form.reset();
                clearPreview();
                displayStatus('');
                input.style.height = '';
                input.value = '';
                history.scrollTop = history.scrollHeight;
                await refresh();
            } else if (response.status === 422) {
                const errors = await response.json();
                displayStatus(errors.errors?.image?.[0] ?? errors.errors?.document?.[0] ?? errors.errors?.message?.[0] ?? 'Check your message and try again.');
            } else if (response.status === 429) {
                displayStatus('You’re sending messages too quickly. Try again in a moment.');
            } else {
                displayStatus('Message could not be sent. Check your access and try again.');
            }
        } catch {
            displayStatus('The connection was interrupted. Check the chat before sending again.');
        } finally {
            files.forEach(field => { field.disabled = accessLost; });
            remove.disabled = false;
            input.readOnly = false;
            send.disabled = accessLost;
        }
    });

    if (room.dataset.chatUpdates) {
        history.scrollTop = history.scrollHeight;
        window.setInterval(refresh, 5000);
        document.addEventListener('visibilitychange', refresh);
    }
}
