<?php

namespace App\Mail;

use App\Backup\OffsiteBackup;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Peringatan ke operator: salinan backup di Google Drive terlambat / gagal. Tanpa token atau data siswa. */
class OffsiteBackupStale extends Mailable
{
    public function __construct(public readonly ?string $lastSuccessAt, public readonly ?string $lastError) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Website sekolah] Backup Google Drive bermasalah');
    }

    public function content(): Content
    {
        return new Content(htmlString: nl2br(e(
            'Salinan backup di Google Drive belum diperbarui lebih dari '.OffsiteBackup::MAX_AGE_HOURS." jam.\n\n"
            .'Terakhir berhasil: '.($this->lastSuccessAt ?? 'belum pernah')."\n"
            .'Galat terakhir: '.($this->lastError ?? '-')."\n\n"
            .'Periksa menu Sistem > Status backup di panel, atau hubungi pengelola teknis.'
        )));
    }
}
