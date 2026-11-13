<?php

namespace App\Models\Concerns;

use Stevebauman\Purify\Facades\Purify;

/**
 * Bersihkan HTML dari editor sebelum disimpan (docs 06 §5: cegah XSS lewat berita).
 * Model mendaftarkan field-nya: `protected array $htmlFields = ['body'];`.
 */
trait SanitizesHtml
{
    public static function bootSanitizesHtml(): void
    {
        static::saving(function (self $model): void {
            foreach ($model->htmlFields ?? [] as $field) {
                if (filled($model->{$field})) {
                    $model->{$field} = Purify::clean((string) $model->{$field});
                }
            }
        });
    }
}
