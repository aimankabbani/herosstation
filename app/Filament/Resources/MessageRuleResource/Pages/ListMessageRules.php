<?php

namespace App\Filament\Resources\MessageRuleResource\Pages;

use App\Filament\Resources\MessageRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMessageRules extends ListRecords
{
    protected static string $resource = MessageRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
