<?php

namespace App\Filament\Resources\ChangeRequests;

use App\Academic\ChangeRequests;
use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Filament\Resources\ChangeRequests\Pages\ListChangeRequests;
use App\Filament\Resources\ChangeRequests\Pages\ViewChangeRequest;
use App\Models\ChangeRequest;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/** Pengajuan perubahan data dari orang tua (docs 03 §2, keputusan #7). */
class ChangeRequestResource extends Resource
{
    protected static ?string $model = ChangeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kotak masuk';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'pengajuan';

    protected static ?string $pluralModelLabel = 'Pengajuan perubahan data';

    protected static ?string $slug = 'pengajuan-data';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Filament::auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        /** @var User $user */
        $user = Filament::auth()->user();
        $status = $user->can('Approve:ChangeRequest') ? 'diverifikasi' : 'menunggu';
        $count = ChangeRequest::visibleTo($user)->where('status', $status)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'guardian']))
            ->columns([
                TextColumn::make('created_at')->label('Diajukan')->date('j M Y')->sortable()->visibleFrom('md'),
                TextColumn::make('student.name')->label('Siswa')->searchable(),
                TextColumn::make('guardian.name')->label('Diajukan oleh')->placeholder('-')->visibleFrom('md'),
                TextColumn::make('fields')->label('Data yang diubah')
                    ->state(fn (ChangeRequest $record) => collect(array_keys($record->payload))->map(fn ($k) => ChangeRequest::ALLOWED[$k] ?? $k)->implode(', '))
                    ->limit(50),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ChangeRequest::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['menunggu' => 'warning', 'diverifikasi' => 'info', 'disetujui' => 'success', 'ditolak' => 'danger'][$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label('Status')->options(ChangeRequest::STATUSES)])
            ->recordActions([ViewAction::make()->label('Periksa')])
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan perubahan data dari Portal Orang Tua akan muncul di sini.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextEntry::make('student.name')->label('Siswa'),
                TextEntry::make('guardian.name')->label('Diajukan oleh')->placeholder('-'),
                TextEntry::make('created_at')->label('Tanggal')->dateTime('j F Y H:i'),
                TextEntry::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state) => ChangeRequest::STATUSES[$state] ?? $state),
                TextEntry::make('reason')->label('Alasan penolakan')->visible(fn (ChangeRequest $record) => filled($record->reason))->columnSpan(2),
            ]),
            Section::make('Perubahan yang diajukan')->schema([
                ViewEntry::make('payload')->hiddenLabel()->view('filament.change-requests.diff'),
            ]),
        ]);
    }

    public static function verifyAction(): Action
    {
        return Action::make('verify')
            ->label('Data sesuai, teruskan ke operator')
            ->icon(Heroicon::OutlinedCheck)
            ->requiresConfirmation()
            ->modalDescription('Pastikan perubahan sesuai dengan dokumen atau keterangan orang tua.')
            ->visible(fn (ChangeRequest $record) => $record->status === 'menunggu' && app(ChangeRequests::class)->canVerify(Filament::auth()->user(), $record))
            ->action(fn (ChangeRequest $record) => app(ChangeRequests::class)->verify($record, Filament::auth()->user()));
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Setujui & terapkan')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Data siswa/orang tua akan diperbarui sesuai pengajuan. Jangan lupa input juga ke Dapodik.')
            ->visible(fn (ChangeRequest $record) => $record->status === 'diverifikasi' && Filament::auth()->user()->can('Approve:ChangeRequest'))
            ->action(fn (ChangeRequest $record) => app(ChangeRequests::class)->approve($record, Filament::auth()->user()));
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->schema([Textarea::make('reason')->label('Alasan (terlihat oleh orang tua)')->required()->maxLength(500)])
            ->visible(function (ChangeRequest $record): bool {
                $user = Filament::auth()->user();

                return ($record->status === 'menunggu' && app(ChangeRequests::class)->canVerify($user, $record))
                    || ($record->status === 'diverifikasi' && $user->can('Approve:ChangeRequest'));
            })
            ->action(fn (ChangeRequest $record, array $data) => app(ChangeRequests::class)->reject($record, Filament::auth()->user(), $data['reason']));
    }

    public static function attachmentAction(): Action
    {
        // SEC-16: lampiran (foto KK) memuat NIK seluruh keluarga. Hanya verifikator pengajuan itu (wali
        // kelas anak) atau penyetuju yang boleh mengunduh, wajib konfirmasi identitas, dan tiap unduhan
        // dicatat di audit log. Dulu cukup bisa membuka record (mis. guru mapel, kepsek), tanpa jejak.
        return SudoMode::guard(
            Action::make('attachment')
                ->label('Unduh lampiran')
                ->icon(Heroicon::OutlinedPaperClip)
                ->color('gray')
                ->visible(fn (ChangeRequest $record) => self::mayDownloadAttachment($record) && filled($record->attachment) && Storage::disk('local')->exists($record->attachment))
                ->action(function (ChangeRequest $record) {
                    abort_unless(self::mayDownloadAttachment($record), 403);

                    app(AuditLogger::class)->record('change_request.attachment_downloaded', $record->student, ['pengajuan' => $record->id]);

                    return Storage::disk('local')->download($record->attachment, 'lampiran-pengajuan-'.$record->id.'.'.pathinfo($record->attachment, PATHINFO_EXTENSION), ['Cache-Control' => 'no-store']);
                }),
        );
    }

    /** Verifikator pengajuan itu, atau pemegang izin persetujuan. */
    public static function mayDownloadAttachment(ChangeRequest $record): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && (app(ChangeRequests::class)->canVerify($user, $record) || $user->can('Approve:ChangeRequest'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChangeRequests::route('/'),
            'view' => ViewChangeRequest::route('/{record}'),
        ];
    }
}
