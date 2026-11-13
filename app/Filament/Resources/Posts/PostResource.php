<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Support\Fields;
use App\Models\Category;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'berita';

    protected static ?string $pluralModelLabel = 'Berita';

    protected static ?string $slug = 'berita';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(200)
                            ->placeholder('Contoh: Siswa Kelas 5 Juara 2 Lomba Pidato Bahasa Sunda'),
                        Textarea::make('excerpt')
                            ->label('Ringkasan singkat')
                            ->rows(2)
                            ->maxLength(300)
                            ->helperText('Tampil di daftar berita dan saat dibagikan ke WhatsApp. Kosongkan untuk diambil otomatis dari isi.'),
                        Fields::richText('body', 'Isi berita', 'berita/lampiran')->required(),
                    ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Terbitkan')->schema([
                        Toggle::make('is_published')
                            ->label('Tampilkan di website')
                            ->default(false),
                        DateTimePicker::make('published_at')
                            ->label('Waktu terbit')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('j M Y, H:i')
                            ->helperText('Kosongkan = terbit sekarang. Isi tanggal nanti untuk menjadwalkan.'),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->preload()
                            ->searchable()
                            ->createOptionForm([TextInput::make('name')->label('Nama kategori')->required()]),
                    ]),
                    Section::make('Foto sampul')->schema([
                        Fields::image('cover_image', 'berita', 'Foto', 1600, '16:9')->hiddenLabel(),
                        TextInput::make('cover_alt')
                            ->label('Keterangan foto')
                            ->placeholder('Contoh: Siswa kelas 5 berfoto bersama piala')
                            ->helperText('Dibacakan untuk pengguna tunanetra. Jelaskan isi foto singkat saja.'),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('cover_image')->label('')->disk('public')->square()->imageSize(48),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(60)
                    ->description(fn (Post $record): ?string => $record->category?->name),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Post $record): string => match (true) {
                        ! $record->is_published => 'Draf',
                        $record->isScheduled() => 'Terjadwal',
                        default => 'Tayang',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Tayang' => 'success',
                        'Terjadwal' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')->label('Tanggal')->date('j M Y')->sortable()->visibleFrom('md'),
                TextColumn::make('author.name')->label('Penulis')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Kategori')->options(fn () => Category::orderBy('sort')->pluck('name', 'id')),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(['draf' => 'Draf', 'tayang' => 'Tayang', 'terjadwal' => 'Terjadwal'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'draf' => $query->where('is_published', false),
                        'tayang' => $query->published(),
                        'terjadwal' => $query->where('is_published', true)->where('published_at', '>', now()),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Post $record): string => route('berita.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Post $record): bool => $record->is_published && ! $record->isScheduled()),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada berita')
            ->emptyStateDescription('Ceritakan kegiatan sekolah: lomba, upacara, kunjungan, prestasi siswa.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/buat'),
            'edit' => EditPost::route('/{record}/ubah'),
        ];
    }
}
