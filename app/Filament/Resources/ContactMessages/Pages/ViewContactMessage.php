<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var ContactMessage $message */
        $message = $this->getRecord();

        if ($message->status === 'baru' && Filament::auth()->user()->can('update', $message)) {
            $message->update(['status' => 'dibaca']);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markReplied')
                ->label('Tandai sudah dibalas')
                ->visible(fn (): bool => $this->getRecord()->status !== 'dibalas')
                ->authorize(fn (): bool => Filament::auth()->user()->can('update', $this->getRecord()))
                ->action(fn () => $this->getRecord()->update(['status' => 'dibalas'])),
            DeleteAction::make(),
        ];
    }
}
