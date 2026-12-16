<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ShoppingList;
use App\Models\ShoppingItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShoppingManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['is_admin' => true]);
    }

    public function test_shopping_manager_is_accessible()
    {
        $this->actingAs($this->user)
            ->get(route('shopping.index'))
            ->assertStatus(200);
    }

    public function test_can_create_shopping_list()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->call('addList');

        $this->assertEquals(2, ShoppingList::count()); // 1 created in mount() + 1 here
    }

    public function test_can_add_item_to_list()
    {
        $list = ShoppingList::factory()->create();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->set('activeListId', $list->id)
            ->call('addItem');

        $this->assertEquals(1, ShoppingItem::where('shopping_list_id', $list->id)->count());
    }

    public function test_can_toggle_item_check()
    {
        $item = ShoppingItem::factory()->create(['is_checked' => false]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->call('toggleCheck', $item->id);

        $this->assertTrue($item->refresh()->is_checked);
    }

    public function test_can_clear_checked_items_from_active_list()
    {
        $activeList = ShoppingList::factory()->create();
        $otherList = ShoppingList::factory()->create();

        $checkedItem = ShoppingItem::factory()->create([
            'shopping_list_id' => $activeList->id,
            'is_checked' => true,
        ]);
        $uncheckedItem = ShoppingItem::factory()->create([
            'shopping_list_id' => $activeList->id,
            'is_checked' => false,
        ]);
        $otherListCheckedItem = ShoppingItem::factory()->create([
            'shopping_list_id' => $otherList->id,
            'is_checked' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->set('activeListId', $activeList->id)
            ->call('clearCheckedItems')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('shopping_items', ['id' => $checkedItem->id]);
        $this->assertDatabaseHas('shopping_items', ['id' => $uncheckedItem->id]);
        $this->assertDatabaseHas('shopping_items', ['id' => $otherListCheckedItem->id]);
    }


    public function test_can_reorder_items()
    {
        $list = ShoppingList::factory()->create();
        $item1 = ShoppingItem::factory()->create(['shopping_list_id' => $list->id, 'sort_order' => 1]);
        $item2 = ShoppingItem::factory()->create(['shopping_list_id' => $list->id, 'sort_order' => 2]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->call('handleReorder', 'items', [$item2->id, $item1->id]);

        $this->assertEquals(0, $item2->refresh()->sort_order);
        $this->assertEquals(1, $item1->refresh()->sort_order);
    }

    public function test_a_list_removed_in_another_tab_falls_back_to_an_existing_list(): void
    {
        $list = ShoppingList::factory()->create(['sort_order' => 1]);
        $other = ShoppingList::factory()->create(['sort_order' => 2]);
        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Shopping\ShoppingManager::class)
            ->assertSet('activeListId', $list->id);

        $list->delete();

        $component->call('addItem')->assertSet('activeListId', $other->id)->assertSee($other->name);
        $this->assertDatabaseCount('shopping_items', 0);
    }
}
