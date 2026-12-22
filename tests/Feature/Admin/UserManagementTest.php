<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_create_a_verified_user(): void
    {
        Livewire::test('pages::admin.users.form')
            ->set('name', 'New Person')
            ->set('email', 'New@Example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_new_user_needs_a_unique_email_and_a_password(): void
    {
        Livewire::test('pages::admin.users.form')
            ->set('name', 'Copy')
            ->set('email', $this->admin->email)
            ->call('save')
            ->assertHasErrors(['email', 'password']);

        $this->assertSame(1, User::count());
    }

    public function test_editing_without_a_password_keeps_it_and_can_grant_admin(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        Livewire::test('pages::admin.users.form', ['user' => $user])
            ->set('name', 'Renamed')
            ->set('is_admin', true)
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame($hash, $user->password);
        $this->assertTrue($user->is_admin);
    }

    public function test_admins_cannot_demote_or_delete_themselves(): void
    {
        Livewire::test('pages::admin.users.form', ['user' => $this->admin])
            ->set('is_admin', false)
            ->call('save');

        $this->assertTrue($this->admin->refresh()->is_admin);

        Livewire::test('pages::admin.users.index')
            ->call('delete', $this->admin->id)
            ->assertForbidden();

        $this->assertModelExists($this->admin);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $user = User::factory()->create();

        Livewire::test('pages::admin.users.index')->call('delete', $user->id);

        $this->assertModelMissing($user);
    }

    public function test_the_last_admin_cannot_delete_their_account(): void
    {
        Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertHasErrors('password');

        $this->assertModelExists($this->admin);
    }
}
