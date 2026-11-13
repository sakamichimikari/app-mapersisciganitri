<?php

namespace App\Filament\Resources\Slides;

use App\Filament\Resources\Slides\Pages\ManageSlides;
use App\Filament\Support\Fields;
use App\Models\Slide;
use App\Support\SafeUrl;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class SlideResource extends Resource
{
    protected static ?string $model = Slide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'gambar beranda';

    protected static ?string $pluralModelLabel = 'Gambar beranda';

    protected static ?string $slug = 'gambar-beranda';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Fields::image('image', 'beranda', 'Foto', 2000, '16:9')
                ->required()
                ->helperText('Pakai foto asli kegiatan atau gedung sekolah, posisi mendatar. Foto siswa hanya bila ada izin orang tua.')
                ->columnSpanFull(),
            TextInput::make('image_alt')->label('Keterangan foto')->columnSpanFull()
                ->placeholder('Contoh: Upacara bendera hari Senin di halaman sekolah'),
            TextInput::make('title')->label('Judul (opsional)')->maxLength(120),
            TextInput::make('subtitle')->label('Kalimat pendek (opsional)')->maxLength(200),
            TextInput::make('cta_label')->label('Tulisan tombol (opsional)')->placeholder('Contoh: Info SPMB'),
            TextInput::make('cta_url')->label('Tombol menuju ke')->placeholder('/spmb')
                ->helperText('Alamat di website ini, mis. /spmb, atau alamat lengkap yang diawali https://')
                ->regex(SafeUrl::PATTERN)
                ->validationMessages(['regex' => 'Isi dengan alamat di website ini (diawali /) atau alamat lengkap yang diawali https://.'])
                ->maxLength(500)
                ->requiredWith('cta_label'),
            Toggle::make('is_active')->label('Tampilkan')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->imageWidth(96)->imageHeight(54),
                TextColumn::make('title')->label('Judul')->placeholder('(tanpa judul)')
                    ->description(fn (Slide $record): ?string => $record->subtitle),
                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada gambar beranda')
            ->emptyStateDescription('Tanpa gambar, beranda tetap tampil dengan sambutan dan info sekolah.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageSlides::route('/')];
    }
}
