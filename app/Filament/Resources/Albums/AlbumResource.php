<?php

namespace App\Filament\Resources\Albums;

use App\Filament\Resources\Albums\Pages\CreateAlbum;
use App\Filament\Resources\Albums\Pages\EditAlbum;
use App\Filament\Resources\Albums\Pages\ListAlbums;
use App\Filament\Support\Fields;
use App\Models\Album;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AlbumResource extends Resource
{
    protected static ?string $model = Album::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 25;

    protected static ?string $modelLabel = 'album';

    protected static ?string $pluralModelLabel = 'Galeri';

    protected static ?string $slug = 'galeri';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')
                            ->label('Judul album')
                            ->required()
                            ->maxLength(200)
                            ->placeholder('Contoh: Peringatan Hari Kemerdekaan 2026'),
                        Textarea::make('description')->label('Keterangan singkat')->rows(3)->maxLength(1000),
                        Fields::image('photos', 'galeri', 'Foto', 1600)
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->maxFiles(60)
                            ->panelLayout('grid')
                            ->required()
                            ->helperText('Maks. 60 foto, masing-masing 4 MB. Foto pertama menjadi sampul; geser untuk mengubah urutan. Unggah foto anak hanya bila orang tuanya sudah memberi izin.'),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make()->schema([
                        DatePicker::make('taken_on')->label('Tanggal kegiatan')->native(false)->displayFormat('j M Y'),
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('taken_on', 'desc')
            ->columns([
                ImageColumn::make('cover')->label('')->disk('public')
                    ->state(fn (Album $record): ?string => $record->cover())
                    ->imageHeight(48)->visibleFrom('md'),
                TextColumn::make('title')->label('Album')->searchable()->limit(60)
                    ->description(fn (Album $record): string => $record->photoCount().' foto'),
                TextColumn::make('taken_on')->label('Tanggal')->date('j M Y')->sortable(),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada album')
            ->emptyStateDescription('Buat album untuk foto kegiatan sekolah, misalnya upacara, lomba, atau kegiatan kelas.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlbums::route('/'),
            'create' => CreateAlbum::route('/buat'),
            'edit' => EditAlbum::route('/{record}/ubah'),
        ];
    }
}
