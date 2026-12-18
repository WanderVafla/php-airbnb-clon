/**
 * Apartment carousels of the home page: the previous and next arrows scroll the row of cards
 * by about one screen of cards. An arrow is disabled at the start or the end of the row,
 * and both stay hidden when all the cards already fit.
 * Without this script the row still scrolls sideways (swipe, trackpad, keyboard) and the arrows stay hidden.
 */

document.querySelectorAll('[data-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-carousel-track]');
    const previousButton = carousel.querySelector('[data-carousel-previous]');
    const nextButton = carousel.querySelector('[data-carousel-next]');

    if (!track || !previousButton || !nextButton) {
        return;
    }

    /**
     * Scroll by the visible width of the row, so the next cards come into view.
     * The smooth movement comes from CSS (motion-safe:scroll-smooth), so reduced motion is respected.
     */
    const scrollByPage = (direction) => {
        track.scrollBy({ left: direction * track.clientWidth });
    };

    /**
     * Show the arrows only when the row overflows, and disable the one that cannot move.
     * A 1px margin absorbs rounding of the scroll position.
     */
    const updateButtons = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;
        const overflows = maxScroll > 1;

        previousButton.hidden = !overflows;
        nextButton.hidden = !overflows;
        previousButton.disabled = track.scrollLeft <= 1;
        nextButton.disabled = track.scrollLeft >= maxScroll - 1;
    };

    previousButton.addEventListener('click', () => scrollByPage(-1));
    nextButton.addEventListener('click', () => scrollByPage(1));
    track.addEventListener('scroll', updateButtons, { passive: true });
    new ResizeObserver(updateButtons).observe(track);

    updateButtons();
});
