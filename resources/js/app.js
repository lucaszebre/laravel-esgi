// "+ Add an ingredient" on the recipe form: clone the <template> row with a new index.
document.querySelectorAll('[data-add-row]').forEach((button) => {
    const fieldset = button.closest('fieldset');
    const rows = fieldset.querySelector('[data-rows]');
    const template = fieldset.querySelector('[data-row-template]');
    // Row keys can have gaps after a validation error, so continue from the server's next free index.
    let index = Number(rows.dataset.nextIndex ?? rows.children.length);

    button.addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index++));
        rows.lastElementChild.querySelector('input')?.focus();
    });
});

// Ask for confirmation before submitting forms marked with data-confirm (e.g. delete).
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});
