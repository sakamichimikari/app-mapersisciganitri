<?php

namespace App\Filament\Pages;

use App\Academic\Promotion;
use App\Auth\SudoMode;
use App\Models\AcademicYear;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Wizard kenaikan kelas akhir tahun (docs 05 §7). Hanya operator (Super Admin / izin
 * Promote:Student) dan wajib konfirmasi identitas, karena mengubah data seluruh siswa.
 */
class PromoteStudents extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Kenaikan kelas';

    protected static ?string $title = 'Kenaikan kelas & kelulusan';

    protected static ?string $slug = 'kenaikan-kelas';

    protected string $view = 'filament.pages.promote-students';

    public ?int $fromYearId = null;

    public string $toYearName = '';

    public bool $activate = true;

    /** @var array<int, bool> student_id => tidak naik kelas */
    public array $stay = [];

    /** @var array<string, int>|null hasil terakhir */
    public ?array $result = null;

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->can('Promote:Student');
    }

    public function mount(): void
    {
        $this->fromYearId = AcademicYear::active()?->id ?? AcademicYear::latest('name')->value('id');
        $this->toYearName = $this->suggestedNextName();
    }

    public function updatedFromYearId(): void
    {
        $this->stay = [];
        $this->result = null;
        $this->toYearName = $this->suggestedNextName();
    }

    /** @return Collection<int, string> */
    public function yearOptions(): Collection
    {
        return AcademicYear::orderByDesc('name')->pluck('name', 'id');
    }

    public function fromYear(): ?AcademicYear
    {
        return $this->fromYearId ? AcademicYear::find($this->fromYearId) : null;
    }

    /** @return Collection<int, array<string, mixed>> */
    public function plan(): Collection
    {
        $from = $this->fromYear();

        return $from ? app(Promotion::class)->plan($from) : collect();
    }

    /** @return array{promoted: int, stayed: int, graduated: int} */
    public function summary(): array
    {
        $stay = $this->stayIds();
        $summary = ['promoted' => 0, 'stayed' => 0, 'graduated' => 0];

        foreach ($this->plan() as $item) {
            foreach ($item['students'] as $student) {
                $key = in_array($student->id, $stay, true) ? 'stayed' : ($item['target'] === null ? 'graduated' : 'promoted');
                $summary[$key]++;
            }
        }

        return $summary;
    }

    public function runAction(): Action
    {
        return SudoMode::guard(
            Action::make('run')
                ->label('Jalankan kenaikan kelas')
                ->icon(Heroicon::OutlinedArrowTrendingUp)
                ->requiresConfirmation()
                ->modalHeading('Jalankan kenaikan kelas?')
                ->modalDescription(function (): string {
                    $s = $this->summary();

                    return "{$s['promoted']} siswa naik kelas, {$s['stayed']} tidak naik, {$s['graduated']} lulus. "
                        ."Rombel tahun {$this->toYearName} dibuat otomatis. Status lulus tidak bisa dibatalkan dari halaman ini, "
                        .'jadi pastikan daftar "tidak naik" sudah benar.';
                })
                ->modalSubmitActionLabel('Ya, jalankan')
                ->action(fn () => $this->runPromotion()),
        );
    }

    protected function runPromotion(): void
    {
        $from = $this->fromYear();
        $name = trim($this->toYearName);

        if (! $from || ! preg_match('#^(\d{4})/(\d{4})$#', $name, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            Notification::make()->title('Nama tahun ajaran tujuan tidak valid')->body('Gunakan format seperti 2027/2028.')->danger()->send();

            return;
        }

        if ($name === $from->name) {
            Notification::make()->title('Tahun ajaran tujuan harus berbeda dari tahun asal')->danger()->send();

            return;
        }

        $to = AcademicYear::firstOrCreate(['name' => $name]);

        /** @var User $user */
        $user = Filament::auth()->user();
        $this->result = app(Promotion::class)->run($from, $to, $this->stayIds(), $user, $this->activate);
        $this->stay = [];

        Notification::make()
            ->title('Kenaikan kelas selesai')
            ->body("{$this->result['promoted']} naik, {$this->result['stayed']} tidak naik, {$this->result['graduated']} lulus.")
            ->success()
            ->send();
    }

    /** @return list<int> */
    private function stayIds(): array
    {
        return array_values(array_map('intval', array_keys(array_filter($this->stay))));
    }

    private function suggestedNextName(): string
    {
        $from = $this->fromYear();

        if ($from && preg_match('#^(\d{4})/(\d{4})$#', $from->name, $m)) {
            return ((int) $m[1] + 1).'/'.((int) $m[2] + 1);
        }

        return '';
    }
}
