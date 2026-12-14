const sendingLabel = document.currentScript?.dataset.sending || 'Envoi en cours…';

// Double envoi et retour visuel : le bouton est désactivé et affiche « Envoi en cours… ».
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement) {
        const submitButton = form.querySelector('[type="submit"]');
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.dataset.label = submitButton.textContent;
            submitButton.textContent = sendingLabel;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.disabled = true;
        }
    }
});

// Bouton « retour » : la page peut revenir depuis le cache du navigateur avec le bouton encore bloqué.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type="submit"][aria-busy="true"]').forEach((button) => {
        if (button.dataset.label) {
            button.textContent = button.dataset.label;
        }
        button.removeAttribute('aria-busy');
        button.disabled = false;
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
