/*
 * Admin panel script. Four small jobs:
 *   1. open/close the sidebar on small screens
 *   2. dismiss flash messages
 *   3. the "Are you sure?" delete confirmation dialog
 *   4. live preview of the product image the admin picks
 */

// 1. Sidebar (mobile)
const sidebar = document.getElementById('sidebar');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

sidebarToggle?.addEventListener('click', () => {
    const open = sidebar.classList.toggle('is-open');
    sidebarToggle.setAttribute('aria-expanded', String(open));
});
document.addEventListener('click', (event) => {
    if (sidebar?.classList.contains('is-open') && !sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
        sidebar.classList.remove('is-open');
    }
});

// 2. Flash messages
document.querySelectorAll('[data-toast]').forEach((toast) => {
    const dismiss = () => {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 260);
    };
    toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
    if (toast.dataset.toast === 'success') setTimeout(dismiss, 6000);
});

// 3. Delete confirmation.
// Every delete button carries data-confirm-delete plus the text and URL to use.
// Clicking it fills the one shared <dialog>; only the dialog's own form can send
// the DELETE request, so nothing is ever deleted without pressing the red button.
const dialog = document.getElementById('confirm-dialog');

if (dialog) {
    const form = dialog.querySelector('form');
    const title = dialog.querySelector('[data-dialog-title]');
    const message = dialog.querySelector('[data-dialog-message]');
    const submit = dialog.querySelector('[data-dialog-submit]');
    let trigger = null;

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-confirm-delete]');
        if (!button) return;

        trigger = button;
        form.action = button.dataset.action;
        title.textContent = button.dataset.title;
        message.textContent = button.dataset.message;
        submit.textContent = button.dataset.confirmLabel || 'Delete';
        submit.disabled = false;
        dialog.showModal();
    });

    dialog.querySelector('[data-dialog-cancel]').addEventListener('click', () => dialog.close());

    // Clicking the dark area outside the box cancels too.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    // Give focus back to the button that opened the dialog (keyboard users).
    dialog.addEventListener('close', () => trigger?.focus());

    // Stop a double-click from sending the request twice.
    form.addEventListener('submit', () => {
        submit.disabled = true;
    });
}

// 4. Image upload preview + client-side size check (the server validates again).
document.querySelectorAll('[data-upload]').forEach((zone) => {
    const input = zone.querySelector('input[type=file]');
    const preview = zone.querySelector('[data-upload-preview]');
    const error = zone.parentElement.querySelector('[data-upload-error]');
    const maxBytes = 2 * 1024 * 1024;

    const show = (file) => {
        if (error) error.textContent = '';
        if (!file) return;

        if (file.size > maxBytes) {
            input.value = '';
            if (error) error.textContent = 'That image is larger than 2 MB. Please choose a smaller one.';
            return;
        }
        preview.src = URL.createObjectURL(file);
        zone.classList.add('has-image');
    };

    input.addEventListener('change', () => show(input.files[0]));

    ['dragenter', 'dragover'].forEach((name) =>
        zone.addEventListener(name, (e) => { e.preventDefault(); zone.classList.add('is-dragging'); }));
    ['dragleave', 'drop'].forEach((name) =>
        zone.addEventListener(name, () => zone.classList.remove('is-dragging')));
    // Dropping a file onto the label is handled natively because the input covers it.
});
