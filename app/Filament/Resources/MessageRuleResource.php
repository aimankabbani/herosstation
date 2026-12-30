<?php

namespace App\Filament\Resources;

use App\Filament\Forms\WhatsAppTemplateFields;
use App\Filament\Resources\MessageRuleResource\Pages;
use App\Http\Services\WevlixService;
use App\Models\MessageRule;
use App\Models\Site;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MessageRuleResource extends Resource
{
    protected static ?string $model = MessageRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'Messages';
    protected static ?string $navigationLabel = 'Message rules';
    protected static ?string $modelLabel = 'message rule';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Name')
                ->helperText('Only you see this, for example "Students, one week before birthday".')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            Forms\Components\Section::make('Who gets it')
                ->description('Fill in only what matters. A customer must meet everything you fill in. Leave it all empty for every customer.')
                ->columns(2)
                ->statePath('conditions')
                ->schema(self::conditionFields()),

            Forms\Components\Section::make('When it is sent')
                ->columns(2)
                ->schema(self::timingFields()),

            Forms\Components\Section::make('What is sent')
                ->schema([
                    ...WhatsAppTemplateFields::make(),

                    Forms\Components\Textarea::make('message')
                        ->label('Text of the template')
                        ->helperText('Only a note for you. Customers get the text that was approved in Wevlix, so changing it here changes nothing for them.')
                        ->rows(4)
                        ->maxLength(1000)
                        ->dehydrateStateUsing(fn (?string $state) => $state ?? ''),
                ]),

            Forms\Components\Placeholder::make('reach')
                ->label('How many customers this reaches')
                ->content(fn (Get $get) => (new MessageRule([
                    'based_on' => $get('based_on'),
                    'conditions' => $get('conditions') ?? [],
                ]))->reachLabel(self::now()))
                ->helperText('A new rule starts off. Switch it on from the list after you have checked this number.')
                ->columnSpanFull(),
        ]);
    }

    private static function conditionFields(): array
    {
        return [
            Forms\Components\Select::make('sites')
                ->label('Site')
                ->options(fn () => Site::all()->mapWithKeys(fn (Site $s) => [$s->id => $s->name_en ?: ($s->name_ar ?: $s->slug)]))
                ->placeholder('All sites')
                ->multiple()
                ->live(),

            Forms\Components\Select::make('genders')
                ->label('Gender')
                ->options(fn () => ['male' => __('translate.male'), 'female' => __('translate.female')])
                ->placeholder('Any')
                ->multiple()
                ->live(),

            Forms\Components\Select::make('jobs')
                ->label('Job')
                ->options(fn () => __('translate.jobs'))
                ->placeholder('Any')
                ->multiple()
                ->live(),

            Forms\Components\Select::make('feedback')
                ->label('Feedback')
                ->options(fn () => __('translate.feedback_options'))
                ->placeholder('Any')
                ->multiple()
                ->live(),

            Forms\Components\TextInput::make('age_from')
                ->label('Age from')
                ->integer()->minValue(0)->maxValue(120)
                ->live(onBlur: true),

            Forms\Components\TextInput::make('age_to')
                ->label('Age up to')
                ->integer()->minValue(0)->maxValue(120)
                ->rule(self::notBelow('age_from'))
                ->live(onBlur: true),

            Forms\Components\DatePicker::make('signed_up_from')
                ->label('Signed up from')
                ->live(onBlur: true),

            Forms\Components\DatePicker::make('signed_up_until')
                ->label('Signed up until')
                ->rule(self::notBelow('signed_up_from'))
                ->live(onBlur: true),

            Forms\Components\TextInput::make('visits_from')
                ->label('Number of visits, at least')
                ->integer()->minValue(1)
                ->live(onBlur: true),

            Forms\Components\TextInput::make('job_other')
                ->label('Typed job contains')
                ->maxLength(255)
                ->live(onBlur: true),

            Forms\Components\TextInput::make('feedback_note')
                ->label('Feedback note contains')
                ->maxLength(255)
                ->live(onBlur: true),

            Forms\Components\TextInput::make('name')
                ->label('Customer name contains')
                ->maxLength(255)
                ->live(onBlur: true),

            Forms\Components\TextInput::make('phone')
                ->label('Phone number contains')
                ->maxLength(20)
                ->live(onBlur: true),
        ];
    }

    /** The end of a range may not be before its start. Either side may stay empty. */
    private static function notBelow(string $start): Closure
    {
        return fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get, $start) {
            if (filled($get($start)) && filled($value) && $value < $get($start)) {
                $fail('This must not be before the start of the range.');
            }
        };
    }

    private static function timingFields(): array
    {
        $isDate = fn (Get $get) => $get('based_on') === MessageRule::DATE;

        return [
            Forms\Components\Select::make('based_on')
                ->label('Based on')
                ->options([
                    MessageRule::BIRTHDAY => 'The customer\'s birthday (every year)',
                    MessageRule::SIGN_UP => 'The day the customer signed up',
                    MessageRule::DATE => 'A date I choose (one time)',
                ])
                ->default(MessageRule::BIRTHDAY)
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
                    'timing',
                    $state === MessageRule::SIGN_UP ? MessageRule::AFTER : MessageRule::BEFORE,
                ))
                ->required(),

            Forms\Components\Select::make('timing')
                ->label('When to send')
                ->options($options = fn (Get $get) => $get('based_on') === MessageRule::SIGN_UP
                    ? [
                        MessageRule::ON_DAY => 'Right after signing up (within minutes)',
                        MessageRule::AFTER => 'Days after signing up',
                    ]
                    : [
                        MessageRule::BEFORE => 'Before the birthday',
                        MessageRule::ON_DAY => 'On the birthday',
                        MessageRule::AFTER => 'After the birthday',
                    ])
                ->in(fn (Get $get) => array_keys($options($get)))
                ->default(MessageRule::BEFORE)
                ->selectablePlaceholder(false)
                ->live()
                ->hidden($isDate)
                ->required(),

            Forms\Components\DatePicker::make('send_on')
                ->label('Date')
                ->helperText('Each person gets this rule\'s message once, even if you change the date later. To write to them again, make a new rule.')
                ->visible($isDate)
                ->required(),

            Forms\Components\TextInput::make('days')
                ->label('Number of days')
                ->integer()
                ->minValue(1)
                ->maxValue(fn (Get $get) => $get('based_on') === MessageRule::SIGN_UP ? 3650 : 180)
                ->default(7)
                ->hidden(fn (Get $get) => $isDate($get) || $get('timing') === MessageRule::ON_DAY)
                ->required(),

            Forms\Components\TimePicker::make('send_time')
                ->label('Time')
                ->helperText('Time zone: ' . config('messages.timezone'))
                ->seconds(false)
                ->default('10:00')
                ->hidden(fn (Get $get) => $get('based_on') === MessageRule::SIGN_UP && $get('timing') === MessageRule::ON_DAY)
                ->required(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),

                Tables\Columns\IconColumn::make('active')->label('On')->boolean(),

                Tables\Columns\TextColumn::make('who')
                    ->label('Who')
                    ->state(fn (MessageRule $record) => $record->conditionsLabel())
                    ->wrap(),

                Tables\Columns\TextColumn::make('timing')
                    ->label('When')
                    ->formatStateUsing(fn (MessageRule $record) => $record->timingLabel())
                    ->description(fn (MessageRule $record) => $record->sendsRightAway()
                        ? null
                        : 'at ' . substr($record->send_time, 0, 5)),

                Tables\Columns\TextColumn::make('matching')
                    ->label('Match')
                    ->state(fn (MessageRule $record) => MessageRule::countPeople($record->audience(self::now()))),

                Tables\Columns\TextColumn::make('matching_today')
                    ->label('Today')
                    ->state(fn (MessageRule $record) => $record->sendsRightAway()
                        ? null
                        : MessageRule::countPeople($record->customersFor(self::now())))
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('template_id')
                    ->label('Template')
                    ->formatStateUsing(fn () => 'Set')
                    ->badge()
                    ->color('success')
                    ->placeholder('Missing'),
            ])
            ->actions([
                Tables\Actions\Action::make('switchOn')
                    ->label('Switch on')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (MessageRule $record) => ! $record->active)
                    ->disabled(fn (MessageRule $record) => ! $record->template_id)
                    ->requiresConfirmation()
                    ->modalHeading(fn (MessageRule $record) => "Switch on \"$record->name\"?")
                    ->modalDescription(fn (MessageRule $record) => self::switchOnText($record))
                    ->action(fn (MessageRule $record) => $record->update(['active' => true])),
                Tables\Actions\Action::make('switchOff')
                    ->label('Switch off')
                    ->icon('heroicon-o-pause')
                    ->color('gray')
                    ->visible(fn (MessageRule $record) => $record->active)
                    ->action(fn (MessageRule $record) => $record->update(['active' => false])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('This also deletes its sending history.'),
            ]);
    }

    private static function switchOnText(MessageRule $rule): string
    {
        $text = "Who: {$rule->conditionsLabel()}. When: {$rule->timingLabel()}. " . $rule->reachLabel(self::now());

        if ($rule->based_on === MessageRule::DATE && $rule->send_on < self::now()->toDateString()) {
            $text .= ' This date has passed, so nothing will be sent.';
        }
        if (! config('messages.enabled') || ! app(WevlixService::class)->canSendToCustomers()) {
            $text .= ' Sending is still switched off for the whole site, so nothing goes out until that is turned on.';
        }

        return $text;
    }

    private static function now(): \Illuminate\Support\Carbon
    {
        return now(config('messages.timezone'));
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
