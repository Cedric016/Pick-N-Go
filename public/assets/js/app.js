document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement) {
        const submitButton = form.querySelector('[type="submit"]');
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
        }
    }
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
