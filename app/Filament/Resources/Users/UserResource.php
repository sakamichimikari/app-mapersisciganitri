<?php

namespace App\Filament\Resources\Users;

use App\Audit\AuditLogger;
use App\Auth\LoginLockout;
use App\Auth\SudoMode;
use App\Auth\TrustedDevices;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Menu Pengguna (docs 04 §2): akun guru & staf. Hanya Super Admin (izin `*:User`).
 * Akun orang tua dibuat lewat undangan, bukan dari sini. Email tidak bisa diubah di sini (SEC-06).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $slug = 'pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    /** Role yang boleh diberikan dari menu ini oleh $user. */
    public static function assignableRoles(?User $user = null): array
    {
        $user ??= Filament::auth()->user();
        $roles = array_intersect_key(Roles::labels(), array_flip(Roles::STAFF));

        if (! $user?->hasRole(Roles::SUPER_ADMIN)) {
            unset($roles[Roles::SUPER_ADMIN]);
        }

        return $roles;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(['md' => 2])
                ->schema([
                    TextInput::make('name')->label('Nama lengkap')->required()->maxLength(120)
                        ->placeholder('Contoh: Siti Aminah, S.Pd.'),
                    TextInput::make('email')->label('Email')->email()->required()->maxLength(190)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation) => $operation === 'create')
                        ->helperText(fn (string $operation) => $operation === 'edit'
                            ? 'Email tidak bisa diubah dari sini demi keamanan akun.'
                            : 'Email pribadi yang aktif. Kode verifikasi masuk dikirim ke sini.'),
                    CheckboxList::make('role_names')
                        ->label('Peran')
                        ->options(fn () => self::assignableRoles())
                        ->required()
                        ->columnSpanFull()
                        ->helperText('Akun orang tua/wali dibuat melalui Akademik > Undangan orang tua setelah data wali dan emailnya dicatat pada Siswa. Cara ini menautkan akun ke anak yang benar. Guru wali kelas dan guru mapel hanya melihat kelas yang diwalikan/diajar (diatur di menu Kelas).'),
                    TextInput::make('password')->label('Password awal')
                        ->password()->revealable()
                        ->required()
                        ->rule(Password::defaults())
                        ->confirmed()
                        ->visibleOn('create')
                        ->helperText('Sampaikan langsung kepada yang bersangkutan (bukan lewat grup), lalu minta ia menggantinya di menu Profil setelah masuk.'),
                    TextInput::make('password_confirmation')->label('Ulangi password awal')
                        ->password()->revealable()->required()->dehydrated(false)->visibleOn('create'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('roles.name')->label('Peran')->badge()
                    ->formatStateUsing(fn (string $state): string => Roles::labels()[$state] ?? $state),
                IconColumn::make('totp')->label('Authenticator')->boolean()->visibleFrom('md')
                    ->state(fn (User $record): bool => filled($record->getAppAuthenticationSecret())),
                TextColumn::make('account_status')->label('Status')->badge()
                    ->state(fn (User $record): string => match (true) {
                        ! $record->isActive() => 'Nonaktif',
                        (bool) $record->locked_until?->isFuture() => 'Terkunci',
                        default => 'Aktif',
                    })
                    ->color(fn (string $state): string => $state === 'Aktif' ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('role')->label('Peran')
                    ->options(Roles::labels())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $query, string $role) => $query->role($role))),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    self::unlockAction(),
                    SudoMode::guard(self::setPasswordAction()),
                    SudoMode::guard(self::suspendAction()),
                    SudoMode::guard(self::activateAction()),
                    SudoMode::guard(self::revokeAccessAction()),
                ]),
            ])
            ->emptyStateHeading('Belum ada pengguna');
    }

    public static function unlockAction(): Action
    {
        return Action::make('unlock')
            ->label('Buka kunci')
            ->icon(Heroicon::OutlinedLockOpen)
            ->visible(fn (User $record): bool => (bool) $record->locked_until?->isFuture())
            ->requiresConfirmation()
            ->modalDescription('Akun ini terkunci karena terlalu banyak salah password/kode. Buka hanya bila Anda yakin itu pemiliknya sendiri yang salah ketik.')
            ->action(function (User $record): void {
                $record->forceFill(['locked_until' => null])->saveQuietly();
                app(LoginLockout::class)->recordSuccess($record);
                app(AuditLogger::class)->record('user.unlocked', $record);
                Notification::make()->title('Kunci akun dibuka')->success()->send();
            });
    }

    /** Sementara belum ada "lupa password": operator mengatur password baru (sudo + audit). */
    public static function setPasswordAction(): Action
    {
        return Action::make('setPassword')
            ->label('Atur password baru')
            ->icon(Heroicon::OutlinedKey)
            ->visible(fn (User $record): bool => ! $record->is(Filament::auth()->user()))
            ->schema([
                TextInput::make('password')->label('Password baru')->password()->revealable()
                    ->required()->rule(Password::defaults())->confirmed(),
                TextInput::make('password_confirmation')->label('Ulangi password baru')->password()->revealable()->required(),
            ])
            ->modalDescription('Semua sesi dan perangkat yang diingat milik pengguna ini akan dikeluarkan. Sampaikan password baru langsung kepada yang bersangkutan.')
            ->action(function (User $record, array $data): void {
                $record->update(['password' => $data['password']]);
                self::endAllSessions($record);
                app(AuditLogger::class)->record('user.password_set_by_operator', $record);
                Notification::make()->title('Password baru disimpan')->success()->send();
            });
    }

    /**
     * Nonaktifkan sementara (cuti panjang, dugaan akun dibobol): akun tidak bisa masuk panel mana pun,
     * semua sesi & perangkat diputus (User::suspend, SEC-44). Peran tetap, jadi mudah diaktifkan lagi.
     */
    public static function suspendAction(): Action
    {
        return Action::make('suspend')
            ->label('Nonaktifkan')
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->visible(fn (User $record): bool => $record->isActive() && ! $record->is(Filament::auth()->user()))
            ->requiresConfirmation()
            ->modalHeading('Nonaktifkan akun ini?')
            ->modalDescription('Pengguna langsung keluar dari semua perangkat dan tidak bisa masuk sampai diaktifkan lagi. Peran dan datanya tetap.')
            ->modalSubmitActionLabel('Ya, nonaktifkan')
            ->action(function (User $record): void {
                $record->suspend();
                app(AuditLogger::class)->record('user.suspended', $record);
                Notification::make()->title('Akun dinonaktifkan')->success()->send();
            });
    }

    public static function activateAction(): Action
    {
        return Action::make('activate')
            ->label('Aktifkan lagi')
            ->icon(Heroicon::OutlinedPlayCircle)
            ->visible(fn (User $record): bool => ! $record->isActive())
            ->requiresConfirmation()
            ->modalDescription('Pengguna bisa masuk lagi dengan password dan kode verifikasinya.')
            ->action(function (User $record): void {
                $record->activate();
                app(AuditLogger::class)->record('user.activated', $record);
                Notification::make()->title('Akun diaktifkan')->success()->send();
            });
    }

    /** Guru pindah/berhenti: cabut semua peran staf + putuskan semua sesi (sudo + audit). */
    public static function revokeAccessAction(): Action
    {
        return Action::make('revokeAccess')
            ->label('Cabut akses')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (User $record): bool => ! $record->is(Filament::auth()->user())
                && $record->hasAnyRole(array_keys(self::assignableRoles())))
            ->requiresConfirmation()
            ->modalHeading('Cabut akses pengguna ini?')
            ->modalDescription('Semua peran staf dicabut dan pengguna langsung keluar dari semua perangkat. Data yang pernah ia buat (absensi, nilai) tetap tersimpan. Akses portal orang tua (bila ada) tidak berubah.')
            ->modalSubmitActionLabel('Ya, cabut akses')
            ->action(function (User $record): void {
                $removed = $record->roles->pluck('name')->intersect(array_keys(self::assignableRoles()))->values();
                $removed->each(fn (string $role) => $record->removeRole($role));
                self::endAllSessions($record);
                app(AuditLogger::class)->record('user.access_revoked', $record, ['peran' => $removed->all()]);
                Notification::make()->title('Akses dicabut')->success()->send();
            });
    }

    public static function endAllSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }

        app(TrustedDevices::class)->revokeAll($user);
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/buat'),
            'edit' => EditUser::route('/{record}/ubah'),
        ];
    }
}
