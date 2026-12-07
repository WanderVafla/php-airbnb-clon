/**
 * Removes a flash toast when it is clicked, before its 10 seconds end.
 * Without this script the toast still hides itself (CSS animation).
 */

const toasts = document.querySelectorAll('[data-flash-toast]');

toasts.forEach((toast) => {
    // The close button is for keyboard users; it only works with this script.
    toast.querySelector('[data-flash-close]')?.removeAttribute('hidden');

    toast.addEventListener('click', () => toast.remove());
});
