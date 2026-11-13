<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Models\Guardian;
use App\Support\SensitiveData;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Orang tua/wali siswa. Mencabut akses portal tercatat beserta alasannya (08 C11, S5). */
class GuardiansRelationManager extends RelationManager
{
    protected static string $relationship = 'guardians';

    protected static ?string $title = 'Orang tua / wali';

    public function isReadOnly(): bool
    {
        return ! Filament::auth()->user()->can('Update:Student');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(150),
            Select::make('relation')->label('Hubungan')->options(Guardian::RELATIONS)->required()->native(false),
            TextInput::make('nik')->label('NIK')
                ->formatStateUsing(fn () => null)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->regex('/^\D*(\d\D*){16}$/')->validationMessages(['regex' => 'NIK harus 16 digit.'])
                ->placeholder(fn (?Guardian $record) => $record?->nik ? 'Tersimpan: '.SensitiveData::mask($record->nik).'. Isi hanya bila ingin mengganti.' : '16 digit'),
            TextInput::make('phone')->label('Nomor HP')->tel(),
            TextInput::make('email')->label('Email')->email()
                ->helperText('Dipakai untuk akun portal orang tua. Satu email untuk satu wali.')
                ->unique(table: 'guardians', ignoreRecord: true),
            TextInput::make('occupation')->label('Pekerjaan'),
            TextInput::make('education')->label('Pendidikan terakhir'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->weight('medium'),
                TextColumn::make('relation')->label('Hubungan')->formatStateUsing(fn (string $state) => Guardian::RELATIONS[$state] ?? $state),
                TextColumn::make('email')->label('Email')->placeholder('-'),
                TextColumn::make('phone')->label('HP')->placeholder('-'),
                IconColumn::make('portal')->label('Akses portal')->boolean()
                    ->state(fn (Guardian $record): bool => (bool) $record->pivot->can_access_portal && ! $record->pivot->revoked_at),
            ])
            ->headerActions([CreateAction::make()->label('Tambah orang tua/wali')])
            ->recordActions([
                EditAction::make(),
                SudoMode::guard(
                    Action::make('revokePortal')
                        ->label('Cabut akses portal')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        // SEC-07: tanpa authorize(), Filament mengizinkan Action kustom bagi siapa pun yang
                        // bisa membuka relation manager ini (mis. guru mapel). Dokumen: hanya operator/Super Admin.
                        ->authorize(fn (): bool => self::canRevokePortal())
                        ->visible(fn (Guardian $record): bool => ! $record->pivot->revoked_at)
                        ->schema([Textarea::make('reason')->label('Alasan')->required()
                            ->helperText('Contoh: berdasarkan surat kepala sekolah no. … (perubahan hak asuh).')])
                        ->action(function (Guardian $record, array $data): void {
                            abort_unless(self::canRevokePortal(), 403);

                            $this->getOwnerRecord()->guardians()->updateExistingPivot($record->id, [
                                'can_access_portal' => false,
                                'revoked_at' => now(),
                                'revoked_by' => Filament::auth()->id(),
                                'revoke_reason' => $data['reason'],
                            ]);
                            app(AuditLogger::class)->record('guardian.portal_revoked', $this->getOwnerRecord(), ['wali' => $record->name, 'alasan' => $data['reason']]);
                        }),
                ),
                // "Lepas" menghapus hubungan wali–siswa: sama sensitifnya dengan mencabut akses (SEC-41).
                DetachAction::make()->label('Lepas')->authorize(fn (): bool => self::canRevokePortal()),
            ])
            ->emptyStateHeading('Belum ada data orang tua/wali');
    }

    /** Izin khusus (default hanya Super Admin lewat Gate::before), sama pola dengan `Promote:Student`. */
    private static function canRevokePortal(): bool
    {
        return (bool) Filament::auth()->user()?->can('RevokePortal:Guardian');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Filament::auth()->user()->can('View:Student');
    }
}
