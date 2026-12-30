<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PhoneNumbersResource\Pages;
use App\Http\Services\NabdaService;
use App\Models\PhoneNumbers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\BulkAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;


class PhoneNumbersResource extends Resource
{
    protected static ?string $model = PhoneNumbers::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Numbers';
    protected static ?string $navigationGroup = 'Reports';

    // ---------------- FORM ----------------
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Full Name')
                ->required()
                ->maxLength(255),

            Forms\Components\DatePicker::make('date_of_birth')
                ->label('Date of Birth')
                ->required(),

            Tables\Columns\TextColumn::make('gender')
                ->label(__('translate.gender'))
                ->sortable()
                ->formatStateUsing(fn($state) => $state === 'male' ? __('translate.male') : __('translate.female')),

            Forms\Components\TextInput::make('phone')
                ->label('Phone Number')
                ->required()
                ->tel(),

            Forms\Components\Select::make('hall_id')
                ->label('Hall')
                ->relationship('hall', 'name_ar')
                ->required(),

            Forms\Components\TextInput::make('occurrence_count')
                ->label('Occurrence')
                ->disabled(), // هذا الحقل يُحسب تلقائيًا
        ]);
    }

    // ---------------- TABLE ----------------
    public static function table(Table $table): Table
    {

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Full Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('gender')
                    ->label(__('translate.gender'))
                    ->sortable()
                    ->formatStateUsing(fn($state) => $state === 'male' ? __('translate.male') : __('translate.female')),

                Tables\Columns\TextColumn::make('date_of_birth')
                    ->label('Date of Birth')
                    ->date(),

                Tables\Columns\TextColumn::make('age')
                    ->state(fn (PhoneNumbers $record) => $record->date_of_birth
                        ? Carbon::parse($record->date_of_birth)->age
                        : null),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Phone Number')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('site.name_ar')
                    ->label('Site')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('job')
                    ->formatStateUsing(fn (string $state, PhoneNumbers $record) => $state === 'other'
                        ? $record->job_other
                        : __("translate.jobs.$state")),

                Tables\Columns\TextColumn::make('feedback')
                    ->formatStateUsing(fn (string $state) => __("translate.feedback_options.$state"))
                    ->description(fn (PhoneNumbers $record) => $record->feedback_note)
                    ->wrap(),

                Tables\Columns\TextColumn::make('occurrence_count')
                    ->label('Occurrence')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Created')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('site_id')
                    ->label('Site')
                    ->relationship('site', 'name_en'),
                Tables\Filters\SelectFilter::make('feedback')
                    ->options(fn () => __('translate.feedback_options')),
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                BulkAction::make('sendBulkMessage')
                    ->label('Send Bulk Message')
                    ->form([
                        Forms\Components\Textarea::make('message')
                            ->label('Message')
                            ->required()
                    ])
                    ->action(function (Collection $records, array $data) {
                        $msgs = app(NabdaService::class);

                        $msgs->sendBulk($records, $data['message']);

                        Notification::make()
                            ->title('Bulk messages sent successfully!')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->icon('heroicon-o-envelope'),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPhoneNumbers::route('/'),
            // 'create' => Pages\CreatePhoneNumbers::route('/create'),
            // 'edit' => Pages\EditPhoneNumbers::route('/{record}/edit'),
        ];
    }
}
