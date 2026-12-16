<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Saving;
use App\Models\ExpenseCategory;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EconomyDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Create an admin user for acting
        $this->user = User::factory()->create(['is_admin' => true]);
    }

    public function test_dashboard_is_accessible_to_authenticated_users()
    {
        $this->actingAs($this->user)
            ->get(route('economy.index'))
            ->assertStatus(200);
    }

    public function test_can_add_expense_row()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('addExpenseRow');

        $this->assertEquals(1, Expense::count());
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Expense::class,
            'event' => 'created'
        ]);
    }

    public function test_can_update_expense_inline()
    {
        $expense = Expense::factory()->create(['name' => 'Old Name']);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('updateExpense', $expense->id, 'name', 'New Name');

        $this->assertEquals('New Name', $expense->refresh()->name);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Expense::class,
            'event' => 'updated'
        ]);
    }

    public function test_can_mark_expense_as_one_time_fee()
    {
        $expense = Expense::factory()->create(['one_time_fee' => false]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('updateExpense', $expense->id, 'one_time_fee', 1);

        $this->assertTrue($expense->refresh()->one_time_fee);
    }

    public function test_shared_expense_summaries_group_exact_payer_combinations(): void
    {
        $anna = User::factory()->create(['name' => 'Anna']);
        $ben = User::factory()->create(['name' => 'Ben']);
        $chris = User::factory()->create(['name' => 'Chris']);
        $dana = User::factory()->create(['name' => 'Dana']);

        Expense::factory()->create(['amount' => 100, 'payer_ids' => [$anna->id, $ben->id]]);
        Expense::factory()->create(['amount' => 250, 'payer_ids' => [$ben->id, $anna->id]]);
        Expense::factory()->create(['amount' => 300, 'payer_ids' => [$anna->id, $ben->id, $chris->id]]);
        Expense::factory()->create(['amount' => 400, 'payer_ids' => [$anna->id, $ben->id, $chris->id, $dana->id]]);
        Expense::factory()->create(['amount' => 500, 'payer_ids' => [$anna->id]]);
        Expense::factory()->create(['amount' => 600, 'payer_ids' => []]);

        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->assertSee('Anna + Ben')
            ->assertSee('350')
            ->assertSee('Anna + Ben + Chris')
            ->assertSee('300')
            ->assertSee('Anna + Ben + Chris + Dana')
            ->assertSee('400');

        $totals = $component->instance()->sharedExpenseTotals();

        $this->assertCount(3, $totals);
        $this->assertSame(350.0, $totals->get("{$anna->id},{$ben->id}")['amount']);
        $this->assertSame(300.0, $totals->get("{$anna->id},{$ben->id},{$chris->id}")['amount']);
        $this->assertSame(400.0, $totals->get("{$anna->id},{$ben->id},{$chris->id},{$dana->id}")['amount']);
    }

    public function test_shared_expense_summaries_ignore_duplicate_and_missing_payers(): void
    {
        $anna = User::factory()->create(['name' => 'Anna']);
        $ben = User::factory()->create(['name' => 'Ben']);

        Expense::factory()->create(['amount' => 125, 'payer_ids' => [$anna->id, $anna->id, $ben->id, 999999]]);
        Expense::factory()->create(['amount' => 200, 'payer_ids' => [$anna->id, 999999]]);

        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->assertSee('Anna + Ben')
            ->assertSee('125');

        $totals = $component->instance()->sharedExpenseTotals();

        $this->assertCount(1, $totals);
        $this->assertSame(125.0, $totals->get("{$anna->id},{$ben->id}")['amount']);
    }

    public function test_individual_expense_summaries_include_only_single_payer_expenses(): void
    {
        $anna = User::factory()->create(['name' => 'Anna']);
        $ben = User::factory()->create(['name' => 'Ben']);

        Expense::factory()->create(['amount' => 100, 'payer_ids' => [$anna->id]]);
        Expense::factory()->create(['amount' => 250, 'payer_ids' => [$anna->id]]);
        Expense::factory()->create(['amount' => 300, 'payer_ids' => [$ben->id]]);
        Expense::factory()->create(['amount' => 400, 'payer_ids' => [$anna->id, $ben->id]]);
        Expense::factory()->create(['amount' => 500, 'payer_ids' => []]);

        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class);

        $totals = $component->instance()->individualExpenseTotals();

        $this->assertCount(2, $totals);
        $this->assertSame('Anna', $totals->get($anna->id)['label']);
        $this->assertSame(350.0, $totals->get($anna->id)['amount']);
        $this->assertSame('Ben', $totals->get($ben->id)['label']);
        $this->assertSame(300.0, $totals->get($ben->id)['amount']);
    }

    public function test_invalid_updates_are_ignored()
    {
        $expense = Expense::factory()->create(['name' => 'Should Not Change']);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            // Empty name should be ignored by our hardened logic
            ->call('updateExpense', $expense->id, 'name', '   ');

        $this->assertEquals('Should Not Change', $expense->refresh()->name);
    }

    public function test_can_reorder_expenses()
    {
        $e1 = Expense::factory()->create(['sort_order' => 1]);
        $e2 = Expense::factory()->create(['sort_order' => 2]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('reorder', 'expense', [$e2->id, $e1->id]);

        $this->assertEquals(0, $e2->refresh()->sort_order);
        $this->assertEquals(1, $e1->refresh()->sort_order);
    }

    public function test_audit_logs_are_generated_for_every_significant_action()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('addExpenseCategoryRow');

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => ExpenseCategory::class,
            'event' => 'created'
        ]);
    }

    public function test_adding_multiple_categories_uses_unique_editable_names()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('addExpenseCategoryRow')
            ->call('addExpenseCategoryRow');

        $this->assertDatabaseHas('expense_categories', ['name' => 'New category']);
        $this->assertDatabaseHas('expense_categories', ['name' => 'New category 2']);
    }

    public function test_invalid_edits_show_feedback_and_valid_corrections_clear_it(): void
    {
        $income = Income::factory()->create(['amount' => 80, 'recipient_id' => $this->user->id]);
        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Economy\EconomyManager::class)
            ->call('toggleEditMode')
            ->call('updateIncome', $income->id, 'amount', '-3')
            ->assertSee('Not saved.')
            ->call('updateIncome', $income->id, 'amount', '1.234')
            ->assertSee('Not saved.');
        $this->assertEquals(80, $income->fresh()->amount);
        $component->call('updateIncome', $income->id, 'amount', '120.25')
            ->assertDontSee('Not saved.')
            ->call('updateIncome', $income->id, 'recipient_id', '');
        $this->assertEquals(120.25, $income->fresh()->amount);
        $this->assertNull($income->fresh()->recipient_id);
    }
}
