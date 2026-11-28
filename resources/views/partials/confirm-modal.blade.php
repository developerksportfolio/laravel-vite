{{-- Bestätigungsdialog für Formulare mit data-confirm (ohne JS wird direkt abgeschickt) --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5" id="confirmModalLabel">{{ __('common.confirm_title') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button></div>
            <div class="modal-body" data-confirm-text></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="button" class="btn btn-danger" data-confirm-ok>{{ __('common.confirm_yes') }}</button>
            </div>
        </div>
    </div>
</div>
