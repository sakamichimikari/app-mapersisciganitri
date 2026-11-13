<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Pesan dari form kontak website. Ditampilkan sebagai teks biasa (08 C15). */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'Kotak masuk';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pesan';

    protected static ?string $pluralModelLabel = 'Pesan dari website';

    protected static ?string $slug = 'pesan';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::where('status', 'baru')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('name')->label('Dari'),
                TextEntry::make('contact')->label('Kontak')->copyable(),
                TextEntry::make('created_at')->label('Dikirim')->dateTime('l, j F Y H:i'),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ContactMessage::STATUSES[$state] ?? $state),
                TextEntry::make('subject')->label('Perihal')->placeholder('-')->columnSpanFull(),
                // Teks biasa (tanpa HTML), baris baru dipertahankan.
                TextEntry::make('message')->label('Pesan')->columnSpanFull()
                    ->extraAttributes(['class' => 'whitespace-pre-line']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Masuk')->since()->sortable(),
                TextColumn::make('name')->label('Dari')->searchable()
                    ->weight(fn (ContactMessage $record) => $record->status === 'baru' ? 'bold' : null),
                TextColumn::make('subject')->label('Perihal')->placeholder('-')->limit(40),
                TextColumn::make('message')->label('Pesan')->limit(60)->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => ContactMessage::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'baru' => 'warning',
                        'dibalas' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([SelectFilter::make('status')->label('Status')->options(ContactMessage::STATUSES)])
            ->recordActions([
                ViewAction::make()->label('Baca'),
                Action::make('markReplied')->label('Tandai sudah dibalas')->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (ContactMessage $record): bool => $record->status !== 'dibalas')
                    ->authorize(fn (ContactMessage $record): bool => auth()->user()->can('update', $record))
                    ->action(fn (ContactMessage $record) => $record->update(['status' => 'dibalas'])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Belum ada pesan')
            ->emptyStateDescription('Pesan dari halaman Kontak di website akan muncul di sini.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }
}
