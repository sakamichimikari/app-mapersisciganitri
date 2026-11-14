<?php

namespace App\Filament\Ortu\Pages;

use App\Academic\ChangeRequests;
use App\Models\ChangeRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\ImageSanitizer;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Pengajuan perubahan data oleh orang tua (docs 03 §2). Hanya field di ChangeRequest::ALLOWED;
 * berlaku setelah diverifikasi wali kelas & disetujui operator.
 */
class RequestDataChange extends Page
{
    protected static ?string $slug = 'anak/{student}/ubah-data';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Ajukan perubahan data';

    #[Locked]
    public string $studentUlid = '';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(string $student): void
    {
        $this->studentUlid = $student;
        $child = $this->student();
        $guardian = $this->guardian();

        $this->form->fill([
            'student' => $child->only(['address', 'rt', 'rw', 'village', 'district']),
            'guardian' => $guardian->only(['phone', 'occupation', 'education']),
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'Ubah data yang perlu diperbaiki untuk '.$this->student()->name.'. Perubahan berlaku setelah diperiksa wali kelas dan disetujui operator sekolah.';
    }

    // SEC-15: method publik komponen Livewire bisa dipanggil dari browser (`$wire.history()`) dan nilai
    // kembaliannya dikirim ke JS. #[Unexposed] menutup itu; method tetap bisa dipakai dari Blade/PHP.
    #[Unexposed]
    public function student(): Student
    {
        return Student::visibleToGuardian($this->user())->where('ulid', $this->studentUlid)->firstOrFail();
    }

    /** Data wali milik user yang login untuk anak ini. */
    #[Unexposed]
    public function guardian(): Guardian
    {
        return $this->student()->guardians()->where('guardians.user_id', $this->user()->getKey())->firstOrFail();
    }

    /** @return Collection<int, ChangeRequest> */
    #[Unexposed]
    public function history(): Collection
    {
        return ChangeRequest::where('student_id', $this->student()->id)->latest()->limit(5)->get();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Alamat anak')->columns(2)->schema([
                Textarea::make('student.address')->label('Alamat (jalan, nomor rumah)')->rows(2)->maxLength(255)->columnSpanFull(),
                TextInput::make('student.rt')->label('RT')->maxLength(4),
                TextInput::make('student.rw')->label('RW')->maxLength(4),
                TextInput::make('student.village')->label('Kelurahan')->maxLength(100),
                TextInput::make('student.district')->label('Kecamatan')->maxLength(100),
            ]),
            Section::make('Data Bapak/Ibu')->columns(2)->schema([
                TextInput::make('guardian.phone')->label('Nomor HP')->tel()->maxLength(32),
                TextInput::make('guardian.occupation')->label('Pekerjaan')->maxLength(100),
                TextInput::make('guardian.education')->label('Pendidikan terakhir')->maxLength(100),
            ]),
            Section::make('Dokumen pendukung (opsional)')->schema([
                FileUpload::make('attachment')
                    ->label('Foto Kartu Keluarga atau dokumen lain')
                    ->helperText('JPG, PNG, atau PDF, maks. 4 MB. Disimpan tertutup dan dihapus setelah pengajuan selesai diproses.')
                    ->disk('local')->directory('pengajuan')->visibility('private')
                    // SEC-40: nilai dari browser tidak boleh diisi path file lain di disk privat (mis. backup).
                    ->preventFilePathTampering()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                    ->maxSize(4096)
                    // SEC-23 (temuan uji browser): foto KK juga digambar ulang di server, jadi EXIF/GPS rumah
                    // keluarga hilang. Lebar 2000 px dipertahankan supaya tulisan di KK tetap terbaca. PDF
                    // disimpan apa adanya (tidak ada pemrosesan PDF di server).
                    ->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
                        if (! str_starts_with((string) $file->getMimeType(), 'image/')) {
                            return $component->saveUploadedFile($file);
                        }

                        try {
                            $bytes = ImageSanitizer::clean($file->get(), (string) $file->getMimeType(), 2000);
                        } catch (RuntimeException $exception) {
                            throw ValidationException::withMessages([$component->getStatePath() => $exception->getMessage()]);
                        }

                        $path = trim($component->getDirectory().'/'.$component->getUploadedFileNameForStorage($file), '/');
                        $component->getDisk()->put($path, $bytes, 'private');

                        return $path;
                    }),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([Actions::make([Action::make('submit')->label('Kirim pengajuan')->submit('submit')])]),
            View::make('filament.ortu.pages.change-request-history'),
        ]);
    }

    public function submit(): void
    {
        $state = $this->form->getState();
        $values = collect(['student' => $state['student'] ?? [], 'guardian' => $state['guardian'] ?? []])
            ->flatMap(fn (array $fields, string $target) => collect($fields)->mapWithKeys(fn ($v, $k) => ["{$target}.{$k}" => $v]))
            ->all();
        $attachment = is_array($state['attachment'] ?? null) ? (reset($state['attachment']) ?: null) : ($state['attachment'] ?? null);

        app(ChangeRequests::class)->submit($this->user(), $this->student(), $this->guardian(), $values, $attachment);

        Notification::make()
            ->title('Pengajuan terkirim')
            ->body('Wali kelas akan memeriksa pengajuan ini. Status dapat dilihat di halaman ini.')
            ->success()->send();

        $this->redirect(ChildDetail::getUrl(['student' => $this->studentUlid]));
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
