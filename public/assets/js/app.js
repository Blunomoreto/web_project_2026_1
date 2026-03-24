document.addEventListener('DOMContentLoaded', () => {
    const flash = document.querySelector('[data-flash]');
    const flashClose = document.querySelector('[data-dismiss-flash]');

    if (flash && flashClose) {
        flashClose.addEventListener('click', () => flash.remove());
        window.setTimeout(() => flash.remove(), 5000);
    }

    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            const message = element.getAttribute('data-confirm') || 'Deseja continuar?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    const imageInput = document.querySelector('[data-image-input]');
    const imagePreview = document.querySelector('[data-image-preview]');

    if (imageInput && imagePreview) {
        imageInput.addEventListener('input', () => {
            const value = imageInput.value.trim();

            if (!value) {
                imagePreview.innerHTML = '<div class="image-preview-placeholder">Preview da imagem</div>';
                return;
            }

            imagePreview.innerHTML = `<img src="${value}" alt="Preview da imagem">`;
        });
    }

    const messagesList = document.querySelector('[data-messages-list]');

    if (messagesList) {
        messagesList.scrollTop = messagesList.scrollHeight;
    }
});
