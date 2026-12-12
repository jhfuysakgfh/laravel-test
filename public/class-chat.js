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
            attachment.textContent = 'Download attachment';
            bubble.append(attachment);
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
        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.status === 201) {
                form.reset();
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
