<?php

namespace App\Filament\Resources\Classrooms;

use App\Filament\Resources\Classrooms\Pages\CreateClassroom;
use App\Filament\Resources\Classrooms\Pages\EditClassroom;
use App\Filament\Resources\Classrooms\Pages\ListClassrooms;
use App\Filament\Resources\Classrooms\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\Classrooms\RelationManagers\TeachingAssignmentsRelationManager;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Rombongan belajar. Guru hanya melihat kelas yang diwalikan/diajar (Classroom::visibleTo). */
class ClassroomResource extends Resource
{
    protected static ?string $model = Classroom::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'kelas';

    protected static ?string $pluralModelLabel = 'Kelas';

    protected static ?string $slug = 'kelas';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Filament::auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                Select::make('academic_year_id')->label('Tahun ajaran')
                    ->relationship('academicYear', 'name')
                    ->default(fn () => AcademicYear::active()?->id)
                    ->required()->native(false),
                Select::make('grade')->label('Tingkat')->options(array_combine(range(1, 6), array_map(fn ($g) => "Kelas {$g}", range(1, 6))))
                    ->required()->native(false),
                TextInput::make('name')->label('Nama rombel')->required()->maxLength(16)->placeholder('4A')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, $get) => $rule->where('academic_year_id', $get('academic_year_id'))),
                Select::make('homeroom_teacher_id')->label('Wali kelas')
                    ->options(fn () => User::role(Roles::WALI_KELAS)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->native(false)->columnSpanFull()
                    ->helperText('Hanya akun dengan role Guru Wali Kelas yang muncul di sini.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['academicYear', 'homeroomTeacher'])->withCount('students'))
            ->defaultSort('grade')
            ->columns([
                TextColumn::make('name')->label('Kelas')->weight('bold')->sortable(),
                TextColumn::make('homeroomTeacher.name')->label('Wali kelas')->placeholder('Belum ditentukan'),
                TextColumn::make('students_count')->label('Jumlah siswa'),
                TextColumn::make('academicYear.name')->label('Tahun ajaran')->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')->label('Tahun ajaran')
                    ->options(fn () => AcademicYear::orderByDesc('name')->pluck('name', 'id'))
                    ->default(fn () => AcademicYear::active()?->id),
            ])
            ->recordActions([EditAction::make()->label('Buka')])
            ->emptyStateHeading('Belum ada kelas')
            ->emptyStateDescription('Buat tahun ajaran dulu, lalu tambahkan kelas seperti 1A, 1B, sampai 6B.');
    }

    public static function getRelations(): array
    {
        return [StudentsRelationManager::class, TeachingAssignmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassrooms::route('/'),
            'create' => CreateClassroom::route('/buat'),
            'edit' => EditClassroom::route('/{record}'),
        ];
    }
}
