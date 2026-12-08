document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const selector = document.querySelector('[data-demo-account]');
    const email = document.querySelector('#email');
    const password = document.querySelector('#password');
    if (!selector || !email || !password) {
        return;
    }

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Ne pas utiliser un compte de démonstration';
    selector.prepend(defaultOption);
    selector.selectedIndex = 0;

    const fillCredentials = function () {
        const option = selector.options[selector.selectedIndex];
        if (!option.value) {
            return;
        }
        email.value = option.dataset.email || '';
        password.value = option.dataset.password || '';
    };

    selector.addEventListener('change', fillCredentials);
});
