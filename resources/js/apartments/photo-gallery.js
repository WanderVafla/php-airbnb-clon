/**
 * Photo gallery of the apartment details page: a click on a thumbnail, or on an arrow,
 * shows that photo as the main one. The arrows loop from the last photo to the first.
 * Without this script the arrows stay hidden and each thumbnail opens its photo.
 */

const gallery = document.querySelector('[data-photo-gallery]');
const thumbnails = gallery ? Array.from(gallery.querySelectorAll('[data-gallery-thumbnail]')) : [];

if (gallery && thumbnails.length > 1) {
    const mainPhoto = gallery.querySelector('[data-gallery-main]');
    const previousButton = gallery.querySelector('[data-gallery-previous]');
    const nextButton = gallery.querySelector('[data-gallery-next]');
    const counter = gallery.querySelector('[data-gallery-counter]');
    let currentIndex = 0;

    const show = (index) => {
        currentIndex = (index + thumbnails.length) % thumbnails.length;
        const thumbnail = thumbnails[currentIndex];
        const thumbnailPhoto = thumbnail.querySelector('img');

        mainPhoto.src = thumbnail.href;
        mainPhoto.alt = thumbnailPhoto.alt;
        counter.textContent = `${currentIndex + 1} / ${thumbnails.length}`;
        thumbnails.forEach((other) => other.removeAttribute('aria-current'));
        thumbnail.setAttribute('aria-current', 'true');
    };

    thumbnails.forEach((thumbnail, index) => {
        thumbnail.addEventListener('click', (event) => {
            event.preventDefault();
            show(index);
        });
    });

    previousButton.addEventListener('click', () => show(currentIndex - 1));
    nextButton.addEventListener('click', () => show(currentIndex + 1));

    [previousButton, nextButton, counter].forEach((element) => element.removeAttribute('hidden'));
}
