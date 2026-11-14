<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Undangan akun portal orang tua. Token & kode hanya tersimpan sebagai hash. */
class Invitation extends Model
{
    use Auditable, MassPrunable;

    public const VALID_DAYS = 7;

    public const MAX_CODE_ATTEMPTS = 5;

    public const STATUSES = [
        'antre' => 'Dalam antrean',
        'terkirim' => 'Terkirim',
        'diterima' => 'Sudah aktif',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'code_hash'];

    protected array $auditExclude = ['token_hash', 'code_hash'];

    protected array $auditSensitive = ['email'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Retensi (SEC-31, 08 §5): undangan yang tidak pernah dipakai (belum/ tidak diterima) dan sudah
     * kedaluwarsa lebih dari 30 hari dihapus: baris itu memuat email ortu dan hash token/kode.
     * Undangan yang sudah diterima dipertahankan sebagai riwayat aktivasi.
     *
     * @return Builder<Invitation>
     */
    public function prunable(): Builder
    {
        return static::where('status', '!=', 'diterima')->where('expires_at', '<', now()->subDays(30));
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function isUsable(): bool
    {
        return in_array($this->status, ['antre', 'terkirim'], true)
            && $this->expires_at->isFuture()
            && $this->failed_attempts < self::MAX_CODE_ATTEMPTS;
    }

    public function displayStatus(): string
    {
        if (in_array($this->status, ['antre', 'terkirim'], true) && $this->expires_at->isPast()) {
            return 'Kedaluwarsa';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }
}
