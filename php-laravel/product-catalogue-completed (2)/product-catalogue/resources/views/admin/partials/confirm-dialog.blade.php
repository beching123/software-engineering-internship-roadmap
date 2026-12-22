{{--
    The ONE delete-confirmation dialog used by every delete button in the admin panel.
    resources/js/admin.js fills in the title, message and form action when a button
    with data-confirm-delete is clicked. Pressing "Cancel" (or Esc) closes it and
    nothing happens. Pressing the red button submits this form, which sends a real
    DELETE request protected by the CSRF token and the "auth" middleware.
--}}
<dialog id="confirm-dialog" class="dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <form method="POST" action="#" class="dialog__panel">
        @csrf
        @method('DELETE')
        <div class="dialog__icon"><x-icon name="warning" /></div>
        <h2 id="confirm-title" data-dialog-title>Delete this item?</h2>
        <p id="confirm-message" data-dialog-message>This action cannot be undone.</p>
        <div class="dialog__actions">
            <button type="button" class="btn btn-soft" data-dialog-cancel autofocus>Cancel</button>
            <button type="submit" class="btn btn-danger" data-dialog-submit>Delete</button>
        </div>
    </form>
</dialog>
