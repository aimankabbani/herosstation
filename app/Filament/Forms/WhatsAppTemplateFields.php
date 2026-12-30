<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/** The two fields that say which approved Wevlix template to send and what goes in its blanks. */
class WhatsAppTemplateFields
{
    public static function make(): array
    {
        return [
            TextInput::make('template_id')
                ->label('Wevlix template ID')
                ->helperText('Copy the ID of an approved template from Wevlix (not its name). WhatsApp only delivers approved templates.')
                ->uuid()
                ->required()
                ->columnSpanFull(),

            Repeater::make('template_values')
                ->label('Values for the template')
                ->helperText('One line for each blank in the template, in order: the first line fills {{1}}, the second {{2}}. Write {name} for the customer\'s name. Remove all lines if the template has no blanks.')
                ->simple(TextInput::make('value')->required()->maxLength(1000))
                ->default(['{name}'])
                ->addActionLabel('Add a value')
                ->columnSpanFull(),
        ];
    }
}
