document.querySelectorAll('[data-password-toggle]').forEach(button => {
    const field = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;

    button.addEventListener('click', () => {
        const reveal = field.type === 'password';
        field.type = reveal ? 'text' : 'password';
        button.textContent = reveal ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(reveal));
    });
});

const signupForm = document.getElementById('signup-form');
if (signupForm) {
    const signInLink = document.getElementById('signup-signin');

    signupForm.querySelectorAll('[name="role"]').forEach(option => {
        option.addEventListener('change', () => {
            signInLink.href = option.dataset.login;
        });
    });
}

const sendCode = document.getElementById('send-code');
if (signupForm && sendCode) {
    sendCode.hidden = false;
    const email = signupForm.elements.email;
    const status = document.getElementById('code-status');
    const code = document.getElementById('signup-code');

    email.addEventListener('input', () => {
        code.value = '';
        status.textContent = 'Send a code to this email address.';
    });

    sendCode.addEventListener('click', async event => {
        event.preventDefault();
        if (!email.value.trim() || !email.checkValidity()) {
            status.textContent = 'Enter a valid email address first.';
            email.focus();
            return;
        }

        const recipient = email.value;
        sendCode.disabled = true;
        status.textContent = 'Sending code...';
        try {
            const response = await fetch(sendCode.dataset.url, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams({ email: recipient, _token: signupForm.elements._token.value }),
            });
            const data = await response.json();
            if (recipient !== email.value) return;
            if (response.ok) {
                status.textContent = data.message;
                sendCode.textContent = 'Resend code';
                code.value = '';
                code.focus();
            } else {
                status.textContent = data.errors?.email?.[0] || 'Unable to send a code. Please try again later.';
            }
        } catch {
            status.textContent = 'Unable to send a code. Please try again later.';
        } finally {
            sendCode.disabled = false;
        }
    });
}
