<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Filament\Support\Fields;
use App\Models\Staff;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Profil publik guru & tendik (docs 06 §4: tanpa NIP/NUPTK/HP pribadi). */
class StaffResource extends Resource
{
    protected static ?string $model = Staff::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 50;

    protected static ?string $modelLabel = 'guru/staf';

    protected static ?string $pluralModelLabel = 'Guru & staf';

    protected static ?string $slug = 'guru-dan-staf';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama lengkap dengan gelar')->required()->maxLength(150)
                ->placeholder('Contoh: Siti Aminah, S.Pd.')->columnSpanFull(),
            TextInput::make('position')->label('Jabatan')->required()->maxLength(100)
                ->placeholder('Contoh: Wali Kelas 4A'),
            TextInput::make('subject')->label('Mata pelajaran (opsional)')->maxLength(100)
                ->placeholder('Contoh: PJOK'),
            Select::make('group')->label('Kelompok')->options(Staff::GROUPS)->default('guru')->required()->native(false),
            TextInput::make('sort')->label('Urutan')->numeric()->default(0),
            Fields::image('photo', 'guru', 'Foto', 800, '1:1')->columnSpanFull(),
            Toggle::make('photo_consent')
                ->label('Yang bersangkutan setuju fotonya tampil di website')
                ->helperText('Tanpa persetujuan, website menampilkan inisial nama saja.')
                ->columnSpanFull(),
            Textarea::make('bio')->label('Perkenalan singkat (opsional)')->rows(3)->maxLength(500)->columnSpanFull(),
            Toggle::make('is_public')->label('Tampilkan di website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('photo')->label('')->disk('public')->circular()->imageSize(40),
                TextColumn::make('name')->label('Nama')->searchable()
                    ->description(fn (Staff $record): string => trim($record->position.($record->subject ? " · {$record->subject}" : ''))),
                TextColumn::make('group')->label('Kelompok')->formatStateUsing(fn (string $state): string => Staff::GROUPS[$state] ?? $state),
                ToggleColumn::make('is_public')->label('Tampil'),
            ])
            ->filters([SelectFilter::make('group')->label('Kelompok')->options(Staff::GROUPS)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada data guru & staf');
    }

    public static function getPages(): array
    {
        return ['index' => ManageStaff::route('/')];
    }
}
