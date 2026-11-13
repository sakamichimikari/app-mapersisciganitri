<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Pesan dari form kontak. Ditampilkan sebagai teks biasa; disimpan 1 tahun (06 §4, 08 C15). */
class ContactMessage extends Model
{
    use Auditable, MassPrunable;

    public const STATUSES = [
        'baru' => 'Baru',
        'dibaca' => 'Sudah dibaca',
        'dibalas' => 'Sudah dibalas',
    ];

    protected $guarded = ['id'];

    /** Isi pesan & kontak pengirim tidak disalin ke audit log. */
    protected array $auditSensitive = ['name', 'contact', 'subject', 'message', 'ip'];

    /** @return Builder<ContactMessage> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYear());
    }
}
