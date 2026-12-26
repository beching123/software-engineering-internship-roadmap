// Public store script: the mobile menu button and the auto-dismissing flash messages.

const toggle = document.querySelector('[data-menu-toggle]');
const panel = document.querySelector('[data-menu-panel]');

if (toggle && panel) {
    toggle.addEventListener('click', () => {
        const open = panel.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', String(open));
    });
}

// Flash messages: close button + success messages fade away after 6 seconds.
document.querySelectorAll('[data-toast]').forEach((toast) => {
    const dismiss = () => {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 260);
    };

    toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);

    if (toast.dataset.toast === 'success') {
        setTimeout(dismiss, 6000);
    }
});
