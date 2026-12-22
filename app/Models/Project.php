<?php

namespace App\Models;

use App\Concerns\Publishable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string|null $url
 * @property string|null $repo_url
 * @property string|null $image
 * @property list<array{path: string, caption: string|null}>|null $screenshots
 * @property bool $is_published
 * @property int $sort_order
 */
#[Fillable(['name', 'slug', 'description', 'url', 'repo_url', 'image', 'screenshots', 'is_published', 'sort_order'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, Publishable;

    public const MAX_SCREENSHOTS = 12;

    public function uploadColumn(): string
    {
        return 'image';
    }

    /**
     * @return list<string>
     */
    public function uploadColumns(): array
    {
        return ['image', 'screenshots'];
    }

    /**
     * @return list<string>
     */
    public function pathsIn(mixed $value): array
    {
        return is_array($value) ? array_column($value, 'path') : (is_string($value) && $value !== '' ? [$value] : []);
    }

    /**
     * @return list<array{url: string, caption: string|null}>
     */
    public function gallery(): array
    {
        return array_map(fn (array $shot): array => [
            'url' => Storage::disk('public')->url($shot['path']),
            'caption' => $shot['caption'] ?? null,
        ], $this->screenshots ?? []);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'screenshots' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
