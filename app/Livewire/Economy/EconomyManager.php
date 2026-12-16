<?php

namespace App\Livewire\Economy;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\Saving;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EconomyManager extends Component
{
    use ValidatesLedgerFields { discardInvalidEdits as private discardDrafts; }

    #[Locked]
    public array $categoryNames = [];

    public function discardInvalidEdits(): void
    {
        $this->categoryNames = [];
        $this->discardDrafts();
    }

    #[Computed]
    public function users()
    {
        return User::all();
    }

    #[Computed]
    public function incomes()
    {
        return Income::orderBy('sort_order')->get();
    }

    #[Computed]
    public function expenses()
    {
        return Expense::orderBy('sort_order')->get();
    }

    #[Computed]
    public function expenseCategories()
    {
        return ExpenseCategory::orderBy('sort_order')->get();
    }

    #[Computed]
    public function savings()
    {
        return Saving::orderBy('sort_order')->get();
    }

    #[Computed]
    public function totalIncome()
    {
        return $this->incomes->sum('amount');
    }

    #[Computed]
    public function totalExpenses()
    {
        return $this->expenses->sum('amount');
    }

    #[Computed]
    public function totalDirectExpenses()
    {
        return $this->expenses->where('delayed', false)->sum('amount');
    }

    #[Computed]
    public function totalDelayedExpenses()
    {
        return $this->expenses->where('delayed', true)->sum('amount');
    }

    #[Computed]
    public function sharedExpenseTotals()
    {
        $usersById = $this->users->keyBy('id');

        return $this->expenses->reduce(function ($totals, Expense $expense) use ($usersById) {
            $payerIds = $this->validExpensePayerIds($expense, $usersById);

            if ($payerIds->count() < 2) {
                return $totals;
            }

            $key = $payerIds->implode(',');
            $summary = $totals->get($key, [
                'label' => $payerIds
                    ->map(fn (int $payerId) => $usersById->get($payerId)->name)
                    ->implode(' + '),
                'amount' => 0.0,
            ]);

            $summary['amount'] += (float) $expense->amount;
            $totals->put($key, $summary);

            return $totals;
        }, collect());
    }

    #[Computed]
    public function individualExpenseTotals()
    {
        $usersById = $this->users->keyBy('id');

        return $this->expenses->reduce(function ($totals, Expense $expense) use ($usersById) {
            $payerIds = $this->validExpensePayerIds($expense, $usersById);

            if ($payerIds->count() !== 1) {
                return $totals;
            }

            $payerId = $payerIds->first();
            $summary = $totals->get($payerId, [
                'label' => $usersById->get($payerId)->name,
                'amount' => 0.0,
            ]);

            $summary['amount'] += (float) $expense->amount;
            $totals->put($payerId, $summary);

            return $totals;
        }, collect());
    }

    private function validExpensePayerIds(Expense $expense, Collection $usersById): Collection
    {
        return collect($expense->payer_ids ?? [])
            ->map(fn ($payerId) => (int) $payerId)
            ->filter(fn (int $payerId) => $payerId > 0 && $usersById->has($payerId))
            ->unique()
            ->sort()
            ->values();
    }

    #[Computed]
    public function totalSavings()
    {
        return $this->savings->sum('amount');
    }

    #[Computed]
    public function remaining()
    {
        return $this->totalIncome - $this->totalExpenses - $this->totalSavings;
    }

    // --- Add Row Methods ---

    public function addIncomeRow()
    {
        $row = Income::create([
            'name' => '',
            'amount' => 0,
            'recipient_id' => null,
            'sort_order' => Income::max('sort_order') + 1,
        ]);
        $this->dispatch('ledger-row-added', key: 'income-'.$row->id);
    }

    public function addExpenseRow()
    {
        $row = Expense::create([
            'name' => '',
            'amount' => 0,
            'category' => '',
            'payer_ids' => [],
            'handling' => 'Autogiro',
            'split' => false,
            'delayed' => false,
            'one_time_fee' => false,
            'sort_order' => Expense::max('sort_order') + 1,
        ]);
        $this->dispatch('ledger-row-added', key: 'expense-'.$row->id);
    }

    public function addSavingRow()
    {
        $row = Saving::create([
            'name' => '',
            'amount' => 0,
            'saver_id' => null,
            'location' => '',
            'sort_order' => Saving::max('sort_order') + 1,
        ]);
        $this->dispatch('ledger-row-added', key: 'saving-'.$row->id);
    }

    // --- Inline Update Methods ---

    public function updateIncome($id, $field, $value)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'recipient_id' => 'nullable|integer|exists:users,id',
        ];
        if ($field === 'recipient_id' && $value === '') {
            $value = null;
        }
        if (! $this->validField('income.'.$id, $field, $value, $rules)) {
            return;
        }

        $income = Income::find($id);
        if (! $income) {
            return;
        }

        $income->update([$field => is_string($value) ? trim($value) : $value]);
    }

    public function updateExpense($id, $field, $value)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'category' => 'nullable|string|max:255',
            'handling' => 'nullable|string|max:255',
            'split' => 'required|boolean',
            'delayed' => 'required|boolean',
            'one_time_fee' => 'required|boolean',
        ];
        if (! $this->validField('expense.'.$id, $field, $value, $rules)) {
            return;
        }

        $expense = Expense::find($id);
        if (! $expense) {
            return;
        }

        if (in_array($field, ['split', 'delayed', 'one_time_fee'])) {
            $value = (bool) $value;
        }

        $expense->update([$field => is_string($value) ? trim($value) : $value]);
    }

    public function reorder($type, $orderedIds)
    {
        if (! is_array($orderedIds)) {
            return;
        }
        $orderedIds = array_values(array_unique(array_filter($orderedIds, 'is_numeric')));

        $model = match ($type) {
            'income' => Income::class,
            'expense' => Expense::class,
            'saving' => Saving::class,
            'category' => ExpenseCategory::class,
            default => null
        };

        if (! $model) {
            return;
        }

        DB::transaction(function () use ($orderedIds, $model) {
            $records = $model::whereKey($orderedIds)->get()->keyBy('id');
            foreach ($orderedIds as $index => $id) {
                $record = $records->get($id);
                if ($record && $record->sort_order != $index) {
                    // Keep model events so meaningful ordering changes remain audited.
                    $record->update(['sort_order' => $index]);
                }
            }
        });
    }

    public function addExpenseCategoryRow()
    {
        $baseName = __('New category');
        $name = $baseName;
        $suffix = 2;

        while (ExpenseCategory::where('name', $name)->exists()) {
            $name = "{$baseName} {$suffix}";
            $suffix++;
        }

        $row = ExpenseCategory::create([
            'name' => $name,
            'sort_order' => ExpenseCategory::max('sort_order') + 1,
        ]);
        $this->dispatch('ledger-row-added', key: 'category-'.$row->id);
    }

    public function updateExpenseCategory($id, $field, $value)
    {
        if ($field !== 'name' || ! is_string($value)) {
            return;
        }

        $category = ExpenseCategory::find($id);
        if (! $category) {
            return;
        }

        $errorKey = 'categoryNames.'.$category->id;
        $this->resetValidation($errorKey);
        $validator = Validator::make(
            ['name' => trim($value)],
            ['name' => ['required', 'string', 'max:255', Rule::unique('expense_categories', 'name')->ignore($category->id)]]
        );
        if ($validator->fails()) {
            $this->categoryNames[$id] = mb_substr($value, 0, 255);
            $this->addError($errorKey, trim($value) === '' ? __('Not saved. Enter a name.') : __('This category name is already in use.'));

            return;
        }

        unset($this->categoryNames[$id]);
        DB::transaction(function () use ($category, $value) {
            $oldName = $category->name;
            $category->update(['name' => trim($value)]);
            Expense::where('category', $oldName)->update(['category' => $category->name]);
        });
    }

    public function deleteExpenseCategory($id)
    {
        ExpenseCategory::find($id)?->delete();
        unset($this->categoryNames[$id]);
        $this->resetValidation('categoryNames.'.$id);
    }

    public function toggleExpensePayer($id, $userId)
    {
        if (! User::whereKey($userId)->exists()) {
            return;
        }

        $expense = Expense::find($id);
        if (! $expense) {
            return;
        }

        $payerIds = $expense->payer_ids ?? [];

        if (in_array((int) $userId, $payerIds)) {
            $payerIds = array_values(array_diff($payerIds, [(int) $userId]));
        } else {
            $payerIds[] = (int) $userId;
        }

        $expense->update(['payer_ids' => $payerIds]);
    }

    // --- Delete Methods ---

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

        $saving = Saving::find($id);
        if (! $saving) {
            return;
        }

        $saving->update([$field => is_string($value) ? trim($value) : $value]);
    }

    public function deleteIncome($id)
    {
        Income::find($id)?->delete();
        $this->forgetRow('income.'.$id);
    }

    public function deleteExpense($id)
    {
        Expense::find($id)?->delete();
        $this->forgetRow('expense.'.$id);
    }

    public function deleteSaving($id)
    {
        Saving::find($id)?->delete();
        $this->forgetRow('saving.'.$id);
    }

    public function render()
    {
        return view('livewire.economy.economy-manager');
    }
}
