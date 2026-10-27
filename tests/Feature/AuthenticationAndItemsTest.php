<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationAndItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_item_list_but_must_log_in_to_view_details(): void
    {
        $owner = User::factory()->create();
        $item = $owner->items()->create([
            'name' => 'Found keys',
            'description' => 'A set of keys',
            'location' => 'Cafeteria',
            'status' => 'unclaimed',
        ]);

        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee('Found keys')
            ->assertDontSee(route('items.show', $item));

        $this->get(route('items.show', $item))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('items.index'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_can_register_and_receives_only_the_user_role(): void
    {
        Role::findOrCreate('admin', 'web');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create an account');

        $this->post(route('register'), [
            'name' => 'New Member',
            'email' => 'new-member@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'admin',
        ])->assertRedirect(route('items.index'));

        $user = User::query()->where('email', 'new-member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_registration_rejects_duplicate_email_and_mismatched_passwords(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from(route('register'))->post(route('register'), [
            'name' => 'New Member',
            'email' => 'taken@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'different-password',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseMissing('users', ['name' => 'New Member']);
    }

    public function test_user_role_can_create_an_item_without_setting_its_status(): void
    {
        $user = $this->userWithRole('user');
        $this->actingAs($user);
        $itemData = [
            'name' => 'Blue backpack',
            'description' => 'Found near the library',
            'location' => 'Library',
        ];

        $this->get(route('items.create'))
            ->assertOk()
            ->assertDontSee('name="status"', false);

        $this->post(route('items.store'), [...$itemData, 'status' => 'claimed'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseMissing('items', ['name' => $itemData['name']]);

        $this->post(route('items.store'), $itemData)
            ->assertRedirect(route('items.index'));

        $item = Item::query()->where('name', $itemData['name'])->firstOrFail();
        $this->assertSame($user->id, $item->user_id);
        $this->assertSame('unclaimed', $item->status);
    }

    public function test_user_role_cannot_view_edit_update_or_delete_items(): void
    {
        $owner = User::factory()->create();
        $item = $owner->items()->create([
            'name' => 'Found keys',
            'description' => 'A set of keys',
            'location' => 'Cafeteria',
            'status' => 'unclaimed',
        ]);

        $this->actingAs($this->userWithRole('user'));

        $this->get(route('items.show', $item))->assertForbidden();
        $this->get(route('items.edit', $item))->assertForbidden();

        $this->put(route('items.update', $item), [
            'name' => 'Changed by user',
            'description' => 'This must not be saved',
            'location' => 'Elsewhere',
            'status' => 'claimed',
        ])->assertForbidden();

        $this->delete(route('items.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Found keys',
            'status' => 'unclaimed',
        ]);
    }

    public function test_admin_role_can_change_status_edit_and_delete_any_item(): void
    {
        $owner = User::factory()->create();
        $admin = $this->userWithRole('admin');
        $item = $owner->items()->create([
            'name' => 'Found keys',
            'description' => 'A set of keys',
            'location' => 'Cafeteria',
            'status' => 'unclaimed',
        ]);

        $this->actingAs($admin);

        $this->get(route('items.edit', $item))
            ->assertOk()
            ->assertSee('name="status"', false);

        $this->put(route('items.update', $item), [
            'name' => 'Found keys',
            'description' => 'A set of keys',
            'location' => 'Cafeteria',
            'status' => 'claimed',
        ])->assertRedirect(route('items.show', $item));

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);

        $this->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_user_without_an_application_role_cannot_create_items(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('items.create'))
            ->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        Role::findOrCreate($role, 'web');

        return User::factory()->create()->assignRole($role);
    }
}
