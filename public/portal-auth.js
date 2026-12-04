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
    const classField = document.getElementById('signup-class');
    const subjectField = document.getElementById('signup-class-subject');
    const [placeholder, ...subjects] = Array.from(subjectField.options);

    function updateSubjects() {
        const selected = subjectField.value;
        const available = subjects.filter(subject => subject.dataset.classId === classField.value);
        placeholder.textContent = classField.value ? 'Select a subject' : 'Select a class first';
        available.forEach(subject => { subject.textContent = subject.dataset.subject; });
        subjectField.replaceChildren(placeholder, ...available);
        subjectField.value = available.some(subject => subject.value === selected) ? selected : '';
    }

    classField.addEventListener('change', updateSubjects);
    updateSubjects();

    signupForm.querySelectorAll('[name="role"]').forEach(option => {
        option.addEventListener('change', () => {
            signInLink.href = option.dataset.login;
        });
    });
}
