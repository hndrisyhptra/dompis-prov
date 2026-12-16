export function issueMessages(updates) {
    const escape = value => value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
    return {
        plain: updates.map(({ number, label, note }) => `${number} » *${label}*\n${note}`).join('\n\n'),
        html: updates.map(({ number, label, note }) =>
            `<p>${escape(number)} » <strong>${escape(label)}</strong><br>${escape(note).replaceAll('\n', '<br>')}</p>`
        ).join(''),
    };
}

export function setupPriorityIssueTools(root, clipboard = globalThis.navigator?.clipboard) {
    const panel = root.querySelector('[data-bulk-progress-tools]');
    if (!panel) return;
    const pageCopy = panel.querySelector('[data-copy-issue-page]');

    const selections = [...panel.querySelectorAll('[data-select-issue]')];
    const rows = [...panel.querySelectorAll('[data-issue-copy-row]')];
    const selectPage = panel.querySelector('[data-select-issue-page]');
    const save = panel.querySelector('[data-save-bulk-progress]');
    const count = panel.querySelector('[data-issue-selection-count]');
    const feedback = panel.querySelector('[data-issue-copy-status]');
    const fallback = panel.querySelector('[data-issue-copy-fallback]');
    const selected = () => selections.filter(input => input.checked);

    function refreshSelection() {
        const total = selected().length;
        if (selectPage) {
            selectPage.checked = total === selections.length && total > 0;
            selectPage.indeterminate = total > 0 && total < selections.length;
        }
        if (save) save.disabled = total === 0;
        if (count) count.textContent = total ? `· ${total} dipilih` : '';
        if (pageCopy) {
            pageCopy.textContent = total ? 'Salin pilihan' : 'Salin halaman';
            pageCopy.disabled = rows.length === 0;
        }
    }
    selectPage?.addEventListener('change', () => {
        selections.forEach(input => { input.checked = selectPage.checked; });
        refreshSelection();
    });
    selections.forEach(input => input.addEventListener('change', refreshSelection));
    refreshSelection();

    const category = panel.querySelector('#priority-progress-category');
    const resolution = panel.querySelector('[data-bulk-issue-resolution]');
    if (category && resolution) {
        const checkbox = resolution.querySelector('input');
        const refreshResolution = () => {
            const isIssue = category.selectedOptions[0]?.hasAttribute('data-issue-category') ?? false;
            resolution.hidden = isIssue;
            checkbox.disabled = isIssue;
            if (isIssue) checkbox.checked = false;
        };
        category.addEventListener('change', refreshResolution);
        refreshResolution();
    }

    if (!pageCopy) return;
    const field = fallback.querySelector('textarea');

    async function copy(source) {
        fallback.hidden = true;
        if (!source.length) {
            feedback.textContent = 'Pilihan ini belum memiliki catatan yang bisa disalin.';
            return;
        }
        const messages = issueMessages(source.map(row => ({
            number: row.querySelector('[data-issue-number]').textContent.trim(),
            label: row.querySelector('[data-issue-label]').textContent.trim(),
            note: row.querySelector('[data-issue-note]').textContent.trim().replace(/\r\n?/g, '\n'),
        })));
        try {
            if (clipboard?.write && typeof globalThis.ClipboardItem === 'function') {
                try {
                    await clipboard.write([new ClipboardItem({
                        'text/plain': new Blob([messages.plain], { type: 'text/plain' }),
                        'text/html': new Blob([messages.html], { type: 'text/html' }),
                    })]);
                } catch {
                    await clipboard.writeText(messages.plain);
                }
            } else {
                await clipboard.writeText(messages.plain);
            }
            feedback.textContent = `${source.length} pembaruan disalin. Tempel di grup Telegram atau WhatsApp.`;
        } catch {
            field.value = messages.plain;
            fallback.hidden = false;
            field.focus();
            field.select();
            feedback.textContent = 'Salin teks yang dipilih secara manual.';
        }
    }

    pageCopy.addEventListener('click', () => {
        const chosen = selected();
        return copy(chosen.length ? rows.filter(row => chosen.some(input => row.contains(input))) : rows);
    });
    rows.forEach(row => row.querySelector('[data-copy-issue]')?.addEventListener('click', () => copy([row])));
}
