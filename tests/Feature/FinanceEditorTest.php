<?php

namespace Tests\Feature;

use App\Livewire\Economy\EconomyManager;
use App\Livewire\Economy\Savings;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\SavingsBalance;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_amount_survives_other_edits_and_blocks_finish_until_corrected(): void
    {
        $income = Income::factory()->create(['amount' => 1350.50]);
        $error = "drafts.income.{$income->id}.amount";

        $editor = Livewire::actingAs(User::factory()->create())->test(EconomyManager::class)
            ->call('toggleEditMode')
            ->call('updateIncome', $income->id, 'amount', '12.345')
            ->call('updateIncome', $income->id, 'name', 'Updated')
            ->assertHasErrors([$error])
            ->assertSeeHtml('value="12.345"')
            ->call('toggleEditMode')
            ->assertDispatched('ledger-invalid')
            ->assertSet('isEditing', true);

        $this->assertEquals(1350.50, $income->refresh()->amount);
        $this->assertSame('Updated', $income->name);

        $editor->call('updateIncome', $income->id, 'amount', '12345.67')
            ->assertHasNoErrors()
            ->call('toggleEditMode')
            ->assertSet('isEditing', false)
            ->assertSee('12 345,67 kr');
        $this->assertEquals(12345.67, $income->refresh()->amount);
    }

    public function test_discard_only_clears_rejected_fields_on_savings_balances(): void
    {
        $balance = SavingsBalance::create(['name' => 'Holiday', 'amount' => 109.90]);
        Livewire::actingAs(User::factory()->create())->test(Savings::class)
            ->call('toggleEditMode')
            ->call('updateSaving', $balance->id, 'amount', '-1')
            ->call('updateSaving', $balance->id, 'location', 'Bank')
            ->assertHasErrors(["drafts.saving.{$balance->id}.amount"])
            ->call('discardInvalidEdits')
            ->assertHasNoErrors()
            ->assertSet('drafts', [])
            ->assertSet('isEditing', false)
            ->assertSee('109,90')
            ->assertSee('Bank');
        $this->assertEquals(109.90, $balance->refresh()->amount);
        $this->assertSame('Bank', $balance->location);
    }

    public function test_deleting_a_row_clears_its_warning_without_erasing_other_warnings(): void
    {
        $category = ExpenseCategory::create(['name' => 'Utilities']);
        $expense = Expense::factory()->create(['category' => 'Utilities', 'payer_ids' => null]);

        Livewire::actingAs(User::factory()->create())->test(EconomyManager::class)
            ->call('toggleEditMode')
            ->call('updateExpenseCategory', $category->id, 'name', '  ')
            ->call('updateExpense', $expense->id, 'amount', '')
            ->assertHasErrors(["categoryNames.{$category->id}", "drafts.expense.{$expense->id}.amount"])
            ->call('deleteExpense', $expense->id)
            ->assertHasNoErrors(["drafts.expense.{$expense->id}.amount"])
            ->assertHasErrors(["categoryNames.{$category->id}"])
            ->call('discardInvalidEdits')
            ->assertSet('categoryNames', [])
            ->assertSee('Utilities');
    }

    public function test_existing_expenses_keep_their_category_and_support_empty_payers(): void
    {
        $user = User::factory()->create();
        $category = ExpenseCategory::create(['name' => 'Bus']);
        $expense = Expense::factory()->create(['category' => 'Bus', 'payer_ids' => null]);

        Livewire::actingAs($user)->test(EconomyManager::class)
            ->call('toggleEditMode')
            ->call('toggleExpensePayer', $expense->id, $user->id)
            ->call('updateExpenseCategory', $category->id, 'name', 'Transit')
            ->call('deleteExpenseCategory', $category->id)
            ->assertSeeHtml('value="Transit"')
            ->assertHasNoErrors();

        $this->assertSame('Transit', $expense->refresh()->category);
        $this->assertSame([$user->id], $expense->payer_ids);
    }

    public function test_comma_decimals_and_pasted_amounts_keep_their_value_and_ambiguous_numbers_are_rejected(): void
    {
        $expense = Expense::factory()->create(['amount' => 100]);
        $editor = Livewire::actingAs(User::factory()->create())->test(EconomyManager::class)
            ->call('toggleEditMode')
            ->assertSeeHtml('type="text" inputmode="decimal"');

        foreach (['4756,32', '4 756,32', "4\u{00a0}756,32", '4756.32'] as $input) {
            $expense->update(['amount' => 100]);
            $editor->call('updateExpense', $expense->id, 'amount', $input)->assertHasNoErrors();
            $this->assertEquals(4756.32, $expense->refresh()->amount);
        }
        foreach (['12,345', '12 34,56', '1,234.56', '1.234,56', '1e3', '10000000000,00'] as $input) {
            $editor->call('updateExpense', $expense->id, 'amount', $input)
                ->assertHasErrors(["drafts.expense.{$expense->id}.amount"])
                ->assertSeeHtml('value="'.$input.'"');
            $this->assertEquals(4756.32, $expense->refresh()->amount);
        }
    }

    public function test_amounts_only_show_decimals_when_needed(): void
    {
        $this->assertSame('0', Money::format(0.1 + 0.2 - 0.3));
        $this->assertSame('1 234', Money::format('1234.00'));
        $this->assertSame('-300,50', Money::format(-300.5));
        $this->assertSame('9 999 999 999,99', Money::format('9999999999.99'));
    }
}
