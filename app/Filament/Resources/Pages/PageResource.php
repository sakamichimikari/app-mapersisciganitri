<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Support\Fields;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Table;
use UnitEnum;

/** Halaman statis: sarana prasarana, struktur organisasi, kebijakan privasi, dll. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 60;

    protected static ?string $modelLabel = 'halaman';

    protected static ?string $pluralModelLabel = 'Halaman lain';

    protected static ?string $slug = 'halaman';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make([
                Section::make()->schema([
                    TextInput::make('title')->label('Judul')->required()->maxLength(150)
                        ->placeholder('Contoh: Sarana dan Prasarana'),
                    Textarea::make('summary')->label('Ringkasan (opsional)')->rows(2)->maxLength(300),
                    Fields::richText('body', 'Isi halaman', 'halaman/lampiran'),
                ]),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                Section::make()->schema([
                    Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                    Toggle::make('show_in_menu')->label('Masukkan ke menu "Profil"'),
                    TextInput::make('sort')->label('Urutan di menu')->numeric()->default(0),
                    Fields::slug(),
                ]),
            ])->columnSpan(['lg' => 1]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()
                    ->description(fn (Page $record): string => '/halaman/'.$record->slug),
                IconColumn::make('show_in_menu')->label('Di menu')->boolean(),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->recordActions([
                Action::make('open')->label('Lihat')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Page $record): string => route('halaman.show', $record))->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->is_published),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/buat'),
            'edit' => EditPage::route('/{record}/ubah'),
        ];
    }
}
