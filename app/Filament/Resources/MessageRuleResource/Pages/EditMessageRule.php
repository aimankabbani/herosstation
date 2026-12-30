<?php

namespace App\Filament\Resources\MessageRuleResource\Pages;

use App\Filament\Resources\MessageRuleResource;
use App\Models\MessageRule;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMessageRule extends EditRecord
{
    protected static string $resource = MessageRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /** A rule that now reaches other people is switched off, so that the new number is checked first. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MessageRule $record */
        $before = [$record->based_on, MessageRule::cleanConditions($record->conditions ?? [])];
        $record->fill($data);
        $after = [$record->based_on, MessageRule::cleanConditions($record->conditions ?? [])];

        if ($record->active && $before !== $after) {
            $record->active = false;
            Notification::make()
                ->title('The rule was switched off')
                ->body('It now reaches different customers. Check the number, then switch it on again.')
                ->warning()
                ->persistent()
                ->send();
        }

        $record->save();

        return $record;
    }
}
