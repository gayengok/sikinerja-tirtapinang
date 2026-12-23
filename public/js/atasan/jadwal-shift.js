(() => {
    const addDialog = document.getElementById('addScheduleDialog');
    const cellDialog = document.getElementById('cellDialog');
    const replacementDialog = document.getElementById('replacementDialog');
    const replacementForm = document.getElementById('replacementForm');
    const replacementDate = replacementForm instanceof HTMLFormElement
        ? replacementForm.querySelector('[name="tanggal"]')
        : null;
    const replacementShift = replacementForm instanceof HTMLFormElement
        ? replacementForm.querySelector('[name="shift_digantikan"]')
        : null;
    const replacementHint = document.getElementById('replacementShiftHint');
    const replacementSubmit = replacementForm instanceof HTMLFormElement
        ? replacementForm.querySelector('#replacementSubmit')
        : null;
    const replacementReason = replacementForm instanceof HTMLFormElement
        ? replacementForm.querySelector('#replacementReason')
        : null;
    const replacementTitle = document.getElementById('replacementDialogTitle');
    let replacementShiftMap = {};
    let existingReplacements = {};
    let replacementOperatorChanged = false;

    const updateReplacementShift = () => {
        if (
            !(replacementDate instanceof HTMLInputElement)
            || !(replacementShift instanceof HTMLSelectElement)
            || !(replacementHint instanceof HTMLElement)
            || !(replacementSubmit instanceof HTMLButtonElement)
            || !(replacementReason instanceof HTMLTextAreaElement)
        ) {
            return;
        }

        const mapped = replacementShiftMap[replacementDate.value];
        const codes = Array.isArray(mapped) ? mapped : (mapped ? [mapped] : []);
        const validCodes = codes.filter((code) => ['I', 'II', 'III'].includes(code));
        Array.from(replacementShift.options).forEach((option) => {
            option.disabled = option.value !== '' && !validCodes.includes(option.value);
        });
        if (!validCodes.includes(replacementShift.value)) {
            replacementShift.value = validCodes[0] || '';
        }
        const code = replacementShift.value;
        const validShift = validCodes.includes(code);
        const existing = validShift
            ? existingReplacements[`${replacementDate.value}|${code}`]
            : null;
        replacementShift.value = validShift ? code : '';
        replacementShift.disabled = validCodes.length === 0;
        replacementSubmit.disabled = !validShift;
        replacementReason.value = existing?.alasan || '';
        replacementHint.textContent = existing
            ? `Pergantian sudah tercatat. Ubah operator atau alasan, lalu perbarui.`
            : validShift
                ? `Shift asli pada tanggal ini: ${code}.`
                : 'Tanggal ini tidak memiliki shift kerja pada jadwal asli operator.';
        if (replacementSubmit instanceof HTMLButtonElement) {
            replacementSubmit.textContent = existing ? 'Perbarui Pergantian' : 'Simpan Pergantian';
        }
        if (replacementTitle instanceof HTMLElement) {
            replacementTitle.textContent = existing ? 'Perbarui Operator Pengganti' : 'Catat Operator Pengganti';
        }

        const operatorSelect = replacementForm instanceof HTMLFormElement
            ? replacementForm.querySelector('[name="operator_pengganti_id"]')
            : null;
        if (operatorSelect instanceof HTMLSelectElement && !replacementOperatorChanged) {
            operatorSelect.value = existing?.operator_id || '';
        }
    };

    if (replacementDate instanceof HTMLInputElement) {
        replacementDate.addEventListener('change', updateReplacementShift);
    }

    if (replacementForm instanceof HTMLFormElement) {
        const operatorSelect = replacementForm.querySelector('[name="operator_pengganti_id"]');
        if (operatorSelect instanceof HTMLSelectElement) {
            operatorSelect.addEventListener('change', () => {
                replacementOperatorChanged = true;
            });
        }
    }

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
            const codeTwo = document.getElementById('cellCodeTwo');
            const secondShiftField = document.getElementById('secondShiftField');
            const note = document.getElementById('cellNote');

            if (
                form instanceof HTMLFormElement
                && operator instanceof HTMLElement
                && date instanceof HTMLInputElement
                && dateLabel instanceof HTMLElement
                && code instanceof HTMLSelectElement
                && codeTwo instanceof HTMLSelectElement
                && secondShiftField instanceof HTMLElement
                && note instanceof HTMLTextAreaElement
            ) {
                form.action = cellButton.dataset.action || '';
                operator.textContent = cellButton.dataset.operator || 'Operator';
                date.value = cellButton.dataset.date || '';
                dateLabel.textContent = cellButton.dataset.dateLabel || '';
                code.value = cellButton.dataset.code || 'L';
                codeTwo.value = cellButton.dataset.codeTwo || '';
                const selectedDate = new Date(`${date.value}T00:00:00`);
                const endOfMonth = new Date(selectedDate.getFullYear(), selectedDate.getMonth() + 1, 0);
                const isClosingDay = selectedDate.getDate() === endOfMonth.getDate();
                secondShiftField.hidden = !isClosingDay;
                if (!isClosingDay) codeTwo.value = '';
                note.value = cellButton.dataset.note || '';
                cellDialog.showModal();
            }
            return;
        }

        const replacementButton = target.closest('[data-open-replacement]');
        if (replacementButton && replacementDialog instanceof HTMLDialogElement) {
            const operator = document.getElementById('replacementOriginal');
            const replacementSelect = replacementForm instanceof HTMLFormElement
                ? replacementForm.querySelector('[name="operator_pengganti_id"]')
                : null;

            if (
                replacementForm instanceof HTMLFormElement
                && operator instanceof HTMLElement
                && replacementSelect instanceof HTMLSelectElement
            ) {
                replacementForm.action = replacementButton.dataset.action || '';
                operator.textContent = replacementButton.dataset.operator || 'Operator';
                Array.from(replacementSelect.options).forEach((option) => {
                    option.disabled = option.value === replacementButton.dataset.operatorId;
                });
                replacementOperatorChanged = false;
                replacementSelect.value = '';
                replacementShiftMap = JSON.parse(replacementButton.dataset.shiftMap || '{}');
                existingReplacements = JSON.parse(replacementButton.dataset.replacementMap || '{}');
                if (replacementDate instanceof HTMLInputElement) {
                    replacementDate.value = '';
                }
                if (replacementReason instanceof HTMLTextAreaElement) {
                    replacementReason.value = '';
                }
                if (replacementSubmit instanceof HTMLButtonElement) {
                    replacementSubmit.textContent = 'Simpan Pergantian';
                }
                if (replacementTitle instanceof HTMLElement) {
                    replacementTitle.textContent = 'Catat Operator Pengganti';
                }
                updateReplacementShift();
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
