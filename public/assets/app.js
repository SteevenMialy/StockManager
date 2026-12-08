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

    const fillCredentials = function () {
        const option = selector.options[selector.selectedIndex];
        email.value = option.dataset.email || '';
        password.value = option.dataset.password || '';
    };

    selector.addEventListener('change', fillCredentials);
    fillCredentials();
});
