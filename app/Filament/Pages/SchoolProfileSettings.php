<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\SchoolProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Profil sekolah (satu data) yang dipakai di seluruh website: alamat, kontak, sambutan, visi-misi. */
class SchoolProfileSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Profil sekolah';

    protected static ?string $title = 'Profil sekolah';

    protected static ?string $slug = 'profil-sekolah';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && $user->can('ViewAny:SchoolProfile');
    }

    private function canEdit(): bool
    {
        return (bool) Filament::auth()->user()?->can('Update:SchoolProfile');
    }

    public function getSubheading(): ?string
    {
        return 'Data ini dipakai di seluruh website: kepala halaman, kaki halaman, halaman Profil, dan Kontak.';
    }

    public function mount(): void
    {
        $this->form->fill(SchoolProfile::query()->first()?->attributesToArray() ?? ['name' => config('app.name')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->disabled(! $this->canEdit())
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs([
                    Tab::make('Identitas')->schema([
                        Grid::make(3)->schema([
                            TextInput::make('name')->label('Nama sekolah')->required()->columnSpan(2),
                            TextInput::make('short_name')->label('Nama singkat')->placeholder('MA Persis Ciganitri'),
                            TextInput::make('npsn')->label('NPSN'),
                            TextInput::make('status')->label('Status')->placeholder('Negeri'),
                            TextInput::make('founded_year')->label('Tahun berdiri')->numeric()->minValue(1900)->maxValue(2100),
                            TextInput::make('accreditation')->label('Akreditasi')->placeholder('A'),
                            TextInput::make('accreditation_note')->label('Keterangan akreditasi')->columnSpan(2)
                                ->placeholder('Contoh: SK BAN-S/M No. … tahun …'),
                            Fields::image('logo', 'sekolah', 'Logo', 600)->columnSpanFull()
                                ->helperText('Sebaiknya PNG berlatar transparan.'),
                        ]),
                    ]),
                    Tab::make('Alamat & kontak')->schema([
                        Grid::make(3)->schema([
                            TextInput::make('address')->label('Jalan')->columnSpanFull()->placeholder('Jl. Gunung Batu No. 30A'),
                            TextInput::make('village')->label('Kelurahan'),
                            TextInput::make('district')->label('Kecamatan'),
                            TextInput::make('city')->label('Kota'),
                            TextInput::make('province')->label('Provinsi'),
                            TextInput::make('postal_code')->label('Kode pos'),
                            TextInput::make('school_hours')->label('Jam layanan')->placeholder('Senin–Jumat, 07.00–14.00'),
                            TextInput::make('latitude')->label('Garis lintang')->numeric()
                                ->helperText('Dari Google Maps: klik kanan titik sekolah → salin angka pertama.'),
                            TextInput::make('longitude')->label('Garis bujur')->numeric(),
                            TextInput::make('phone')->label('Telepon')->tel(),
                            TextInput::make('whatsapp')->label('WhatsApp')->tel()->placeholder('08…'),
                            TextInput::make('email')->label('Email')->email()->columnSpan(2),
                            TextInput::make('instagram_url')->label('Instagram')->url()->placeholder('https://instagram.com/…'),
                            TextInput::make('facebook_url')->label('Facebook')->url(),
                            TextInput::make('youtube_url')->label('YouTube')->url(),
                        ]),
                    ]),
                    Tab::make('Kepala sekolah')->schema([
                        Grid::make(3)->schema([
                            TextInput::make('headmaster_name')->label('Nama kepala sekolah')->columnSpan(2),
                            Fields::image('headmaster_photo', 'sekolah', 'Foto', 800, '1:1'),
                            Textarea::make('headmaster_greeting')->label('Kata sambutan')->rows(8)->columnSpanFull()
                                ->helperText('Tampil di beranda. Tulis seperti berbicara langsung kepada orang tua dan warga sekolah.'),
                        ]),
                    ]),
                    Tab::make('Visi, misi & sejarah')->schema([
                        Textarea::make('vision')->label('Visi')->rows(3),
                        Fields::richText('mission', 'Misi', 'sekolah'),
                        Fields::richText('history', 'Sejarah singkat', 'sekolah'),
                    ]),
                    Tab::make('Angka')->schema([
                        Grid::make(3)->schema([
                            TextInput::make('students_count')->label('Jumlah siswa')->numeric()->minValue(0),
                            TextInput::make('teachers_count')->label('Jumlah guru')->numeric()->minValue(0),
                            TextInput::make('classes_count')->label('Jumlah rombel')->numeric()->minValue(0),
                        ]),
                    ])->badge(null),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->visible($this->canEdit()),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless($this->canEdit(), 403);

        $data = $this->form->getState();
        $profile = SchoolProfile::query()->first() ?? new SchoolProfile;
        $profile->fill($data)->save();

        Notification::make()->title('Profil sekolah tersimpan')->success()->send();
    }
}
