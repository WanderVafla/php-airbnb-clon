/**
 * Lists the files chosen in the photos input of the apartment form,
 * with a preview, the file name and its size, before the form is sent.
 * The form still works without this script: the browser then only shows "3 files".
 */

const input = document.querySelector('#photos');
const list = document.querySelector('#photos-list');
const itemTemplate = document.querySelector('#photos-item-template');

if (input && list && itemTemplate) {
    const items = list.querySelector('[data-photos-items]');
    const count = list.querySelector('[data-photos-count]');
    let previewUrls = [];

    input.addEventListener('change', () => {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];

        const files = Array.from(input.files);
        items.replaceChildren(...files.map((file) => createItem(file)));
        count.textContent = String(files.length);
        list.hidden = files.length === 0;
    });

    /**
     * Build one list item from the template. Text goes through textContent,
     * so a file name can never inject HTML.
     */
    function createItem(file) {
        const item = itemTemplate.content.firstElementChild.cloneNode(true);
        const previewUrl = URL.createObjectURL(file);
        previewUrls.push(previewUrl);

        item.querySelector('[data-photo-preview]').src = previewUrl;
        item.querySelector('[data-photo-name]').textContent = file.name;
        item.querySelector('[data-photo-size]').textContent = formatSize(file.size);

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
