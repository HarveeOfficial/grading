

import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-sweet-confirm]')) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    Swal.fire({
        text: form.dataset.confirm,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton,
        cancelButtonText: form.dataset.cancelButton,
        confirmButtonColor: '#dc2626',
        customClass: { htmlContainer: 'delete-confirmation-message' },
    }).then(result => {
        if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
        }
    }).catch(error => {
        console.error('Unable to display delete confirmation:', error);
    });
}, true);

const loadPage = async (url, push) => {
    const main = document.querySelector('main');
    main.style.opacity = '0.5';
    try {
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('main');
        if (!response.ok || !next) {
            window.location.href = url;
            return;
        }
        main.innerHTML = next.innerHTML;
        if (push) {
            history.pushState({ paginated: true }, '', url);
        }
    } catch {
        window.location.href = url;
    } finally {
        main.style.opacity = '';
    }
};

document.addEventListener('click', event => {
    const link = event.target.closest('nav[aria-label="Pagination Navigation"] a[href]');
    if (!link || event.defaultPrevented || link.closest('[data-score-pagination]') || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
        return;
    }
    event.preventDefault();
    loadPage(link.href, true);
});

window.addEventListener('popstate', event => {
    if (event.state?.paginated || document.querySelector('nav[aria-label="Pagination Navigation"]')) {
        loadPage(window.location.href, false);
    }
});
