@if($isEditing && $errors->any())
    <div class="ledger-errors" role="status">
        <span>{{ __('Some fields were not saved. Correct them or discard the invalid edits.') }}</span>
        <button type="button" class="btn" wire:click="discardInvalidEdits">{{ __('Discard invalid edits') }}</button>
    </div>
@endif
