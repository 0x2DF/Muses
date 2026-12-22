<?php

namespace Tests\Feature;

use App\Models\AllowedDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceWhitelistTest extends TestCase
{
    use RefreshDatabase;

    public function test_localhost_is_allowed_by_default(): void
    {
        $this->get(route('home'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '::1'])->get(route('home'))->assertOk();
    }

    public function test_unlisted_devices_are_refused_everywhere(): void
    {
        $stranger = ['REMOTE_ADDR' => '203.0.113.9'];

        $this->withServerVariables($stranger)->get(route('home'))->assertForbidden();
        $this->withServerVariables($stranger)->get(route('login'))->assertForbidden();
        $this->withServerVariables($stranger)->getJson(route('services.status'))->assertForbidden();
    }

    public function test_a_device_is_let_in_once_added_by_address_or_range(): void
    {
        AllowedDevice::factory()->create(['address' => '203.0.113.9']);
        AllowedDevice::factory()->create(['address' => '192.168.1.0/24']);
        AllowedDevice::factory()->create(['address' => '2001:db8::/32']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get(route('home'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.77'])->get(route('home'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::5'])->get(route('home'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.2.77'])->get(route('home'))->assertForbidden();
    }

    public function test_the_localhost_entries_are_built_in_and_cannot_be_deleted(): void
    {
        $this->assertSame(2, AllowedDevice::where('is_protected', true)->count());

        AllowedDevice::where('is_protected', true)->get()->each(fn (AllowedDevice $device) => $device->delete());

        $this->assertSame(2, AllowedDevice::count());
        $this->get(route('home'))->assertOk();
    }

    public function test_addresses_and_ranges_are_validated(): void
    {
        foreach (['192.168.1.20', '10.0.0.0/8', '::1', 'fe80::/10'] as $valid) {
            $this->assertTrue(AllowedDevice::isValidAddress($valid), $valid);
        }

        foreach (['', 'abc', '999.1.1.1', '10.0.0.0/33', '::1/129', '10.0.0.0/', '10.0.0.0/-1'] as $invalid) {
            $this->assertFalse(AllowedDevice::isValidAddress($invalid), $invalid);
        }
    }
}
