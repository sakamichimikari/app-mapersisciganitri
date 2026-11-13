<?php

namespace App\Models;

use App\Audit\Auditable;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Halaman statis (sarana prasarana, struktur organisasi, kebijakan privasi, dll.). */
class Page extends Model
{
    use Auditable, HasSlug, SanitizesHtml;

    protected $guarded = ['id'];

    protected array $htmlFields = ['body'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'show_in_menu' => 'boolean',
        ];
    }

    /** @param  Builder<Page>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
