'use strict';

document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-image-input]');
    if (!input || !input.files || !input.files[0]) return;

    const preview = document.querySelector('[data-image-preview]');
    if (!preview) return;
    preview.src = URL.createObjectURL(input.files[0]);
    preview.classList.remove('hidden');
});
