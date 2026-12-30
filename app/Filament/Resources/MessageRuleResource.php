<?php

namespace App\Filament\Resources;

use App\Filament\Forms\WhatsAppTemplateFields;
use App\Filament\Resources\MessageRuleResource\Pages;
use App\Models\MessageRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MessageRuleResource extends Resource
{
    protected static ?string $model = MessageRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-cake';
    protected static ?string $navigationGroup = 'Messages';
    protected static ?string $navigationLabel = 'Birthday messages';
    protected static ?string $modelLabel = 'birthday message';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Name')
                ->helperText('Only you see this, for example "One week before".')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            Forms\Components\Select::make('timing')
                ->label('When to send')
                ->options([
                    MessageRule::BEFORE => 'Before the birthday',
                    MessageRule::ON_DAY => 'On the birthday',
                    MessageRule::AFTER => 'After the birthday',
                ])
                ->default(MessageRule::BEFORE)
                ->selectablePlaceholder(false)
                ->live()
                ->required(),

            Forms\Components\TextInput::make('days')
                ->label('Number of days')
                ->integer()
                ->minValue(1)
                ->maxValue(180)
                ->default(7)
                ->visible(fn (Get $get) => $get('timing') !== MessageRule::ON_DAY)
                ->required(),

            Forms\Components\TimePicker::make('send_time')
                ->label('Time')
                ->helperText('Time zone: ' . config('messages.timezone'))
                ->seconds(false)
                ->default('10:00')
                ->required(),

            Forms\Components\Select::make('site_id')
                ->label('Site')
                ->relationship('site', 'name_en')
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->name_en ?: ($record->name_ar ?: $record->slug))
                ->placeholder('All sites')
                ->visible(fn () => MessageRule::canFilterBySite()),

            ...WhatsAppTemplateFields::make(),

            Forms\Components\Textarea::make('message')
                ->label('Text of the template')
                ->helperText('Only a note for you. Customers get the text that was approved in Wevlix, so changing it here changes nothing for them.')
                ->rows(5)
                ->maxLength(1000)
                ->dehydrateStateUsing(fn (?string $state) => $state ?? '')
                ->columnSpanFull(),

            Forms\Components\Toggle::make('active')
                ->label('Active')
                ->helperText('Messages are only sent while this is on.')
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),

                Tables\Columns\TextColumn::make('timing')
                    ->label('When')
                    ->formatStateUsing(fn (MessageRule $record) => $record->timingLabel()),

                Tables\Columns\TextColumn::make('send_time')
                    ->label('Time')
                    ->formatStateUsing(fn (string $state) => substr($state, 0, 5)),

                Tables\Columns\TextColumn::make('site.name_en')
                    ->label('Site')
                    ->placeholder('All sites')
                    ->visible(fn () => MessageRule::canFilterBySite()),

                Tables\Columns\TextColumn::make('matching_today')
                    ->label('Customers today')
                    ->state(fn (MessageRule $record) => $record
                        ->customersFor(now(config('messages.timezone')))
                        ->distinct()
                        ->count('phone')),

                Tables\Columns\TextColumn::make('template_id')
                    ->label('Template')
                    ->formatStateUsing(fn () => 'Set')
                    ->badge()
                    ->color('success')
                    ->placeholder('Missing'),

                Tables\Columns\ToggleColumn::make('active')
                    ->disabled(fn (MessageRule $record) => ! $record->template_id),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('This also deletes its sending history.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMessageRules::route('/'),
            'create' => Pages\CreateMessageRule::route('/create'),
            'edit' => Pages\EditMessageRule::route('/{record}/edit'),
        ];
    }
}
