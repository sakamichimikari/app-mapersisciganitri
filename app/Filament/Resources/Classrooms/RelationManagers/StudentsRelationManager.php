<?php

namespace App\Filament\Resources\Classrooms\RelationManagers;

use App\Filament\Resources\Students\StudentResource;
use App\Models\Classroom;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $title = 'Daftar siswa';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('row')->label('No.')->rowIndex(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('nisn')->label('NISN')->placeholder('-'),
                TextColumn::make('gender')->label('L/P'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Masukkan siswa')
                    ->modalHeading('Masukkan siswa ke kelas ini')
                    ->preloadRecordSelect()
                    ->multiple()
                    ->recordSelectSearchColumns(['name', 'nisn'])
                    // Hanya siswa aktif yang belum punya kelas di tahun ajaran yang sama.
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query
                        ->where('status', 'aktif')
                        ->whereDoesntHave('classrooms', fn (Builder $c) => $c->where('academic_year_id', $this->getOwnerRecord()->academic_year_id))),
            ])
            ->recordActions([
                Action::make('open')->label('Lihat')->icon(Heroicon::OutlinedEye)
                    ->url(fn (Student $record): string => StudentResource::getUrl('view', ['record' => $record])),
                DetachAction::make()->label('Keluarkan dari kelas'),
            ])
            ->toolbarActions([DetachBulkAction::make()->label('Keluarkan dari kelas')])
            ->emptyStateHeading('Belum ada siswa di kelas ini');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Classroom;
    }
}
