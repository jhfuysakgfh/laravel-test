const toggle = document.querySelector('.portal-nav-toggle');
const navigation = document.getElementById(toggle.getAttribute('aria-controls'));

toggle.hidden = false;

toggle.addEventListener('click', () => {
    const expanded = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!expanded));
});

navigation.parentElement.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle.offsetWidth && toggle.getAttribute('aria-expanded') === 'true') {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    }
});
