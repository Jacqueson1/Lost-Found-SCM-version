<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClaimsAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_one_claim_for_an_unclaimed_item(): void
    {
        $owner = User::factory()->create();
        $claimant = $this->userWithRole('user', ['phone' => '+1 555 0100']);
        $item = $this->itemOwnedBy($owner);

        $this->actingAs($claimant)
            ->post(route('items.claim.store', $item), [
                'explanation' => 'I lost this backpack during my morning commute.',
                'identifying_details' => 'There is a small blue patch inside the front pocket.',
            ])
            ->assertRedirect(route('claims.index'));

        $claim = ItemClaim::query()->firstOrFail();

        $this->assertSame('pending', $claim->status);
        $this->assertSame($claimant->id, $claim->user_id);
        $this->assertSame('unclaimed', $item->fresh()->status);
    }

    public function test_item_accepts_only_one_pending_claim_and_owner_cannot_claim_own_item(): void
    {
        $owner = $this->userWithRole('user', ['phone' => '5550100']);
        $item = $this->itemOwnedBy($owner);
        $claimant = $this->userWithRole('user', ['phone' => '5550101']);
        $this->createClaim($item, $claimant);

        $otherClaimant = $this->userWithRole('user', ['phone' => '5550102']);

        $this->actingAs($otherClaimant)
            ->get(route('items.claim.create', $item))
            ->assertForbidden();

        $this->post(route('items.claim.store', $item), [
            'explanation' => 'I lost this backpack during my morning commute.',
            'identifying_details' => 'There is a small blue patch inside the front pocket.',
        ])->assertForbidden();

        $this->assertDatabaseCount('item_claims', 1);

        $this->actingAs($owner)
            ->get(route('items.claim.create', $item))
            ->assertForbidden();
    }

    public function test_user_must_add_phone_number_before_claiming(): void
    {
        $item = $this->itemOwnedBy(User::factory()->create());

        $this->actingAs($this->userWithRole('user'))
            ->get(route('items.claim.create', $item))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Add a phone number to your profile before submitting a claim.');
    }

    public function test_claim_requires_explanation_and_identifying_details(): void
    {
        $item = $this->itemOwnedBy(User::factory()->create());

        $this->actingAs($this->userWithRole('user', ['phone' => '5550100']))
            ->from(route('items.claim.create', $item))
            ->post(route('items.claim.store', $item), [
                'explanation' => 'Lost it.',
                'identifying_details' => 'Blue.',
            ])
            ->assertRedirect(route('items.claim.create', $item))
            ->assertSessionHasErrors(['explanation', 'identifying_details']);

        $this->assertDatabaseCount('item_claims', 0);
    }

    public function test_admin_approval_marks_item_claimed_and_records_reviewer(): void
    {
        $item = $this->itemOwnedBy(User::factory()->create());
        $claim = $this->createClaim($item, $this->userWithRole('user', ['phone' => '5550100']));
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.claims.approve', $claim))
            ->assertRedirect(route('admin.claims.index'));

        $this->assertDatabaseHas('item_claims', [
            'id' => $claim->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);
    }

    public function test_admin_decline_keeps_item_unclaimed(): void
    {
        $item = $this->itemOwnedBy(User::factory()->create());
        $claim = $this->createClaim($item, $this->userWithRole('user', ['phone' => '5550100']));

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('admin.claims.decline', $claim))
            ->assertRedirect(route('admin.claims.index'));

        $this->assertDatabaseHas('item_claims', [
            'id' => $claim->id,
            'status' => 'declined',
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'unclaimed',
        ]);
    }

    public function test_non_admin_cannot_review_a_claim(): void
    {
        $item = $this->itemOwnedBy(User::factory()->create());
        $claim = $this->createClaim($item, $this->userWithRole('user', ['phone' => '5550100']));

        $this->actingAs($this->userWithRole('user', ['phone' => '5550101']))
            ->get(route('admin.claims.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('user', ['phone' => '5550102']))
            ->post(route('admin.claims.approve', $claim))
            ->assertForbidden();

        $this->assertDatabaseHas('item_claims', [
            'id' => $claim->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'unclaimed',
        ]);
    }

    public function test_user_can_update_profile_and_password_without_changing_role(): void
    {
        $user = $this->userWithRole('user', ['password' => 'old-password']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Updated Member',
                'email' => 'updated@example.com',
                'phone' => '+1 555 0199',
                'current_password' => 'old-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
                'role' => 'admin',
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Updated Member', $user->name);
        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame('+1 555 0199', $user->phone);
        $this->assertTrue(Hash::check('new-secure-password', $user->password));
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_user_can_update_profile_without_entering_password_fields(): void
    {
        $user = $this->userWithRole('user', ['password' => 'existing-password']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Profile Updated',
                'email' => $user->email,
                'phone' => '5550111',
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Profile Updated', $user->name);
        $this->assertSame('5550111', $user->phone);
        $this->assertTrue(Hash::check('existing-password', $user->password));
    }

    public function test_profile_rejects_password_change_without_the_current_password(): void
    {
        $user = $this->userWithRole('user', ['password' => 'old-password']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '5550100',
                'current_password' => 'incorrect-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');

        return User::factory()->create($attributes)->assignRole($role);
    }

    private function itemOwnedBy(User $owner): Item
    {
        return $owner->items()->create([
            'name' => 'Blue backpack',
            'description' => 'A blue backpack',
            'location' => 'Library',
            'status' => 'unclaimed',
        ]);
    }

    private function createClaim(Item $item, User $claimant): ItemClaim
    {
        return $item->claims()->create([
            'user_id' => $claimant->id,
            'explanation' => 'I lost this backpack during my morning commute.',
            'identifying_details' => 'There is a small blue patch inside the front pocket.',
            'status' => 'pending',
        ]);
    }
}
