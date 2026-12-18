/**
 * Lists the files chosen in the photos input of the apartment form,
 * with a preview, the file name and its size, before the form is sent.
 * A click on a file removes it from the selection: the input gets a new FileList without it.
 * The form still works without this script: the browser then only shows "3 files".
 */

const input = document.querySelector('#photos');
const list = document.querySelector('#photos-list');
const itemTemplate = document.querySelector('#photos-item-template');

if (input && list && itemTemplate) {
    const items = list.querySelector('[data-photos-items]');
    const count = list.querySelector('[data-photos-count]');
    let previewUrls = [];

    input.addEventListener('change', () => render());

    items.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-photo-remove]');

        if (!removeButton) {
            return;
        }

        const buttons = Array.from(items.querySelectorAll('[data-photo-remove]'));
        removeFile(buttons.indexOf(removeButton));
    });

    /**
     * Remove the file at this position from the input, then show the list again.
     * The focus moves to the next file (or the previous one, or the input when the list is empty),
     * so a keyboard user does not lose their place.
     */
    function removeFile(index) {
        const remainingFiles = new DataTransfer();

        Array.from(input.files)
            .filter((file, position) => position !== index)
            .forEach((file) => remainingFiles.items.add(file));

        input.files = remainingFiles.files;
        render();

        const buttons = items.querySelectorAll('[data-photo-remove]');
        const nextButton = buttons[Math.min(index, buttons.length - 1)];
        (nextButton ?? input).focus();
    }

    /**
     * Show one list item per file of the input.
     */
    function render() {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];

        const files = Array.from(input.files);
        items.replaceChildren(...files.map((file) => createItem(file)));
        count.textContent = String(files.length);
        list.hidden = files.length === 0;
    }

    /**
     * Build one list item from the template. Text goes through textContent and attributes,
     * so a file name can never inject HTML.
     */
    function createItem(file) {
        const item = itemTemplate.content.firstElementChild.cloneNode(true);
        const previewUrl = URL.createObjectURL(file);
        previewUrls.push(previewUrl);

        item.querySelector('[data-photo-preview]').src = previewUrl;
        item.querySelector('[data-photo-name]').textContent = file.name;
        item.querySelector('[data-photo-size]').textContent = formatSize(file.size);
        const removeButton = item.querySelector('[data-photo-remove]');
        // The label comes from lang/en/apartments.php ("Remove :name") through data-remove-label.
        removeButton.setAttribute('aria-label', removeButton.dataset.removeLabel.replace(':name', file.name));

        return item;
    }
}

/**
 * Format a size in bytes like "850 KB" or "1.2 MB".
 */
function formatSize(bytes) {
    const kilobytes = bytes / 1024;

    if (kilobytes < 1024) {
        return `${Math.max(1, Math.round(kilobytes))} KB`;
    }

    return `${(kilobytes / 1024).toFixed(1)} MB`;
}
