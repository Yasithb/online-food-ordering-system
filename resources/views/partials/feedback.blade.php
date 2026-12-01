{{-- Toast notifications (flash messages) and the shared confirmation dialog. --}}
<div class="toast-container position-fixed top-0 end-0 p-3" id="toast-container" aria-live="polite"></div>

<div id="flash-messages" hidden>
    @foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $type)
        @if (session($key))
            <span data-type="{{ $type }}" data-message="{{ session($key) }}"></span>
        @endif
    @endforeach
</div>

<noscript>
    @foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $type)
        @if (session($key))
            <div class="alert alert-{{ $type }} m-3">{{ session($key) }}</div>
        @endif
    @endforeach
</noscript>

<div class="modal fade" id="confirm-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-body text-center p-4">
                <div class="display-6 text-warning mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h5 class="mb-2">Are you sure?</h5>
                <p class="text-muted mb-4" data-confirm-message></p>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-danger" data-confirm-accept>Yes, continue</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</div>
