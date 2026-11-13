<?php

namespace App\Audit;

use Illuminate\Database\Eloquent\Model;

/**
 * Catat create/update/delete model ke audit log (docs 06 §6, 08 C1).
 *
 * Di model, opsional:
 * - `protected array $auditExclude = [...]`  field yang tidak dicatat sama sekali;
 * - `protected array $auditSensitive = [...]` field sensitif: hanya NAMA field yang dicatat,
 *   nilainya diganti "(disembunyikan)". Pakai untuk NIK, KK, alamat, dll.
 */
trait Auditable
{
    /** Selalu dikecualikan dari semua model. */
    private static array $alwaysExcluded = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created', $model->auditValues($model->getAttributes())));

        static::updated(function (Model $model): void {
            $changes = [];

            foreach ($model->auditValues($model->getChanges()) as $field => $new) {
                $changes[$field] = $new === AuditLogger::HIDDEN_VALUE
                    ? AuditLogger::HIDDEN_VALUE
                    : ['dari' => $model->getOriginal($field), 'menjadi' => $new];
            }

            if ($changes !== []) {
                $model->writeAudit('updated', $changes);
            }
        });

        static::deleted(fn (Model $model) => $model->writeAudit('deleted', null));
    }

    /** @param  array<string, mixed>|null  $changes */
    protected function writeAudit(string $action, ?array $changes): void
    {
        app(AuditLogger::class)->record($action, $this, $changes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditValues(array $attributes): array
    {
        $excluded = array_merge(self::$alwaysExcluded, $this->auditExclude ?? [], $this->getHidden());
        $sensitive = $this->auditSensitive ?? [];
        $values = [];

        foreach ($attributes as $field => $value) {
            if (in_array($field, $excluded, true) && ! in_array($field, $sensitive, true)) {
                continue;
            }

            $values[$field] = in_array($field, $sensitive, true) ? AuditLogger::HIDDEN_VALUE : $value;
        }

        return $values;
    }
}
