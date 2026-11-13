<?php

namespace App\Filament\Pages;

use App\Academic\GuardianInvitations;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Invitation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Undangan portal orang tua per kelas (docs 04 §3). Membuat undangan langsung mengunduh daftar
 * KODE untuk dicetak/dibagikan wali kelas (kode hanya bisa dilihat saat itu; tersimpan sebagai hash).
 */
class GuardianInvitationsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 12;

    protected static ?string $navigationLabel = 'Undangan orang tua';

    protected static ?string $title = 'Undangan portal orang tua';

    protected static ?string $slug = 'undangan-ortu';

    protected string $view = 'filament.pages.guardian-invitations';

    #[Url(as: 'kelas')]
    public ?int $classroomId = null;

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->can('Invite:Guardian');
    }

    public function getSubheading(): ?string
    {
        return 'Undangan dikirim lewat email secara bertahap (maks. '.GuardianInvitations::DAILY_CAP.' per hari). Orang tua juga memerlukan kode undangan yang dicetak dan dibagikan wali kelas.';
    }

    public function mount(): void
    {
        $this->classroomId ??= $this->classroomOptions()->keys()->first();
    }

    /** @return Collection<int, string> */
    public function classroomOptions(): Collection
    {
        return Classroom::inActiveYear()->orderBy('grade')->orderBy('name')->pluck('name', 'id');
    }

    /** @return Collection<int, array{student: string, guardian: Guardian, status: string, color: string}> */
    public function rows(): Collection
    {
        $classroom = $this->classroomId ? Classroom::find($this->classroomId) : null;

        if (! $classroom) {
            return collect();
        }

        $students = $classroom->students()->where('status', 'aktif')->with('guardians')->get();
        $guardianIds = $students->flatMap->guardians->pluck('id');
        $latest = Invitation::whereIn('guardian_id', $guardianIds)->latest('id')->get()->unique('guardian_id')->keyBy('guardian_id');

        return $students->flatMap(fn ($student) => $student->guardians
            ->filter(fn (Guardian $g) => $g->pivot->can_access_portal && ! $g->pivot->revoked_at)
            ->map(function (Guardian $guardian) use ($student, $latest) {
                $invitation = $latest->get($guardian->id);
                [$status, $color] = match (true) {
                    (bool) $guardian->user_id => ['Sudah aktif', 'success'],
                    blank($guardian->email) => ['Belum ada email', 'danger'],
                    $invitation === null || $invitation->status === 'dibatalkan' => ['Belum diundang', 'gray'],
                    default => [$invitation->displayStatus(), $invitation->displayStatus() === 'Kedaluwarsa' ? 'warning' : 'info'],
                };

                return ['student' => $student->name, 'guardian' => $guardian, 'status' => $status, 'color' => $color];
            }));
    }

    public function inviteClassAction(): Action
    {
        return Action::make('inviteClass')
            ->label('Buat undangan untuk kelas ini')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalHeading('Buat undangan?')
            ->modalDescription('Undangan dibuat untuk wali yang punya email dan belum aktif/diundang. Daftar kode undangan akan langsung terunduh: cetak dan serahkan ke wali kelas. Kode tidak bisa dilihat lagi setelah ini.')
            ->modalSubmitActionLabel('Buat & unduh daftar kode')
            ->action(fn () => $this->createInvitations($this->rows()->filter(fn ($row) => in_array($row['status'], ['Belum diundang', 'Kedaluwarsa'], true))));
    }

    public function reinviteAction(): Action
    {
        return Action::make('reinvite')
            ->label('Buat ulang')
            ->link()
            ->requiresConfirmation()
            ->modalDescription('Undangan lama dibatalkan dan kode baru dibuat.')
            ->action(function (array $arguments) {
                $row = $this->rows()->first(fn ($row) => $row['guardian']->id === (int) ($arguments['guardian'] ?? 0));

                return $row ? $this->createInvitations(collect([$row])) : null;
            });
    }

    /** @param  Collection<int, array>  $rows */
    private function createInvitations(Collection $rows): ?StreamedResponse
    {
        $service = app(GuardianInvitations::class);
        $created = $rows->map(fn ($row) => ($result = $service->create($row['guardian'], Filament::auth()->id()))
            ? [$row['student'], $row['guardian']->name, $result['code'], $result['invitation']->expires_at->translatedFormat('j F Y')]
            : null)->filter()->values();

        if ($created->isEmpty()) {
            Notification::make()->title('Tidak ada undangan yang perlu dibuat')->warning()->send();

            return null;
        }

        Notification::make()->title("{$created->count()} undangan dibuat")->body('Email akan dikirim bertahap. Serahkan daftar kode yang terunduh kepada wali kelas.')->success()->send();
        $classroom = Classroom::find($this->classroomId)?->name ?? 'kelas';

        return response()->streamDownload(function () use ($created, $classroom): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(["Kode undangan Portal Orang Tua, Kelas {$classroom}"]));
            $writer->addRow(Row::fromValues(['RAHASIA: serahkan langsung kepada orang tua/wali yang bersangkutan.']));
            $writer->addRow(Row::fromValues(['Nama siswa', 'Nama orang tua/wali', 'Kode undangan', 'Berlaku sampai']));
            foreach ($created as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();
        }, "kode-undangan-{$classroom}.xlsx");
    }
}
