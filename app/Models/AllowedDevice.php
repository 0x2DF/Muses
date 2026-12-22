<?php

namespace App\Models;

use Database\Factories\AllowedDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * A device (an IP address, or a range such as 192.168.1.0/24) that is allowed to reach the site.
 *
 * @property int $id
 * @property string $name
 * @property string $address
 * @property bool $is_protected
 */
#[Fillable(['name', 'address'])]
class AllowedDevice extends Model
{
    /** @use HasFactory<AllowedDeviceFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // The built-in localhost entries stay, whatever calls delete().
        static::deleting(fn (self $device): bool => ! $device->is_protected);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_protected' => 'boolean'];
    }

    /**
     * Whether an IPv4 or IPv6 address, or a CIDR range of either, is well formed.
     */
    public static function isValidAddress(string $address): bool
    {
        [$ip, $prefix] = array_pad(explode('/', $address, 2), 2, null);

        $version = match (true) {
            filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false => 32,
            filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false => 128,
            default => null,
        };

        if ($version === null) {
            return false;
        }

        return $prefix === null || (ctype_digit($prefix) && (int) $prefix <= $version);
    }

    /**
     * Whether an address is covered by any allowed device.
     */
    public static function allows(?string $ip): bool
    {
        return $ip !== null && IpUtils::checkIp($ip, self::query()->pluck('address')->all());
    }

    /**
     * Whether this entry covers the given address.
     */
    public function covers(?string $ip): bool
    {
        return $ip !== null && IpUtils::checkIp($ip, $this->address);
    }
}
