<?php

namespace App\Filament\Pages;

use App\Academic\StudentImport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Impor siswa dari Excel Dapodik / templat (docs 05 §6): unggah → pratinjau → simpan.
 * Pratinjau yang dikirim ke browser TIDAK memuat NIK/KK (state Livewire ikut ke klien).
 */
class ImportStudents extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationLabel = 'Impor data siswa';

    protected static ?string $title = 'Impor data siswa';

    protected static ?string $slug = 'impor-siswa';

    protected string $view = 'filament.pages.import-students';

    /** @var array<string, mixed> */
    public ?array $data = [];

    #[Locked]
    public ?string $storedPath = null;

    /** @var list<array{line: int, name: ?string, nisn: ?string, classroom: ?string, status: string, changes: ?int, errors: list<string>}> */
    #[Locked]
    public array $previewRows = [];

    /** @var array<string, int> */
    #[Locked]
    public array $summary = [];

    /** @var list<string> */
    #[Locked]
    public array $unknownHeaders = [];

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->can('Import:Student');
    }

    public function getSubheading(): ?string
    {
        return 'Unggah file Excel hasil ekspor Dapodik. Data diperiksa dulu dan baru disimpan setelah Anda menekan "Simpan ke data siswa". Siswa dicocokkan lewat NISN (atau NIK bila NISN kosong).';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            FileUpload::make('file')
                ->label('File Excel (.xlsx)')
                ->disk('local')
                ->directory('imports')
                ->visibility('private')
                ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                ->maxSize(5120)
                ->required()
                ->helperText('Maksimal 5 MB dan '.StudentImport::MAX_ROWS.' baris. File akan dihapus dari server setelah impor selesai atau dibatalkan.'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')
                ->label('Unduh templat')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadTemplate()),
        ];
    }

    public function check(): void
    {
        $this->discardStoredFile();
        $state = $this->form->getState();
        $this->storedPath = is_array($state['file']) ? reset($state['file']) : $state['file'];

        try {
            $result = app(StudentImport::class)->preview(Storage::disk('local')->path($this->storedPath));
        } catch (RuntimeException $e) {
            $this->discardStoredFile();
            Notification::make()->title('File tidak bisa dibaca')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        $this->summary = $result['summary'];
        $this->unknownHeaders = $result['unknown_headers'];
        $this->previewRows = array_map(fn (array $row) => [
            'line' => $row['line'],
            'name' => $row['data']['name'] ?? null,
            'nisn' => $row['data']['nisn'] ?? null,
            'classroom' => $row['data']['classroom'] ?? null,
            'status' => $row['status'],
            'changes' => $row['changes'],
            'errors' => $row['errors'],
        ], $result['rows']);
    }

    public function import(): void
    {
        abort_unless($this->storedPath && Storage::disk('local')->exists($this->storedPath), 404);

        $result = app(StudentImport::class)->import(Storage::disk('local')->path($this->storedPath));
        $this->discardStoredFile();
        $this->reset(['previewRows', 'summary', 'unknownHeaders']);
        $this->form->fill();

        Notification::make()
            ->title('Impor selesai')
            ->body("{$result['created']} siswa baru, {$result['updated']} diperbarui, {$result['skipped']} baris dilewati karena bermasalah.")
            ->success()
            ->persistent()
            ->send();
    }

    public function cancel(): void
    {
        $this->discardStoredFile();
        $this->reset(['previewRows', 'summary', 'unknownHeaders']);
        $this->form->fill();
    }

    private function discardStoredFile(): void
    {
        if ($this->storedPath && str_starts_with($this->storedPath, 'imports/')) {
            Storage::disk('local')->delete($this->storedPath);
        }

        $this->storedPath = null;
    }

    private function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(StudentImport::TEMPLATE_HEADERS));
            $writer->addRow(Row::fromValues(['0123456789', '2026001', 'Contoh Nama Siswa', 'L', 'Bandung', '2019-05-17', '3273000000000001', '3273000000000002', 'Islam', 'Jl. Contoh No. 1', '01', '02', 'Sukaraja', 'Cicendo', '1A', 'Contoh Nama Ibu', 'Contoh Nama Ayah', '081200000000']));
            $writer->close();
        }, 'templat-impor-siswa.xlsx');
    }
}
