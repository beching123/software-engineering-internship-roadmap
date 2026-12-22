{{-- Shows the one-time messages set with ->with('successMessage' / 'errorMessage') after a redirect. --}}
@if (session('successMessage') || session('errorMessage'))
    <div class="toast-stack">
        @if (session('successMessage'))
            <div class="toast toast--success" role="status" data-toast="success">
                <span class="toast__icon"><x-icon name="check" /></span>
                <p>{{ session('successMessage') }}</p>
                <button type="button" aria-label="Dismiss message" data-toast-close><x-icon name="x" /></button>
            </div>
        @endif
        @if (session('errorMessage'))
            <div class="toast toast--error" role="alert" data-toast="error">
                <span class="toast__icon"><x-icon name="warning" /></span>
                <p>{{ session('errorMessage') }}</p>
                <button type="button" aria-label="Dismiss message" data-toast-close><x-icon name="x" /></button>
            </div>
        @endif
    </div>
@endif
