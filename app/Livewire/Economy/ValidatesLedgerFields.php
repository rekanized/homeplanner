<?php

namespace App\Livewire\Economy;

use App\Support\Money;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

trait ValidatesLedgerFields
{
    public bool $isEditing = false;

    // Livewire persists validation errors between edits only for component properties.
    #[Locked]
    public array $drafts = [];

    public function toggleEditMode(): void
    {
        if ($this->isEditing && $this->getErrorBag()->isNotEmpty()) {
            $this->dispatch('ledger-invalid');

            return;
        }

        $this->isEditing = ! $this->isEditing;
    }

    public function discardInvalidEdits(): void
    {
        $this->resetValidation();
        $this->drafts = [];
        $this->isEditing = false;
    }

    private function forgetRow(string $row): void
    {
        unset($this->drafts[$row]);
        $this->resetValidation('drafts.'.$row.'.*');
    }

    private function validField(string $row, $field, &$value, array $rules): bool
    {
        if (! is_string($field) || ! isset($rules[$field])) {
            return false;
        }

        $key = 'drafts.'.$row.'.'.$field;
        $this->resetValidation($key);
        $candidate = $field === 'amount' && is_string($value) ? Money::normalizeInput($value) : $value;
        if (Validator::make(['value' => $candidate], ['value' => $rules[$field]])->passes()) {
            $value = $candidate;
            unset($this->drafts[$row][$field]);

            return true;
        }

        if (is_scalar($value)) {
            $this->drafts[$row][$field] = mb_substr((string) $value, 0, 255);
        }
        $this->addError($key, match ($field) {
            'amount' => __('Not saved. Enter a number from 0 to 9999999999.99 with up to two decimal places.'),
            'name' => __('Not saved. Enter a name.'),
            default => __('Not saved. Check this value.'),
        });

        return false;
    }
}
