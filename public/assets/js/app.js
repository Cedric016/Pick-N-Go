(() => {
const texts = document.currentScript?.dataset ?? {};
const sendingLabel = texts.sending || 'Envoi en cours…';
const SEND_TIMEOUT = 15000;
const networkStatus = document.querySelector('#network-status');
let failedForm = null;
let sent = false;

function setBusy(form, busy) {
    const button = form.querySelector('[type="submit"]');
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }
    if (busy) {
        button.dataset.label = button.textContent;
        button.textContent = sendingLabel;
        button.setAttribute('aria-busy', 'true');
    } else {
        button.textContent = button.dataset.label || button.textContent;
        button.removeAttribute('aria-busy');
    }
    button.disabled = busy;
}

// Échec d'envoi : message et bouton « Réessayer » en haut du formulaire. La saisie n'est pas touchée.
function showFailure(form, message) {
    clearFailure(form);
    const notice = document.createElement('div');
    notice.className = 'notice error-notice send-failure';
    notice.setAttribute('role', 'alert');
    const text = document.createElement('p');
    const title = document.createElement('strong');
    title.textContent = texts.error || 'Erreur :';
    text.append(title, ' ' + message);
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'button button-secondary';
    retry.textContent = texts.retry || 'Réessayer';
    retry.addEventListener('click', () => form.requestSubmit());
    notice.append(text, retry);
    form.prepend(notice);
    retry.focus();
    failedForm = form;
}

function clearFailure(form) {
    form.querySelector('.send-failure')?.remove();
    if (failedForm === form) {
        failedForm = null;
    }
}

// Envoi par fetch : sans réseau, le navigateur reste sur la page au lieu d'afficher sa page d'erreur.
async function sendForm(form) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), SEND_TIMEOUT);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new URLSearchParams(new FormData(form)),
            headers: { 'X-Requested-With': 'fetch' },
            signal: controller.signal,
        });

        if (response.status >= 500) {
            setBusy(form, false);
            showFailure(form, texts.serverError);
            return;
        }

        const target = response.headers.get('X-Redirect');
        const html = target === null ? await response.text() : '';
        clearFailure(form);

        if (target !== null) {
            sent = true;
            window.location.assign(target);
            return;
        }

        // Réponse sans redirection (accès refusé, élément introuvable) : son contenu remplace la page.
        const page = new DOMParser().parseFromString(html, 'text/html');
        const main = page.querySelector('main');
        if (main !== null) {
            document.title = page.title;
            document.querySelector('main')?.replaceWith(main);
            window.scrollTo(0, 0);
        } else {
            setBusy(form, false);
            showFailure(form, texts.serverError);
        }
    } catch {
        setBusy(form, false);
        showFailure(form, texts.networkError);
    } finally {
        clearTimeout(timer);
    }
}

// Le bouton est désactivé pendant l'envoi, pour éviter le double clic.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    // La déconnexion n'a pas de saisie à protéger : envoi normal.
    if (form.method === 'post' && !form.matches('.nav-logout')) {
        event.preventDefault();
        if (form.querySelector('[type="submit"][aria-busy="true"]') !== null) {
            return;
        }
        setBusy(form, true);
        sendForm(form);
        return;
    }
    setBusy(form, true);
});

// Détection en ligne / hors ligne. C'est une information : l'envoi reste possible, car le navigateur peut se tromper.
function showNetworkStatus(message, online) {
    if (networkStatus instanceof HTMLElement) {
        networkStatus.textContent = message;
        networkStatus.classList.toggle('success-notice', online);
        networkStatus.classList.toggle('error-notice', !online);
        networkStatus.hidden = false;
    }
}

window.addEventListener('offline', () => showNetworkStatus(texts.offline, false));
window.addEventListener('online', () => {
    showNetworkStatus(failedForm === null ? texts.online : texts.onlineRetry, true);
    setTimeout(() => {
        if (navigator.onLine && networkStatus instanceof HTMLElement) {
            networkStatus.hidden = true;
        }
    }, 8000);
});
if (!navigator.onLine) {
    showNetworkStatus(texts.offline, false);
}

// Quitter la page après un échec ferait perdre la saisie : le navigateur demande confirmation.
window.addEventListener('beforeunload', (event) => {
    if (failedForm !== null) {
        event.preventDefault();
    }
});

// Bouton « retour » : la page peut revenir depuis le cache du navigateur avec le bouton encore bloqué.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && sent) {
        // Le formulaire affiché a déjà été enregistré : on en demande un neuf.
        window.location.reload();
        return;
    }
    document.querySelectorAll('form').forEach((form) => {
        if (form.querySelector('button[type="submit"][aria-busy="true"]') !== null) {
            setBusy(form, false);
        }
    });
});

const orderLineList = document.querySelector('.order-line-list');
const addOrderLine = document.querySelector('#add-order-line');
const orderLineTemplate = document.querySelector('#order-line-template');
const orderFilterForm = document.querySelector('#order-filter-form');
const orderSearch = document.querySelector('#order-filter-form input[name="q"]');

if (orderLineList instanceof HTMLElement && addOrderLine instanceof HTMLButtonElement && orderLineTemplate instanceof HTMLTemplateElement) {
    addOrderLine.addEventListener('click', () => {
        orderLineList.append(orderLineTemplate.content.cloneNode(true));
    });

    orderLineList.addEventListener('click', (event) => {
        const button = event.target;
        if (button instanceof HTMLButtonElement && button.classList.contains('remove-order-line')) {
            const rows = orderLineList.querySelectorAll('.order-line-row');
            if (rows.length > 1) {
                button.closest('.order-line-row')?.remove();
            }
        }
    });
}

if (orderFilterForm instanceof HTMLFormElement && orderSearch instanceof HTMLInputElement) {
    let searchTimer;
    orderSearch.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => orderFilterForm.requestSubmit(), 500);
    });
}
})();
