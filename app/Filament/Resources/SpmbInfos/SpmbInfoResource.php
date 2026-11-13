<?php

namespace App\Filament\Resources\SpmbInfos;

use App\Filament\Resources\SpmbInfos\Pages\CreateSpmbInfo;
use App\Filament\Resources\SpmbInfos\Pages\EditSpmbInfo;
use App\Filament\Resources\SpmbInfos\Pages\ListSpmbInfos;
use App\Filament\Support\Fields;
use App\Models\SpmbInfo;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Info SPMB: hanya informasi + tautan portal resmi (docs 01 §3.4, tanpa data calon siswa). */
class SpmbInfoResource extends Resource
{
    protected static ?string $model = SpmbInfo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 45;

    protected static ?string $modelLabel = 'info SPMB';

    protected static ?string $pluralModelLabel = 'Info SPMB';

    protected static ?string $slug = 'info-spmb';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextInput::make('academic_year')->label('Tahun ajaran')->required()->placeholder('2027/2028'),
                TextInput::make('quota')->label('Daya tampung (siswa)')->numeric(),
                Toggle::make('is_active')->label('Tampilkan di website')
                    ->helperText('Hanya satu tahun ajaran yang tampil.')->inline(false),
                Textarea::make('intro')->label('Pengantar singkat')->rows(2)->maxLength(500)->columnSpanFull(),
                TextInput::make('official_url')->label('Alamat portal SPMB resmi')->url()->columnSpanFull()
                    ->placeholder('https://…')
                    ->helperText('Pendaftaran dilakukan di portal resmi Disdik Kota Bandung, bukan di website ini.'),
            ]),
            Section::make('Jadwal')->schema([
                Repeater::make('schedule')->hiddenLabel()->addActionLabel('Tambah tahap')
                    ->columns(2)->defaultItems(0)->reorderable()
                    ->schema([
                        TextInput::make('stage')->label('Tahap')->required()->placeholder('Pendaftaran'),
                        TextInput::make('date_label')->label('Tanggal')->required()->placeholder('2–6 Juni 2027'),
                    ]),
            ]),
            Section::make('Jalur pendaftaran')->schema([
                Repeater::make('paths')->hiddenLabel()->addActionLabel('Tambah jalur')
                    ->columns(3)->defaultItems(0)->reorderable()
                    ->schema([
                        TextInput::make('name')->label('Jalur')->required()->placeholder('Domisili'),
                        TextInput::make('quota')->label('Kuota')->placeholder('70%'),
                        TextInput::make('note')->label('Keterangan')->placeholder('Berdasarkan jarak rumah'),
                    ]),
            ]),
            Section::make('Syarat')->schema([
                Fields::richText('requirements', 'Syarat pendaftaran', 'spmb')->hiddenLabel(),
            ]),
            Section::make('Pertanyaan yang sering ditanyakan')->schema([
                Repeater::make('faq')->hiddenLabel()->addActionLabel('Tambah pertanyaan')
                    ->defaultItems(0)->reorderable()->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->schema([
                        TextInput::make('question')->label('Pertanyaan')->required(),
                        Textarea::make('answer')->label('Jawaban')->required()->rows(3),
                    ]),
                TextInput::make('contact_note')->label('Catatan kontak')
                    ->placeholder('Masih bingung? Datang ke ruang TU pukul 08.00–12.00.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('academic_year', 'desc')
            ->columns([
                TextColumn::make('academic_year')->label('Tahun ajaran'),
                TextColumn::make('quota')->label('Daya tampung')->placeholder('-'),
                IconColumn::make('is_active')->label('Tampil')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada info SPMB');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpmbInfos::route('/'),
            'create' => CreateSpmbInfo::route('/buat'),
            'edit' => EditSpmbInfo::route('/{record}/ubah'),
        ];
    }
}
