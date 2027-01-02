(() => {
    const panel = document.querySelector('#mxc-legacy-import');
    if (!panel) {
        return;
    }

    const button = panel.querySelector('button');
    const progress = panel.querySelector('[role="status"]');
    const category = panel.querySelector('#mxc-legacy-category');
    const newCategory = panel.querySelector('#mxc-legacy-new-category');
    const categoryName = panel.querySelector('#mxc-legacy-category-name');
    const preview = document.querySelector('#mxc-legacy-preview');
    const rows = [...panel.querySelectorAll('tbody tr')];
    const labels = window.mxcLegacyLabels;
    const english = panel.dataset.mode === 'english';
    const format = (template, first, second) => template.replace('%1$d', first).replace('%2$d', second);

    function updateControls() {
        const creatingCategory = category?.value === 'new';
        if (newCategory) {
            newCategory.hidden = !creatingCategory;
        }
        const missingCategory = !english && (!category.value || (creatingCategory && !categoryName.value.trim()));
        button.disabled = missingCategory || !panel.querySelector('input:checked');
    }

    async function importRow(row, group, groupName) {
        const data = new FormData();
        data.set('action', 'mxc_import_legacy_row');
        data.set('_ajax_nonce', panel.dataset.nonce);
        data.set('mode', panel.dataset.mode);
        data.set('link', row.dataset.link);
        data.set('title', row.dataset.title);
        data.set('image', row.dataset.image);
        data.set('category', group);
        data.set('category_name', groupName);
        const file = row.querySelector('input[type="file"]')?.files[0];
        if (file) {
            data.set('mxc_image', file);
        }

        const response = await fetch(window.ajaxurl, { method: 'POST', body: data });
        const result = await response.json();
        if (!result.success) {
            throw new Error(result.data?.message || labels.failed);
        }
        return result.data;
    }

    panel.addEventListener('change', updateControls);
    categoryName?.addEventListener('input', updateControls);
    updateControls();
    button.addEventListener('click', async () => {
        const selected = rows.filter(row => row.querySelector('input[type="checkbox"]').checked);
        const group = category?.value || '';
        const groupName = group === 'new' ? categoryName.value.trim() : '';
        const controls = [...panel.querySelectorAll('input, select'), ...preview.querySelectorAll('input[type="file"], button')];
        button.disabled = true;
        controls.forEach(control => { control.disabled = true; });
        let issues = 0;
        for (const [index, row] of selected.entries()) {
            progress.textContent = format(labels.running, index + 1, selected.length);
            const cell = row.querySelector('.mxc-legacy-result');
            try {
                const result = await importRow(row, group, groupName);
                const message = labels[result.status];
                cell.textContent = '';
                if (result.edit) {
                    const link = document.createElement('a');
                    link.href = result.edit;
                    link.textContent = message;
                    cell.append(link);
                } else {
                    cell.textContent = message;
                }
                if (result.status === 'missing') {
                    issues++;
                    cell.append(document.createElement('br'), result.message);
                } else {
                    row.querySelector('input[type="checkbox"]').checked = false;
                }
            } catch (error) {
                issues++;
                cell.textContent = error instanceof SyntaxError ? labels.failed : error.message;
            }
        }
        progress.textContent = format(labels.done, selected.length, issues);
        controls.forEach(control => { control.disabled = false; });
        updateControls();
    });
})();
