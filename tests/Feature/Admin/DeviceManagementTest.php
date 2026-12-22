<?php

namespace Tests\Feature\Admin;

use App\Models\AllowedDevice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_sees_the_built_in_localhost_entries_without_delete_buttons(): void
    {
        $this->get(route('admin.devices.index'))
            ->assertOk()
            ->assertSee('Localhost (IPv4)')
            ->assertSee('127.0.0.0/8')
            ->assertSee('Built in')
            ->assertSee('This device')
            ->assertDontSee('wire:click="delete');
    }

    public function test_admin_can_allow_edit_and_remove_a_device(): void
    {
        Livewire::test('pages::admin.devices.form')
            ->set('name', 'Laptop')
            ->set('address', ' 192.168.1.20 ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.devices.index'));

        $device = AllowedDevice::where('address', '192.168.1.20')->sole();

        Livewire::test('pages::admin.devices.form', ['device' => $device])
            ->set('address', '192.168.1.0/24')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('192.168.1.0/24', $device->refresh()->address);

        Livewire::test('pages::admin.devices.index')->call('delete', $device->id);

        $this->assertModelMissing($device);
    }

    public function test_address_must_be_valid_and_unique(): void
    {
        AllowedDevice::factory()->create(['address' => '192.168.1.20']);

        Livewire::test('pages::admin.devices.form')
            ->set('name', 'Laptop')
            ->set('address', 'not-an-address')
            ->call('save')
            ->assertHasErrors(['address']);

        Livewire::test('pages::admin.devices.form')
            ->set('name', 'Again')
            ->set('address', '192.168.1.20')
            ->call('save')
            ->assertHasErrors(['address']);
    }

    public function test_built_in_entries_cannot_be_edited_or_deleted(): void
    {
        $localhost = AllowedDevice::where('is_protected', true)->first();

        Livewire::test('pages::admin.devices.index')->call('delete', $localhost->id)->assertForbidden();
        Livewire::test('pages::admin.devices.form', ['device' => $localhost])->assertForbidden();

        $this->assertModelExists($localhost);
    }

    public function test_the_entry_that_lets_the_current_device_in_cannot_be_removed(): void
    {
        $own = AllowedDevice::factory()->create(['address' => '127.0.0.1']);

        Livewire::test('pages::admin.devices.index')->call('delete', $own->id);

        $this->assertModelExists($own);
    }

    public function test_only_admins_reach_the_devices_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.devices.index'))->assertForbidden();
        $this->get(route('admin.devices.create'))->assertForbidden();
    }
}
