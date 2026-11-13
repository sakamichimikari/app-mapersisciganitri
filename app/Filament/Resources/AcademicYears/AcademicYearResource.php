<?php

namespace App\Filament\Resources\AcademicYears;

use App\Auth\SudoMode;
use App\Filament\Resources\AcademicYears\Pages\ManageAcademicYears;
use App\Models\AcademicYear;
use App\Models\Semester;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'tahun ajaran';

    protected static ?string $pluralModelLabel = 'Tahun ajaran';

    protected static ?string $slug = 'tahun-ajaran';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Tahun ajaran')->required()->placeholder('2026/2027')
                ->regex('/^\d{4}\/\d{4}$/')->validationMessages(['regex' => 'Tulis dengan format 2026/2027.'])
                ->unique(ignoreRecord: true)->columnSpanFull(),
            DatePicker::make('starts_on')->label('Mulai')->native(false)->displayFormat('j M Y'),
            DatePicker::make('ends_on')->label('Selesai')->native(false)->displayFormat('j M Y')->afterOrEqual('starts_on'),
            Toggle::make('is_active')->label('Tahun ajaran berjalan')
                ->helperText('Hanya satu tahun ajaran yang aktif. Kelas, absensi, dan nilai mengikuti tahun aktif.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name', 'desc')
            ->columns([
                TextColumn::make('name')->label('Tahun ajaran')->weight('bold'),
                IconColumn::make('is_active')->label('Berjalan')->boolean(),
                TextColumn::make('active_semester')->label('Semester aktif')
                    ->state(fn (AcademicYear $record): ?string => $record->semesters->firstWhere('is_active', true)?->number === 2 ? 'Genap' : ($record->semesters->firstWhere('is_active', true) ? 'Ganjil' : null))
                    ->placeholder('-'),
                TextColumn::make('classrooms_count')->label('Jumlah kelas')->counts('classrooms'),
            ])
            ->recordActions([
                Action::make('activateSemester')
                    ->label('Atur semester')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->schema([
                        Radio::make('number')->label('Semester berjalan')
                            ->options([1 => 'Ganjil', 2 => 'Genap'])->required(),
                    ])
                    ->authorize(fn (AcademicYear $record): bool => auth()->user()->can('update', $record))
                    ->action(function (AcademicYear $record, array $data): void {
                        $record->update(['is_active' => true]);
                        Semester::where('academic_year_id', $record->id)->where('number', $data['number'])->first()?->update(['is_active' => true]);
                    }),
                EditAction::make(),
                // SEC-17: konfirmasi identitas, dan ditolak bila sudah ada absensi/nilai di kelas-kelasnya.
                SudoMode::guard(
                    DeleteAction::make()->modalDescription('Semua kelas di tahun ajaran ini ikut terhapus. Tahun ajaran yang sudah punya absensi atau nilai tidak bisa dihapus; biarkan sebagai arsip.'),
                    function (DeleteAction $action, AcademicYear $record): void {
                        if ($record->hasRecords()) {
                            Notification::make()->title('Tahun ajaran tidak bisa dihapus')
                                ->body('Sudah ada absensi atau nilai di tahun ajaran ini. Biarkan sebagai arsip.')
                                ->danger()->send();

                            $action->cancel();
                        }
                    },
                ),
            ])
            ->emptyStateHeading('Belum ada tahun ajaran')
            ->emptyStateDescription('Mulai dengan menambahkan tahun ajaran berjalan, misalnya 2026/2027.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAcademicYears::route('/')];
    }
}
