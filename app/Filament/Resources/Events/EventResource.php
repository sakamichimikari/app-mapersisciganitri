<?php

namespace App\Filament\Resources\Events;

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Support\Fields;
use App\Models\Event;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'agenda';

    protected static ?string $pluralModelLabel = 'Agenda';

    protected static ?string $slug = 'agenda';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')
                            ->label('Nama kegiatan')
                            ->required()
                            ->maxLength(200)
                            ->placeholder('Contoh: Pembagian Rapor Semester Ganjil'),
                        TextInput::make('location')
                            ->label('Tempat')
                            ->maxLength(200)
                            ->placeholder('Contoh: Aula sekolah'),
                        Fields::richText('description', 'Keterangan', 'agenda/lampiran'),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Waktu')->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Mulai')
                            ->required()
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y, H:i'),
                        DateTimePicker::make('ends_at')
                            ->label('Selesai')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y, H:i')
                            ->afterOrEqual('starts_at'),
                        Toggle::make('is_all_day')->label('Sepanjang hari (tanpa jam)'),
                    ]),
                    Section::make()->schema([
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                        Fields::image('cover_image', 'agenda', 'Foto (opsional)', 1600, '16:9'),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('starts_at')->label('Tanggal')->date('j M Y')->sortable()
                    ->description(fn (Event $record): ?string => $record->is_all_day ? 'Sepanjang hari' : $record->starts_at->format('H.i')),
                TextColumn::make('title')->label('Kegiatan')->searchable()->limit(60)
                    ->description(fn (Event $record): ?string => $record->location),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('akan_datang')
                    ->label('Waktu')
                    ->placeholder('Semua')
                    ->trueLabel('Yang akan datang')
                    ->falseLabel('Yang sudah lewat')
                    ->queries(
                        true: fn (Builder $query) => $query->where('starts_at', '>=', now()->startOfDay()),
                        false: fn (Builder $query) => $query->where('starts_at', '<', now()->startOfDay()),
                    ),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada agenda')
            ->emptyStateDescription('Tambahkan kegiatan seperti ujian, libur, rapat orang tua, atau peringatan hari besar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/buat'),
            'edit' => EditEvent::route('/{record}/ubah'),
        ];
    }
}
