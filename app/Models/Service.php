<?php

namespace App\Models;

use App\Concerns\Publishable;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string $url
 * @property string|null $icon
 * @property string|null $logo
 * @property int|null $category_id
 * @property string $popup_style
 * @property list<array{path: string, caption: string|null}>|null $images
 * @property bool $is_published
 * @property int $sort_order
 */
#[Fillable(['name', 'slug', 'description', 'url', 'icon', 'logo', 'category_id', 'popup_style', 'images', 'is_published', 'sort_order'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, Publishable;

    /**
     * Font Awesome solid icon names (as shown on the landing page) an admin can choose from.
     *
     * @var list<string>
     */
    public const ICONS = [
        'bolt',
        'book-open',
        'brain',
        'camera',
        'certificate',
        'chart-area',
        'chart-line',
        'cloud',
        'code',
        'code-branch',
        'cog',
        'comments',
        'database',
        'dumbbell',
        'file-lines',
        'film',
        'gamepad',
        'globe',
        'graduation-cap',
        'headphones',
        'house',
        'key',
        'list-check',
        'lock',
        'mobile-alt',
        'music',
        'network-wired',
        'photo-film',
        'rocket',
        'server',
        'shield-alt',
        'shield-halved',
        'skull-crossbones',
        'spell-check',
    ];

    /**
     * What opens from a service's tab on the landing page.
     *
     * @var array<string, string>
     */
    public const POPUP_STYLES = [
        'text' => 'Text popup',
        'carousel' => 'Image carousel',
        'gallery' => 'Alternate gallery',
    ];

    public const MAX_IMAGES = 12;

    /**
     * The host and port the service is reached at, e.g. "localhost:3456".
     */
    public function address(): string
    {
        $parts = parse_url($this->url);

        return ($parts['host'] ?? $this->url).(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Opens a connection to the service's host and port, as a quick "is it up" check.
     *
     * @return int|null Milliseconds the connection took, or null when it could not be made.
     */
    public function probe(float $timeout = 0.5): ?int
    {
        return self::probeMany([$this], $timeout)[$this->id];
    }

    /**
     * Checks several services at once, so the wait is one timeout however many are down.
     *
     * @param  iterable<Service>  $services
     * @return array<int, int|null> Milliseconds the connection took by service id, or null when it could not be made.
     */
    public static function probeMany(iterable $services, float $timeout = 0.5): array
    {
        $results = [];
        $targets = [];

        foreach ($services as $service) {
            $results[$service->id] = null;
            $parts = parse_url($service->url);

            if (isset($parts['host'])) {
                $port = $parts['port'] ?? (($parts['scheme'] ?? 'http') === 'https' ? 443 : 80);
                // A name such as "localhost" may resolve to IPv6 first, where a server listening on IPv4 only never answers.
                $targets[$service->id] = [trim(gethostbyname($parts['host']), '[]'), $port];
            }
        }

        return function_exists('socket_create')
            ? self::connectAll($targets, $results, $timeout)
            : self::connectInTurn($targets, $results, $timeout);
    }

    /**
     * Starts every connection without waiting, then collects the ones that succeed before the timeout.
     *
     * @param  array<int, array{string, int}>  $targets
     * @param  array<int, int|null>  $results
     * @return array<int, int|null>
     */
    private static function connectAll(array $targets, array $results, float $timeout): array
    {
        $start = hrtime(true);
        $pending = [];

        foreach ($targets as $id => [$address, $port]) {
            $socket = @socket_create(str_contains($address, ':') ? AF_INET6 : AF_INET, SOCK_STREAM, SOL_TCP);

            if ($socket === false) {
                continue;
            }

            socket_set_nonblock($socket);
            @socket_connect($socket, $address, $port);
            $pending[$id] = $socket;
        }

        while ($pending !== [] && ($remaining = $timeout - (hrtime(true) - $start) / 1_000_000_000) > 0) {
            $read = null;
            $writable = $pending;
            $failed = $pending;

            if (! socket_select($read, $writable, $failed, (int) $remaining, (int) (fmod($remaining, 1) * 1_000_000))) {
                break;
            }

            foreach ($writable as $id => $socket) {
                if (socket_get_option($socket, SOL_SOCKET, SO_ERROR) === 0) {
                    $results[$id] = max(1, (int) round((hrtime(true) - $start) / 1_000_000));
                }

                unset($pending[$id]);
            }

            foreach ($failed as $id => $socket) {
                unset($pending[$id]);
            }
        }

        return $results;
    }

    /**
     * The fallback without the sockets extension: one connection after the other.
     *
     * @param  array<int, array{string, int}>  $targets
     * @param  array<int, int|null>  $results
     * @return array<int, int|null>
     */
    private static function connectInTurn(array $targets, array $results, float $timeout): array
    {
        foreach ($targets as $id => [$address, $port]) {
            $start = hrtime(true);
            $socket = @stream_socket_client('tcp://'.(str_contains($address, ':') ? "[{$address}]" : $address).":{$port}", $errorCode, $errorMessage, $timeout);

            if ($socket !== false) {
                fclose($socket);
                $results[$id] = max(1, (int) round((hrtime(true) - $start) / 1_000_000));
            }
        }

        return $results;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function uploadColumn(): string
    {
        return 'images';
    }

    /**
     * @return list<string>
     */
    public function uploadColumns(): array
    {
        return ['images', 'logo'];
    }

    /**
     * @return list<string>
     */
    public function pathsIn(mixed $value): array
    {
        return is_array($value) ? array_column($value, 'path') : (is_string($value) && $value !== '' ? [$value] : []);
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /**
     * @return list<array{url: string, caption: string|null}>
     */
    public function gallery(): array
    {
        return array_map(fn (array $image): array => [
            'url' => Storage::disk('public')->url($image['path']),
            'caption' => $image['caption'],
        ], $this->images ?? []);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
