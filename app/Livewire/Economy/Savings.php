<?php

namespace App\Livewire\Economy;

use App\Models\SavingsBalance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Savings extends Component
{
    use ValidatesLedgerFields;

    #[Computed]
    public function users()
    {
        return User::all();
    }

    #[Computed]
    public function savings()
    {
        return SavingsBalance::orderBy('sort_order')->get();
    }

    #[Computed]
    public function totalSavings()
    {
        return $this->savings->sum('amount');
    }

    public function addSavingRow()
    {
        $row = SavingsBalance::create([
            'name' => '',
            'amount' => 0,
            'saver_id' => null,
            'location' => '',
            'sort_order' => SavingsBalance::max('sort_order') + 1,
        ]);
        $this->dispatch('ledger-row-added', key: 'saving-'.$row->id);
    }

    public function updateSaving($id, $field, $value)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'saver_id' => 'nullable|integer|exists:users,id',
            'location' => 'nullable|string|max:255',
        ];
        if ($field === 'saver_id' && $value === '') {
            $value = null;
        }
        if (! $this->validField('saving.'.$id, $field, $value, $rules)) {
            return;
        }

        $saving = SavingsBalance::find($id);
        if (! $saving) {
            return;
        }

        $saving->update([$field => is_string($value) ? trim($value) : $value]);
    }

    public function deleteSaving($id)
    {
        SavingsBalance::find($id)?->delete();
        $this->forgetRow('saving.'.$id);
    }

    public function reorder($type, $orderedIds)
    {
        if ($type !== 'saving' || ! is_array($orderedIds)) {
            return;
        }

        $orderedIds = array_values(array_unique(array_filter($orderedIds, 'is_numeric')));

        DB::transaction(function () use ($orderedIds) {
            $records = SavingsBalance::whereKey($orderedIds)->get()->keyBy('id');
            foreach ($orderedIds as $index => $id) {
                $record = $records->get($id);
                if ($record && $record->sort_order != $index) {
                    // Keep model events so meaningful ordering changes remain audited.
                    $record->update(['sort_order' => $index]);
                }
            }
        });
    }

    public function render()
    {
        return view('livewire.economy.savings');
    }
}
