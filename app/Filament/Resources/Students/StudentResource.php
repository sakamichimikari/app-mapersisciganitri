<?php

namespace App\Filament\Resources\Students;

use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\RelationManagers\GuardiansRelationManager;
use App\Filament\Support\Fields;
use App\Models\Classroom;
use App\Models\Student;
use App\Support\SensitiveData;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Data siswa (docs 05 §2). Dibatasi Student::visibleTo. NIK/KK tidak pernah tampil utuh di
 * form atau daftar: hanya versi tersamar; melihat utuh lewat aksi khusus + konfirmasi identitas.
 */
class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'siswa';

    protected static ?string $pluralModelLabel = 'Siswa';

    protected static ?string $slug = 'siswa';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleToStaff(Filament::auth()->user());
    }

    /** Field NIK/KK: tidak pernah diisi nilai lama; kosong = tidak diubah. */
    private static function sensitiveNumber(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->formatStateUsing(fn () => null)
            ->dehydrated(fn (?string $state): bool => filled($state))
            ->regex('/^\D*(\d\D*){16}$/')
            ->validationMessages(['regex' => ':attribute harus 16 digit.'])
            ->placeholder(fn (?Student $record): string => $record?->{$name} ? 'Tersimpan: '.SensitiveData::mask($record->{$name}).'. Isi hanya bila ingin mengganti.' : '16 digit')
            ->autocomplete('off');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Identitas')->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->label('Nama lengkap')->required()->maxLength(150)->columnSpanFull(),
                TextInput::make('nisn')->label('NISN')->maxLength(16)->unique(ignoreRecord: true),
                TextInput::make('nis')->label('NIS / NIPD')->maxLength(32),
                Select::make('gender')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])->required()->native(false),
                Select::make('religion')->label('Agama')->options(array_combine(Student::RELIGIONS, Student::RELIGIONS))->native(false),
                TextInput::make('birth_place')->label('Tempat lahir'),
                DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->displayFormat('j F Y')->maxDate(now()),
            ]),
            Section::make('Status')->columnSpan(1)->schema([
                Select::make('status')->label('Status')->options(Student::STATUSES)->default('aktif')->required()->native(false),
                Select::make('classroom_id')->label('Kelas (tahun ajaran berjalan)')
                    ->options(fn () => Classroom::inActiveYear()->orderBy('grade')->orderBy('name')->pluck('name', 'id'))
                    ->native(false)->dehydrated(false)
                    ->afterStateHydrated(fn (Select $component, ?Student $record) => $component->state($record?->currentClassroom()?->id)),
            ]),
            Section::make('Data kependudukan')
                ->description('NIK dan No. KK disimpan terenkripsi dan tidak ditampilkan utuh.')
                ->columnSpan(2)->columns(2)->schema([
                    self::sensitiveNumber('nik', 'NIK'),
                    self::sensitiveNumber('family_card_number', 'Nomor Kartu Keluarga'),
                    Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                    TextInput::make('rt')->label('RT')->maxLength(4),
                    TextInput::make('rw')->label('RW')->maxLength(4),
                    TextInput::make('village')->label('Kelurahan'),
                    TextInput::make('district')->label('Kecamatan'),
                ]),
            Section::make('Foto')->columnSpan(1)->schema([
                Fields::image('photo', 'siswa', 'Foto', 600, '3:4')->disk('local')->visibility('private'),
                Toggle::make('photo_consent')->label('Orang tua mengizinkan foto tampil di website'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Identitas')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('name')->label('Nama lengkap')->columnSpanFull()->weight('bold'),
                TextEntry::make('nisn')->label('NISN')->placeholder('-'),
                TextEntry::make('nis')->label('NIS / NIPD')->placeholder('-'),
                TextEntry::make('gender')->label('Jenis kelamin')->formatStateUsing(fn (string $state) => $state === 'L' ? 'Laki-laki' : 'Perempuan'),
                TextEntry::make('religion')->label('Agama')->placeholder('-'),
                TextEntry::make('birth')->label('Tempat, tanggal lahir')
                    ->state(fn (Student $record): string => trim(($record->birth_place ? "{$record->birth_place}, " : '').($record->birth_date?->translatedFormat('j F Y') ?? '-'))),
                TextEntry::make('masked_nik')->label('NIK')->state(fn (Student $record) => $record->maskedNik())->placeholder('-'),
            ]),
            Section::make('Status')->columnSpan(1)->schema([
                TextEntry::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state) => Student::STATUSES[$state] ?? $state),
                TextEntry::make('current_classroom')->label('Kelas')->state(fn (Student $record) => $record->currentClassroom()?->name)->placeholder('Belum punya kelas'),
            ]),
            Section::make('Alamat')->columnSpanFull()->schema([
                TextEntry::make('full_address')->hiddenLabel()
                    ->state(fn (Student $record) => collect([$record->address, $record->rt ? "RT {$record->rt}" : null, $record->rw ? "RW {$record->rw}" : null, $record->village, $record->district])->filter()->implode(', '))
                    ->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            // Eager-load biasa (closure scope di with() merusak query ringkasan tabel Filament).
            ->modifyQueryUsing(fn (Builder $query) => $query->with('classrooms.academicYear'))
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('medium'),
                TextColumn::make('nisn')->label('NISN')->searchable()->placeholder('-')->visibleFrom('md'),
                TextColumn::make('classroom')->label('Kelas')->state(fn (Student $record) => $record->classrooms->first(fn (Classroom $c) => $c->academicYear?->is_active)?->name)->placeholder('-'),
                TextColumn::make('gender')->label('L/P')->visibleFrom('md'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => Student::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'aktif' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('kelas')->label('Kelas')
                    ->options(fn () => Classroom::inActiveYear()->visibleTo(Filament::auth()->user())->orderBy('grade')->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('classrooms', fn ($c) => $c->whereKey($id)))),
                SelectFilter::make('status')->label('Status')->options(Student::STATUSES)->default('aktif'),
            ])
            ->recordActions([ViewAction::make()->label('Lihat'), EditAction::make()])
            ->emptyStateHeading('Belum ada data siswa')
            ->emptyStateDescription('Tambahkan satu per satu, atau impor dari file Excel ekspor Dapodik.');
    }

    public static function getRelations(): array
    {
        return [GuardiansRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/buat'),
            'view' => ViewStudent::route('/{record}'),
            'edit' => EditStudent::route('/{record}/ubah'),
        ];
    }
}
