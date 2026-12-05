import Alpine from 'alpinejs';
import pos from './pos';

window.Alpine = Alpine;

// The till screen is big enough to live in its own file. It is registered
// here as "pos", so the page opens with x-data="pos(...)".
Alpine.data('pos', pos);

Alpine.start();

/*
|--------------------------------------------------------------------------
| Confirmation dialogs
|--------------------------------------------------------------------------
|
| Any form, link or submit button with a data-confirm attribute is held back
| until the shopkeeper has agreed in the shared dialog. Without JavaScript the
| action simply runs as normal, so nothing is ever blocked.
|
*/

const askToConfirm = (message, onConfirm) => {
    window.dispatchEvent(new CustomEvent('balsheet-confirm', {
        detail: { message, onConfirm },
    }));
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
        return;
    }

    event.preventDefault();

    askToConfirm(form.dataset.confirm, () => {
        form.dataset.confirmed = '1';
        form.submit();
    });
});

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');

    if (!trigger) {
        return;
    }

    // A link: navigate once the shopkeeper agrees.
    if (trigger.tagName === 'A' && trigger.getAttribute('href')) {
        event.preventDefault();

        askToConfirm(trigger.dataset.confirm, () => {
            window.location.href = trigger.href;
        });

        return;
    }

    // A submit button: run its form, carrying the button's own name and value
    // (the bulk "Delete" button relies on this to send action=delete).
    const button = trigger.closest('button');

    if (button && button.type === 'submit' && button.form) {
        event.preventDefault();

        const form = button.form;

        askToConfirm(button.dataset.confirm, () => {
            if (button.name) {
                let hidden = form.querySelector('input[type="hidden"][data-from-button="' + button.name + '"]');

                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = button.name;
                    hidden.dataset.fromButton = button.name;
                    form.appendChild(hidden);
                }

                hidden.value = button.value;
            }

            form.dataset.confirmed = '1';
            form.submit();
        });
    }
});

/*
|--------------------------------------------------------------------------
| Loading states
|--------------------------------------------------------------------------
|
| A thin bar sweeps across the top of the page while the next page loads, and
| any chart skeletons are cleared once the charts have drawn.
|
*/

const progressBar = () => document.getElementById('navigation-progress');

const startProgress = () => progressBar()?.classList.add('is-loading');

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');

    if (!link || link.target || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
        return;
    }

    const href = link.getAttribute('href');

    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return;
    }

    // Only internal navigation; downloads and other origins are left alone.
    if (link.origin !== window.location.origin || link.hasAttribute('download')) {
        return;
    }

    startProgress();
});

document.addEventListener('submit', startProgress);

window.addEventListener('pageshow', () => progressBar()?.classList.remove('is-loading'));

const clearChartSkeletons = () => {
    document.querySelectorAll('[data-chart-skeleton]').forEach((element) => element.remove());
};

window.addEventListener('load', () => setTimeout(clearChartSkeletons, 150));

// If the load event has already fired, tidy up shortly anyway.
document.addEventListener('DOMContentLoaded', () => setTimeout(clearChartSkeletons, 3000));
