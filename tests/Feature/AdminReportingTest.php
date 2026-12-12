<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_reports_or_export(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.reports.export'))
            ->assertForbidden();
    }

    public function test_admin_can_view_reports_with_summary_metrics(): void
    {
        $admin = $this->userWithRole('admin');
        $reporter = $this->userWithRole('user');
        $claimant = $this->userWithRole('user', ['phone' => '5550100']);

        $claimedItem = $reporter->items()->create([
            'name' => 'Silver Laptop',
            'description' => '14-inch silver laptop found in hall.',
            'location' => 'Library',
            'status' => 'claimed',
        ]);

        $unclaimedItem = $reporter->items()->create([
            'name' => 'Black Umbrella',
            'description' => 'Compact black umbrella.',
            'location' => 'Cafeteria',
            'status' => 'unclaimed',
        ]);

        ItemClaim::query()->create([
            'item_id' => $claimedItem->id,
            'user_id' => $claimant->id,
            'explanation' => 'Left it on the second floor desk.',
            'identifying_details' => 'Has a green sticker on the lid.',
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        ItemClaim::query()->create([
            'item_id' => $unclaimedItem->id,
            'user_id' => $claimant->id,
            'explanation' => 'Left it near the coffee counter.',
            'identifying_details' => 'Wooden handle with initials.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index'));

        $response->assertOk();
        $response->assertSee('Lost &amp; Found Reports', false);
        $response->assertSee('Silver Laptop');
        $response->assertSee('Black Umbrella');
        $response->assertSee('50%');
        $response->assertSee('Library');
        $response->assertSee('Cafeteria');
    }

    public function test_admin_can_filter_reports_by_status_and_location(): void
    {
        $admin = $this->userWithRole('admin');
        $reporter = $this->userWithRole('user');

        $reporter->items()->create([
            'name' => 'Library Keys',
            'description' => 'Keychain with two brass keys.',
            'location' => 'Library',
            'status' => 'unclaimed',
        ]);

        $reporter->items()->create([
            'name' => 'Gym Bottle',
            'description' => 'Stainless steel water bottle.',
            'location' => 'Gym',
            'status' => 'claimed',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'status' => 'unclaimed',
            'location' => 'Library',
        ]));

        $response->assertOk();
        $response->assertSee('Library Keys');
        $response->assertDontSee('Gym Bottle');
    }

    public function test_admin_can_export_filtered_items_as_csv(): void
    {
        $admin = $this->userWithRole('admin');
        $reporter = $this->userWithRole('user', ['name' => 'Jane Reporter']);

        $reporter->items()->create([
            'name' => 'Blue Wallet',
            'description' => 'Leather bifold wallet.',
            'location' => 'Student Union',
            'status' => 'unclaimed',
        ]);

        $reporter->items()->create([
            'name' => 'Red Scarf',
            'description' => 'Wool scarf.',
            'location' => 'Library',
            'status' => 'claimed',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'status' => 'unclaimed',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Blue Wallet', $csv);
        $this->assertStringNotContainsString('Red Scarf', $csv);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');

        return User::factory()->create($attributes)->assignRole($role);
    }
}
