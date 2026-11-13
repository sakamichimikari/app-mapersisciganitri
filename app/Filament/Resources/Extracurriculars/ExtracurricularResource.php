<?php

namespace App\Filament\Resources\Extracurriculars;

use App\Filament\Resources\Extracurriculars\Pages\CreateExtracurricular;
use App\Filament\Resources\Extracurriculars\Pages\EditExtracurricular;
use App\Filament\Resources\Extracurriculars\Pages\ListExtracurriculars;
use App\Filament\Support\Fields;
use App\Models\Extracurricular;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExtracurricularResource extends Resource
{
    protected static ?string $model = Extracurricular::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 27;

    protected static ?string $modelLabel = 'ekstrakurikuler';

    protected static ?string $pluralModelLabel = 'Ekstrakurikuler';

    protected static ?string $slug = 'ekstrakurikuler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('name')->label('Nama kegiatan')->required()->maxLength(120)->placeholder('Contoh: Pramuka'),
                        Fields::richText('description', 'Keterangan', 'ekskul/lampiran'),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make()->schema([
                        TextInput::make('schedule')->label('Jadwal')->maxLength(120)->placeholder('Contoh: Jumat, 14.00–15.30'),
                        TextInput::make('coach')->label('Pembina')->maxLength(120)->placeholder('Contoh: Ibu Siti Aminah, S.Pd.'),
                        TextInput::make('sort')->label('Urutan')->numeric()->default(0)->minValue(0)->helperText('Angka kecil tampil lebih dulu.'),
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                        Fields::image('image', 'ekskul', 'Foto (opsional)', 1600, '4:3'),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Kegiatan')->searchable()
                    ->description(fn (Extracurricular $record): ?string => $record->schedule),
                TextColumn::make('coach')->label('Pembina')->visibleFrom('md'),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada ekstrakurikuler')
            ->emptyStateDescription('Tambahkan kegiatan seperti Pramuka, Seni Tari, atau Futsal beserta jadwal dan pembinanya.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExtracurriculars::route('/'),
            'create' => CreateExtracurricular::route('/buat'),
            'edit' => EditExtracurricular::route('/{record}/ubah'),
        ];
    }
}
