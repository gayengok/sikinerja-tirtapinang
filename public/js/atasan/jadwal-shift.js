(() => {
    const addDialog = document.getElementById('addScheduleDialog');
    const cellDialog = document.getElementById('cellDialog');
    const replacementDialog = document.getElementById('replacementDialog');

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const addButton = target.closest('[data-open-add]');
        if (addButton && addDialog instanceof HTMLDialogElement) {
            addDialog.showModal();
            return;
        }

        const cellButton = target.closest('[data-edit-cell]');
        if (cellButton && cellDialog instanceof HTMLDialogElement) {
            const form = document.getElementById('cellForm');
            const operator = document.getElementById('cellOperator');
            const date = document.getElementById('cellDate');
            const dateLabel = document.getElementById('cellDateLabel');
            const code = document.getElementById('cellCode');
            const note = document.getElementById('cellNote');

            if (
                form instanceof HTMLFormElement
                && operator instanceof HTMLElement
                && date instanceof HTMLInputElement
                && dateLabel instanceof HTMLElement
                && code instanceof HTMLSelectElement
                && note instanceof HTMLTextAreaElement
            ) {
                form.action = cellButton.dataset.action || '';
                operator.textContent = cellButton.dataset.operator || 'Operator';
                date.value = cellButton.dataset.date || '';
                dateLabel.textContent = cellButton.dataset.dateLabel || '';
                code.value = cellButton.dataset.code || 'L';
                note.value = cellButton.dataset.note || '';
                cellDialog.showModal();
            }
            return;
        }

        const replacementButton = target.closest('[data-open-replacement]');
        if (replacementButton && replacementDialog instanceof HTMLDialogElement) {
            const form = document.getElementById('replacementForm');
            const operator = document.getElementById('replacementOriginal');
            const replacementSelect = form instanceof HTMLFormElement
                ? form.querySelector('[name="operator_pengganti_id"]')
                : null;

            if (
                form instanceof HTMLFormElement
                && operator instanceof HTMLElement
                && replacementSelect instanceof HTMLSelectElement
            ) {
                form.action = replacementButton.dataset.action || '';
                operator.textContent = replacementButton.dataset.operator || 'Operator';
                Array.from(replacementSelect.options).forEach((option) => {
                    option.disabled = option.value === replacementButton.dataset.operatorId;
                });
                replacementSelect.value = '';
                replacementDialog.showModal();
            }
            return;
        }

        const closeButton = target.closest('[data-close-dialog]');
        if (closeButton) {
            const dialog = closeButton.closest('dialog');
            if (dialog instanceof HTMLDialogElement) dialog.close();
        }
    });

    [addDialog, cellDialog, replacementDialog].forEach((dialog) => {
        if (!(dialog instanceof HTMLDialogElement)) return;
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    });
})();
