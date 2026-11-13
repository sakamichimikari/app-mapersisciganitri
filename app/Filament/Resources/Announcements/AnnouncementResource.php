<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Models\Announcement;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static ?string $slug = 'pengumuman';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label('Judul')->required()->maxLength(200)->columnSpanFull()
                ->placeholder('Contoh: Libur Hari Guru, 25 November'),
            Textarea::make('body')->label('Isi pengumuman')->rows(5)->columnSpanFull(),
            Toggle::make('is_important')
                ->label('Penting')
                ->helperText('Pengumuman penting tampil sebagai pita kuning di atas beranda.')
                ->columnSpanFull(),
            DateTimePicker::make('published_at')->label('Mulai tampil')->seconds(false)->native(false)
                ->displayFormat('j M Y, H:i')->helperText('Kosongkan = sekarang.'),
            DateTimePicker::make('visible_until')->label('Tampil sampai')->seconds(false)->native(false)
                ->displayFormat('j M Y, H:i')->helperText('Kosongkan = tidak dibatasi.')->afterOrEqual('published_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->limit(70),
                IconColumn::make('is_important')->label('Penting')->boolean()
                    ->trueIcon(Heroicon::OutlinedExclamationTriangle)->trueColor('warning')->falseIcon(null),
                TextColumn::make('published_at')->label('Mulai')->date('j M Y'),
                TextColumn::make('visible_until')->label('Sampai')->date('j M Y')->placeholder('Tidak dibatasi'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada pengumuman');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnnouncements::route('/')];
    }
}
