<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Filament\Support\Fields;
use App\Models\Document;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use UnitEnum;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 28;

    protected static ?string $modelLabel = 'dokumen';

    protected static ?string $pluralModelLabel = 'Unduhan';

    protected static ?string $slug = 'unduhan';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')->label('Judul dokumen')->required()->maxLength(200)
                            ->placeholder('Contoh: Kalender Pendidikan 2026/2027'),
                        Textarea::make('description')->label('Keterangan singkat')->rows(3)->maxLength(1000),
                        FileUpload::make('file')
                            ->label('File')
                            ->required()
                            ->disk('public')
                            ->directory('dokumen')
                            ->visibility('public')
                            ->acceptedFileTypes(Document::MIME_TYPES)
                            ->maxSize(10240)
                            ->storeFileNamesIn('original_name')
                            ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::random(32).'.'.$file->guessExtension())
                            // Ekstensi ditebak server dari isi file, harus masuk daftar putih (SEC-21).
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                                if ($value instanceof UploadedFile && ! in_array($value->guessExtension(), Document::EXTENSIONS, true)) {
                                    $fail('Jenis file tidak dikenali. Gunakan PDF, Word (.docx), Excel (.xlsx), atau PowerPoint (.pptx).');
                                }
                            })
                            ->helperText('PDF, Word, Excel, atau PowerPoint, maks. 10 MB. Dokumen ini bisa diunduh siapa saja, jadi jangan unggah file berisi data pribadi siswa atau orang tua.'),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make()->schema([
                        Select::make('category')->label('Kategori')->options(Document::CATEGORIES)->default('umum')->required()->native(false),
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Dokumen')->searchable()->limit(60)
                    ->description(fn (Document $record): string => $record->categoryLabel()),
                TextColumn::make('download_count')->label('Diunduh')->numeric()->sortable()->visibleFrom('md'),
                TextColumn::make('updated_at')->label('Diperbarui')->date('j M Y')->sortable()->visibleFrom('md'),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->filters([SelectFilter::make('category')->label('Kategori')->options(Document::CATEGORIES)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada dokumen')
            ->emptyStateDescription('Unggah dokumen untuk umum, misalnya kalender pendidikan, formulir pendaftaran, atau tata tertib.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/buat'),
            'edit' => EditDocument::route('/{record}/ubah'),
        ];
    }
}
