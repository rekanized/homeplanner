<?php

namespace Tests\Feature;

use App\Livewire\Home\Dashboard;
use App\Models\Income;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HouseholdAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_pages_prevent_storage_in_shared_caches(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/economy')->assertOk();
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_child_cannot_see_finances_including_navigation_and_dashboard_totals(): void
    {
        $child = User::factory()->create(['is_child' => true, 'is_admin' => true]);
        Income::factory()->create(['amount' => 99999]);
        $this->actingAs($child)->get('/')->assertOk()
            ->assertDontSee('99 999')->assertDontSee('Total Savings')
            ->assertDontSee('/economy')->assertDontSee('/admin/logs')
            ->assertSee('/kids')->assertSee('/shopping')->assertSee('/todo');

        foreach (['/economy', '/economy/history', '/economy/savings', '/economy/savings-history', '/admin/logs'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_disabled_modules_are_unavailable_even_by_direct_link(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['shopping', 'todo', 'kids', 'economy'] as $module) {
            Setting::set("module_{$module}_enabled", false, 'modules');
            $this->get('/'.$module)->assertForbidden();
        }
        $this->get('/admin/settings')->assertOk();
        Livewire::test(Dashboard::class)->call('openQuickAssignModal', 1)->assertForbidden();
    }

    public function test_economy_access_is_checked_again_after_a_role_change(): void
    {
        $member = User::factory()->create();
        $html = $this->actingAs($member)->get('/economy')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])->map(fn ($value) => html_entity_decode($value))
            ->first(fn ($value) => json_decode($value, true)['memo']['name'] === 'economy.economy-manager');
        $this->assertNotNull($snapshot);

        $member->update(['is_child' => true]);
        $this->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => 'addIncomeRow', 'params' => [], 'path' => '']],
            ]],
        ], ['X-Livewire' => 'true'])->assertForbidden();
        $this->assertDatabaseCount('incomes', 0);
    }
}
