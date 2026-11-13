<?php

namespace App\Filament\Resources\Achievements;

use App\Filament\Resources\Achievements\Pages\CreateAchievement;
use App\Filament\Resources\Achievements\Pages\EditAchievement;
use App\Filament\Resources\Achievements\Pages\ListAchievements;
use App\Filament\Support\Fields;
use App\Models\Achievement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use UnitEnum;

class AchievementResource extends Resource
{
    protected static ?string $model = Achievement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 26;

    protected static ?string $modelLabel = 'prestasi';

    protected static ?string $pluralModelLabel = 'Prestasi';

    protected static ?string $slug = 'prestasi';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')
                            ->label('Prestasi')
                            ->required()
                            ->maxLength(200)
                            ->placeholder('Contoh: Juara 1 Lomba Pidato Bahasa Sunda'),
                        TextInput::make('achiever')
                            ->label('Diraih oleh')
                            ->maxLength(200)
                            ->placeholder('Contoh: Tim Pramuka Siaga, atau nama siswa')
                            ->helperText('Tulis nama siswa hanya bila orang tuanya setuju. Jangan cantumkan NISN atau data pribadi lain.'),
                        TextInput::make('organizer')->label('Penyelenggara')->maxLength(200)
                            ->placeholder('Contoh: Dinas Pendidikan Kota Bandung'),
                        Textarea::make('description')->label('Keterangan')->rows(4)->maxLength(2000),
                    ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make()->schema([
                        Select::make('level')->label('Tingkat')->options(Achievement::LEVELS)->required()->native(false),
                        DatePicker::make('achieved_on')->label('Tanggal')->required()->native(false)->displayFormat('j M Y')->maxDate(today()),
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                        Fields::image('image', 'prestasi', 'Foto (opsional)', 1600, '4:3'),
                    ]),
                    Section::make()->schema([Fields::slug()])->collapsed()->heading('Pengaturan lain'),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('achieved_on', 'desc')
            ->columns([
                TextColumn::make('achieved_on')->label('Tanggal')->date('j M Y')->sortable(),
                TextColumn::make('title')->label('Prestasi')->searchable()->limit(60)
                    ->description(fn (Achievement $record): ?string => $record->achiever),
                TextColumn::make('level')->label('Tingkat')->formatStateUsing(fn (string $state) => Achievement::LEVELS[$state] ?? $state)->visibleFrom('md'),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->filters([SelectFilter::make('level')->label('Tingkat')->options(Achievement::LEVELS)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada prestasi')
            ->emptyStateDescription('Catat kejuaraan dan penghargaan yang diraih siswa, guru, atau sekolah.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAchievements::route('/'),
            'create' => CreateAchievement::route('/buat'),
            'edit' => EditAchievement::route('/{record}/ubah'),
        ];
    }
}
