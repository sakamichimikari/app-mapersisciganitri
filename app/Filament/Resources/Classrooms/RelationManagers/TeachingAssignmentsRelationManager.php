<?php

namespace App\Filament\Resources\Classrooms\RelationManagers;

use App\Models\Subject;
use App\Models\User;
use App\Support\Roles;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Siapa mengajar mapel apa di kelas ini (dasar akses guru mapel ke nilai). */
class TeachingAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'teachingAssignments';

    protected static ?string $title = 'Guru pengajar';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('subject_id')->label('Mata pelajaran')
                ->options(fn () => Subject::orderBy('sort')->pluck('name', 'id'))
                ->required()->searchable()->native(false),
            Select::make('user_id')->label('Guru')
                ->options(fn () => User::role([Roles::GURU_MAPEL, Roles::WALI_KELAS])->orderBy('name')->pluck('name', 'id'))
                ->required()->searchable()->native(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['subject', 'teacher']))
            ->columns([
                TextColumn::make('subject.name')->label('Mata pelajaran'),
                TextColumn::make('teacher.name')->label('Guru'),
            ])
            ->headerActions([CreateAction::make()->label('Tambah pengajar')])
            ->recordActions([DeleteAction::make()->label('Hapus')])
            ->emptyStateHeading('Belum ada guru pengajar')
            ->emptyStateDescription('Wali kelas otomatis bisa mengisi nilai semua mapel di kelasnya. Tambahkan guru mapel lain di sini.');
    }
}
