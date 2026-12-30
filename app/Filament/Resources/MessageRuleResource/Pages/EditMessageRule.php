<?php

namespace App\Filament\Resources\MessageRuleResource\Pages;

use App\Filament\Resources\MessageRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMessageRule extends EditRecord
{
    protected static string $resource = MessageRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
