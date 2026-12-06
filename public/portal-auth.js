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
    const illustration = document.getElementById('signup-illustration');

    signupForm.querySelectorAll('[name="role"]').forEach(option => {
        option.addEventListener('change', () => {
            signInLink.href = option.dataset.login;
            illustration.src = option.dataset.illustration;
        });
    });
}
