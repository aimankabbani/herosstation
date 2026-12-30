<?php

namespace App\Filament\Resources\MessageRuleResource\Pages;

use App\Filament\Resources\MessageRuleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMessageRule extends CreateRecord
{
    protected static string $resource = MessageRuleResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
