<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Riwayat aktivitas (audit log), hanya baca (docs 06 §6). Tidak ada buat/ubah/hapus.
 */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'aktivitas';

    protected static ?string $pluralModelLabel = 'Riwayat aktivitas';

    protected static ?string $slug = 'riwayat-aktivitas';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('j M Y, H:i')
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label('Oleh')
                    ->placeholder('Sistem / tamu')
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Aktivitas')
                    ->formatStateUsing(fn (string $state): string => AuditLog::actionLabels()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        in_array($state, ['auth.login_failed', 'auth.locked', 'deleted', 'role.detached', 'permission.detached'], true) => 'danger',
                        str_starts_with($state, 'auth.') => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('subject_type')
                    ->label('Data')
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => static::describeSubject($record))
                    ->placeholder('-'),
                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Aktivitas')
                    ->options(AuditLog::actionLabels()),
                SelectFilter::make('actor_id')
                    ->label('Oleh')
                    ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Filter::make('tanggal')
                    ->schema([
                        DatePicker::make('dari')->label('Dari tanggal'),
                        DatePicker::make('sampai')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
            ])
            ->emptyStateHeading('Belum ada aktivitas tercatat')
            ->emptyStateDescription('Setiap kali ada yang masuk atau mengubah data, catatannya muncul di sini.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')->label('Waktu')->dateTime('l, j F Y H:i:s'),
                    TextEntry::make('actor.name')->label('Oleh')->placeholder('Sistem / tamu'),
                    TextEntry::make('action')->label('Aktivitas')
                        ->formatStateUsing(fn (string $state): string => AuditLog::actionLabels()[$state] ?? $state),
                    TextEntry::make('subject_type')->label('Data')
                        ->formatStateUsing(fn (?string $state, AuditLog $record): string => static::describeSubject($record))
                        ->placeholder('-'),
                    TextEntry::make('ip')->label('IP')->placeholder('-'),
                    TextEntry::make('user_agent')->label('Perangkat')->placeholder('-'),
                ]),
            Section::make('Perubahan')
                ->schema([
                    TextEntry::make('changes')
                        ->hiddenLabel()
                        ->state(fn (AuditLog $record): ?string => $record->changes
                            ? json_encode($record->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                            : null)
                        ->fontFamily('mono')
                        ->extraAttributes(['class' => 'whitespace-pre-wrap text-sm'])
                        ->placeholder('Tidak ada detail perubahan.'),
                ]),
        ]);
    }

    public static function describeSubject(AuditLog $record): string
    {
        if (! $record->subject_type) {
            return '-';
        }

        return class_basename($record->subject_type).' #'.$record->subject_id;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }
}
