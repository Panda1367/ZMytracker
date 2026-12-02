for (const editor of document.querySelectorAll('[data-custom-fields]')) {
    const list = editor.querySelector('[data-field-list]');
    const template = editor.querySelector('[data-field-template]');
    let next = 0;

    function syncOptions(row) {
        const options = row.querySelector('[data-field-options]');
        const enabled = row.querySelector('[data-field-type]').value === 'select';
        options.hidden = !enabled;
        options.querySelector('textarea').required = enabled;
    }

    list.querySelectorAll('[data-field-row]').forEach(syncOptions);
    list.addEventListener('change', (event) => {
        if (event.target.matches('[data-field-type]')) syncOptions(event.target.closest('[data-field-row]'));
    });
    list.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-field]')) {
            event.target.closest('[data-field-row]').remove();
            editor.querySelector('[data-add-field]').focus();
        }
    });
    editor.querySelector('[data-add-field]').addEventListener('click', () => {
        let key;
        do { key = `new_${next++}`; } while (document.getElementById(`fields-${key}-label`));
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__slot__', key));
        syncOptions(list.lastElementChild);
        list.lastElementChild.querySelector('input[type="text"]').focus();
    });
}

