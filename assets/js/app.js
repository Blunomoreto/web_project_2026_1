document.addEventListener('DOMContentLoaded', () => {
    const currentPath = window.location.pathname.split('/').pop() || 'index.html';
    document.querySelectorAll('.nav a').forEach((link) => {
        const href = link.getAttribute('href');
        if (!href || href.startsWith('http')) {
            return;
        }

        if (href === currentPath) {
            link.classList.add('active');
        }
    });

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

    const searchInput = document.querySelector('[data-filter-search]');
    const categorySelect = document.querySelector('[data-filter-category]');
    const statusSelect = document.querySelector('[data-filter-status]');
    const applyButton = document.querySelector('[data-filter-apply]');
    const resetButton = document.querySelector('[data-filter-reset]');
    const items = Array.from(document.querySelectorAll('[data-item]'));

    const applyFilters = () => {
        if (!items.length) {
            return;
        }

        const searchValue = (searchInput?.value || '').trim().toLowerCase();
        const categoryValue = categorySelect?.value || '';
        const statusValue = statusSelect?.value || '';

        items.forEach((item) => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            const category = item.getAttribute('data-category') || '';
            const status = item.getAttribute('data-status') || '';

            const matchesSearch = !searchValue || title.includes(searchValue);
            const matchesCategory = !categoryValue || category === categoryValue;
            const matchesStatus = !statusValue || status === statusValue;

            item.style.display = matchesSearch && matchesCategory && matchesStatus ? '' : 'none';
        });
    };

    if (applyButton) {
        applyButton.addEventListener('click', applyFilters);
    }

    if (resetButton) {
        resetButton.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            if (categorySelect) {
                categorySelect.value = '';
            }
            if (statusSelect) {
                statusSelect.value = '';
            }
            applyFilters();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
    if (categorySelect) {
        categorySelect.addEventListener('change', applyFilters);
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', applyFilters);
    }
});
