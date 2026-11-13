<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;

/** Field yang dipakai berulang di CMS, supaya aturan upload & editor seragam. */
final class Fields
{
    /**
     * Gambar konten publik (docs 06 §5, 08 C16): hanya JPG/PNG/WebP (tanpa SVG), maks 4 MB,
     * dikecilkan di browser sebelum diunggah (hemat kuota & sekaligus membuang data EXIF/GPS).
     */
    public static function image(string $name, string $directory, string $label = 'Gambar', int $width = 1600, ?string $ratio = null): FileUpload
    {
        $field = FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(4096)
            ->imageEditor()
            ->imageResizeMode('contain')
            ->imageResizeTargetWidth((string) $width)
            ->imageResizeUpscale(false)
            ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::random(32).'.'.$file->guessExtension());

        return $ratio ? $field->imageEditorAspectRatios([$ratio])->imageCropAspectRatio($ratio) : $field;
    }

    /** Editor teks berformat. HTML-nya tetap dibersihkan lagi di model (SanitizesHtml). */
    public static function richText(string $name, string $label, string $attachmentsDirectory = 'lampiran'): RichEditor
    {
        return RichEditor::make($name)
            ->label($label)
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'link'],
                ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote'],
                ['attachFiles', 'table'],
                ['undo', 'redo'],
            ])
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory($attachmentsDirectory)
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->fileAttachmentsMaxSize(4096);
    }

    /** Slug URL: otomatis dari judul bila dikosongkan. */
    public static function slug(): TextInput
    {
        return TextInput::make('slug')
            ->label('Alamat halaman')
            ->prefix('/…/')
            ->maxLength(255)
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->helperText('Boleh dikosongkan, nanti dibuat otomatis dari judul.');
    }
}
