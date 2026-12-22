<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Shared behaviour for content listed on the public landing page.
 */
trait Publishable
{
    public static function bootPublishable(): void
    {
        static::updated(function (self $model): void {
            foreach ($model->uploadColumns() as $column) {
                if ($model->wasChanged($column)) {
                    Storage::disk('public')->delete(array_values(array_diff(
                        $model->pathsIn($model->getOriginal($column)),
                        $model->pathsIn($model->getAttribute($column)),
                    )));
                }
            }
        });

        static::deleted(function (self $model): void {
            foreach ($model->uploadColumns() as $column) {
                Storage::disk('public')->delete($model->pathsIn($model->getAttribute($column)));
            }
        });
    }

    /**
     * The column holding files on the public disk.
     */
    abstract public function uploadColumn(): string;

    /**
     * Every column holding files on the public disk; override when there is more than one.
     *
     * @return list<string>
     */
    public function uploadColumns(): array
    {
        return [$this->uploadColumn()];
    }

    /**
     * The file paths held by a value of the upload column.
     *
     * @return list<string>
     */
    public function pathsIn(mixed $value): array
    {
        return is_string($value) && $value !== '' ? [$value] : [];
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }
}
