<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Slug otomatis dari judul/nama (unik). Slug yang diisi manual dipertahankan.
 * Model bisa mengatur `protected string $slugSource = 'title';`.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function (self $model): void {
            $source = $model->slugSource ?? 'title';

            if (blank($model->slug)) {
                $model->slug = $model->uniqueSlug(Str::slug((string) $model->{$source}) ?: 'item');
            }
        });
    }

    protected function uniqueSlug(string $base): string
    {
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->whereKeyNot($this->getKey())->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
