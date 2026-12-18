/**
 * Confirm dialog of the account form on the profile page (issue #14).
 * Before the form is sent, the dialog lists each changed field (old → new, the old value comes from
 * data-original) and asks for the current password, which the script moves into the dialog.
 * When the server sends back a wrong current password, the dialog opens again at once with the error.
 * Without this script the current password is a plain field of the form, and the form is sent directly.
 */

const form = document.querySelector('[data-confirm-changes]');

if (form) {
    const dialog = form.querySelector('[data-confirm-dialog]');
    const list = dialog.querySelector('[data-confirm-list]');
    const rowTemplate = dialog.querySelector('[data-confirm-row]');
    const unchangedText = dialog.querySelector('[data-confirm-unchanged]');
    const confirmButton = dialog.querySelector('[data-confirm-submit]');
    const cancelButton = dialog.querySelector('[data-confirm-cancel]');
    const passwordField = form.querySelector('[data-confirm-password]');
    const passwordInput = passwordField.querySelector('input');
    const fields = Array.from(form.querySelectorAll('[data-original]'));

    dialog.querySelector('[data-confirm-password-slot]').append(passwordField);

    /**
     * Get the value the server will save: trimmed, and in lower case for the email (Fortify lowercases it).
     */
    const savedValueOf = (field) => {
        const value = field.value.trim();

        return field.type === 'email' ? value.toLowerCase() : value;
    };

    /**
     * Build the "label: old → new" row of a changed field. textContent keeps typed HTML as plain text.
     */
    const rowOf = (field) => {
        const row = rowTemplate.content.firstElementChild.cloneNode(true);

        row.querySelector('[data-confirm-label]').textContent = field.dataset.label;
        row.querySelector('[data-confirm-old]').textContent = field.dataset.original;
        row.querySelector('[data-confirm-new]').textContent = savedValueOf(field);

        return row;
    };

    /**
     * Fill the dialog with the changed fields and open it. With no change there is nothing to confirm:
     * the dialog says so and only keeps its Cancel button.
     */
    const openDialog = () => {
        const changedFields = fields.filter((field) => savedValueOf(field) !== field.dataset.original);
        const hasChanges = changedFields.length > 0;

        list.replaceChildren(...changedFields.map(rowOf));
        list.hidden = !hasChanges;
        unchangedText.hidden = hasChanges;
        passwordField.hidden = !hasChanges;
        confirmButton.hidden = !hasChanges;

        dialog.showModal();
        (hasChanges ? passwordInput : cancelButton).focus();
    };

    /**
     * The form is only sent from the open dialog. Any other submit (the Save button, Enter in a field)
     * opens the dialog first.
     */
    form.addEventListener('submit', (event) => {
        if (!dialog.open) {
            event.preventDefault();
            openDialog();
        }
    });

    cancelButton.addEventListener('click', () => dialog.close());

    if (passwordInput.getAttribute('aria-invalid') === 'true') {
        openDialog();
    }
}
