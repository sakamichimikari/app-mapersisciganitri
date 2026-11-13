<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    public function getSubheading(): ?string
    {
        return 'Balas lewat email atau WhatsApp sesuai kontak pengirim, lalu tandai "sudah dibalas". Pesan otomatis dihapus setelah 1 tahun.';
    }
}
