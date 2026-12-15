

import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

window.Alpine = Alpine;

Alpine.start();

const showSuccessMessage = (root = document) => {
    const message = root.querySelector('[data-sweet-success]');
    if (!message) {
        return;
    }

    try {
        Swal.fire({
            icon: 'success',
            text: message.textContent.trim(),
            didOpen: () => { message.hidden = true; },
        }).then(() => {}).catch(error => {
            message.hidden = false;
            console.error('Unable to display success message:', error);
        });
    } catch (error) {
        message.hidden = false;
        console.error('Unable to display success message:', error);
    }
};

showSuccessMessage();

window.addEventListener('score-saved', event => {
    if (Swal.isVisible()) {
        return;
    }

    try {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            text: event.detail.message,
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true,
            didOpen: () => { event.detail.notification.classList.add('hidden'); },
        }).then(() => {}).catch(error => {
            event.detail.notification.classList.remove('hidden');
            console.error('Unable to display score save notification:', error);
        });
    } catch (error) {
        console.error('Unable to display score save notification:', error);
    }
});

document.addEventListener('click', event => {
    const link = event.target.closest('[data-component-modal]');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
        return;
    }

    const template = document.getElementById(link.dataset.template || 'grading-component-form');
    if (!(template instanceof HTMLTemplateElement)) {
        return;
    }

    event.preventDefault();
    const form = template.content.firstElementChild.cloneNode(true);
    form.action = link.dataset.action;
    for (const [field, key] of Object.entries({
        name: 'name',
        weight: 'weight',
        maximum: 'maximum',
        grading_component_id: 'gradingComponentId',
        allow_negative: 'allowNegative',
        include_in_raw: 'includeInRaw',
        include_in_maximum: 'includeInMaximum',
    })) {
        const input = form.elements.namedItem(field);
        if (input && link.dataset[key] !== undefined) {
            input.value = link.dataset[key];
        }
    }
    form.querySelector('[data-component-period]').textContent = link.dataset.period;

    const showError = message => {
        Swal.showValidationMessage(' ');
        Swal.getValidationMessage().textContent = message;
    };

    Swal.fire({
        title: link.dataset.title,
        html: form,
        showCancelButton: true,
        confirmButtonText: link.dataset.save,
        cancelButtonText: link.dataset.cancel,
        showLoaderOnConfirm: true,
        allowOutsideClick: () => !Swal.isLoading(),
        didOpen: () => {
            form.addEventListener('submit', event => {
                event.preventDefault();
                Swal.clickConfirm();
            });
            form.elements.name.focus();
        },
        preConfirm: async () => {
            if (!form.reportValidity()) {
                return false;
            }

            const data = new FormData(form);
            if (link.dataset.method) {
                data.set('_method', link.dataset.method);
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: data,
                });
                if (response.status === 422) {
                    const result = await response.json();
                    showError(Object.values(result.errors || {}).flat().join('\n') || result.message || link.dataset.error);
                    return false;
                }

                const responseUrl = new URL(response.url);
                if (!response.ok || !response.redirected || responseUrl.origin !== location.origin || responseUrl.pathname !== location.pathname) {
                    showError(link.dataset.error);
                    return false;
                }

                const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('main');
                const main = document.querySelector('main');
                if (!next || !main) {
                    showError(link.dataset.error);
                    return false;
                }
                main.innerHTML = next.innerHTML;
                return true;
            } catch (error) {
                console.error('Unable to save grading component:', error);
                showError(link.dataset.error);
                return false;
            }
        },
    }).then(result => {
        if (result.isConfirmed) {
            showSuccessMessage();
        }
    }).catch(error => {
        console.error('Unable to display grading component form:', error);
        window.location.href = link.href;
    });
});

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
        showSuccessMessage(main);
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
