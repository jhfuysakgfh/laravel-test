const room = document.querySelector('.class-chat-room');
if (room) {
    const history = document.getElementById('class-chat-history');
    const messages = document.getElementById('class-chat-messages');
    const empty = document.getElementById('class-chat-empty');
    const form = document.getElementById('class-chat-compose');
    const input = document.getElementById('class-chat-message');
    const attachments = document.getElementById('class-chat-attachments');
    const attachmentInputs = Array.from(attachments.querySelectorAll('input[type="file"]'));
    const preview = document.getElementById('class-chat-file-preview');
    const filename = document.getElementById('class-chat-file-name');
    const remove = document.getElementById('class-chat-remove-file');
    const status = document.getElementById('class-chat-status');
    const send = form.querySelector('button[type="submit"]');
    let cursor = messages.dataset.lastId;
    let checking = false;
    let accessLost = false;

    function clearAttachment() {
        attachmentInputs.forEach(field => { field.value = ''; });
        filename.textContent = '';
        preview.hidden = true;
    }

    attachmentInputs.forEach(field => {
        field.addEventListener('change', () => {
            const file = field.files[0];
            if (!file) return;
            attachmentInputs.filter(other => other !== field).forEach(other => { other.value = ''; });
            filename.textContent = file.name;
            preview.hidden = false;
            attachments.open = false;
            input.focus();
        });
    });
    remove.addEventListener('click', () => {
        clearAttachment();
        attachments.querySelector('summary').focus();
    });
    document.addEventListener('click', event => {
        if (!attachments.contains(event.target)) attachments.open = false;
    });
    attachments.addEventListener('keydown', event => {
        if (event.key === 'Escape' && attachments.open) {
            attachments.open = false;
            attachments.querySelector('summary').focus();
        }
    });

    function displayStatus(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    function appendMessage(message) {
        const bubble = document.createElement('article');
        bubble.className = message.mine ? 'class-chat-message class-chat-message-own' : 'class-chat-message';
        const author = document.createElement('strong');
        author.textContent = (message.mine ? 'You' : message.author) + (message.isTeacher ? ' · Teacher' : '');
        bubble.append(author);
        if (message.image) {
            const link = document.createElement('a');
            link.className = 'class-chat-image';
            link.href = message.image;
            link.target = '_blank';
            link.rel = 'noopener';
            const image = document.createElement('img');
            image.src = message.image;
            image.alt = 'Image attached to this message';
            image.loading = 'lazy';
            link.append(image);
            bubble.append(link);
        }
        if (message.document) {
            const link = document.createElement('a');
            link.className = 'class-chat-document';
            link.href = message.document.url;
            const arrow = document.createElement('span');
            arrow.setAttribute('aria-hidden', 'true');
            arrow.textContent = '↓';
            const label = document.createElement('span');
            label.textContent = message.document.name;
            const action = document.createElement('small');
            action.textContent = 'Download document';
            label.append(action);
            link.append(arrow, label);
            bubble.append(link);
        }
        if (message.body !== '') {
            const body = document.createElement('p');
            body.textContent = message.body;
            bubble.append(body);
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
        input.readOnly = true;
        attachmentInputs.forEach(field => { field.disabled = true; });
        remove.disabled = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.status === 201) {
                input.value = '';
                clearAttachment();
                history.scrollTop = history.scrollHeight;
                await refresh();
            } else if (response.status === 422) {
                const errors = await response.json();
                displayStatus(errors.errors?.image?.[0] ?? errors.errors?.document?.[0] ?? errors.errors?.message?.[0] ?? 'Check your message and try again.');
            } else if (response.status === 413) {
                displayStatus('The server could not accept this file. Try a smaller attachment.');
            } else if (response.status === 429) {
                displayStatus('You’re sending messages too quickly. Try again in a moment.');
            } else {
                displayStatus('Message could not be sent. Check your access and try again.');
            }
        } catch {
            displayStatus('The connection was interrupted. Check the chat before sending again.');
        } finally {
            input.readOnly = false;
            attachmentInputs.forEach(field => { field.disabled = accessLost; });
            remove.disabled = accessLost;
            send.disabled = accessLost;
        }
    });

    if (room.dataset.chatUpdates) {
        history.scrollTop = history.scrollHeight;
        window.setInterval(refresh, 5000);
        document.addEventListener('visibilitychange', refresh);
    }
}
