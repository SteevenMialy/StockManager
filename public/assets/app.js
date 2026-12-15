document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

/*
 * Perte de connexion.
 *
 * 1. Un bandeau signale quand le navigateur passe hors ligne, et disparaît au
 *    retour du réseau.
 * 2. Les formulaires sensibles (attribut data-resilient : entrée, sortie,
 *    commande, changement de statut) sont envoyés avec fetch. Si le réseau
 *    coupe, la page n'est pas rechargée : la saisie reste dans le formulaire,
 *    un message l'explique et un bouton « Réessayer » renvoie exactement la
 *    même requête. Le champ caché idempotency_key ne change pas entre deux
 *    essais : si le premier envoi était déjà arrivé au serveur, celui-ci le
 *    reconnaît et ne l'enregistre pas une deuxième fois.
 */
(function () {
    const REQUEST_TIMEOUT_MS = 20000;
    let offlineBanner = null;

    function showOfflineBanner() {
        if (offlineBanner) {
            return;
        }
        offlineBanner = document.createElement('div');
        offlineBanner.className = 'alert alert-warning shadow position-fixed bottom-0 start-50 translate-middle-x mb-3 z-3 d-flex align-items-center gap-2';
        offlineBanner.setAttribute('role', 'status');
        offlineBanner.innerHTML = '<i class="bi bi-wifi-off" aria-hidden="true"></i>';
        offlineBanner.append(' Vous êtes hors ligne. Ce que vous saisissez est conservé, mais rien ne peut être envoyé avant le retour de la connexion.');
        document.body.append(offlineBanner);
    }

    function hideOfflineBanner() {
        if (offlineBanner) {
            offlineBanner.remove();
            offlineBanner = null;
        }
    }

    window.addEventListener('offline', showOfflineBanner);
    window.addEventListener('online', hideOfflineBanner);
    document.addEventListener('DOMContentLoaded', function () {
        if (!navigator.onLine) {
            showOfflineBanner();
        }
    });

    function setBusy(form, busy) {
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
            button.disabled = busy;
        });
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
    }

    function clearNetworkError(form) {
        const previous = form.querySelector('[data-network-error]');
        if (previous) {
            previous.remove();
        }
    }

    function showNetworkError(form, retry) {
        clearNetworkError(form);
        const box = document.createElement('div');
        box.className = 'alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2';
        box.setAttribute('role', 'alert');
        box.setAttribute('data-network-error', '');

        const text = document.createElement('span');
        text.innerHTML = '<i class="bi bi-wifi-off me-1" aria-hidden="true"></i>';
        text.append(navigator.onLine
            ? 'La connexion avec le serveur a été perdue. Votre saisie est conservée. Réessayez : si la demande était déjà arrivée, elle ne sera pas enregistrée deux fois.'
            : 'Vous êtes hors ligne : la demande n’a pas pu être envoyée. Votre saisie est conservée, réessayez quand la connexion revient.');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-light';
        button.innerHTML = '<i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Réessayer';
        button.addEventListener('click', retry);

        box.append(text, button);
        form.prepend(box);
        button.focus();
    }

    function send(form, body) {
        const controller = new AbortController();
        const timer = setTimeout(function () { controller.abort(); }, REQUEST_TIMEOUT_MS);
        setBusy(form, true);
        clearNetworkError(form);

        fetch(form.action, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            redirect: 'follow',
            signal: controller.signal
        }).then(function (response) {
            if (response.redirected) {
                // Cas normal : le serveur a enregistré et redirige vers la page suivante.
                window.location.assign(response.url);
                return;
            }
            // Erreurs de saisie ou refus : on laisse le navigateur faire un envoi
            // classique pour afficher la page du serveur. La clé d'idempotence est
            // la même, donc cet envoi ne peut pas créer de doublon.
            HTMLFormElement.prototype.submit.call(form);
        }).catch(function () {
            setBusy(form, false);
            showNetworkError(form, function () { send(form, body); });
        }).finally(function () {
            clearTimeout(timer);
        });
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('form[data-resilient]') || typeof window.fetch !== 'function') {
            return;
        }
        event.preventDefault();
        // FormData est figé ici : « Réessayer » renvoie exactement les mêmes valeurs et la même clé.
        send(form, new FormData(form));
    });
})();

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
