<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PhoneNumbersResource\Pages;
use App\Filament\Forms\WhatsAppTemplateFields;
use App\Http\Services\WevlixService;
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
                    ->form(WhatsAppTemplateFields::make())
                    ->action(function (Collection $records, array $data) {
                        $wevlix = app(WevlixService::class);

                        if (! $wevlix->canSendToCustomers()) {
                            Notification::make()
                                ->title('WhatsApp sending is off')
                                ->body('Nothing was sent. WEVLIX_API_KEY and WEVLIX_SENDING_ENABLED must be set in .env.')
                                ->danger()
                                ->send();

                            return;
                        }

                        set_time_limit(0);
                        $result = $wevlix->sendBulk($records, $data['template_id'], $data['template_values'] ?? []);

                        Notification::make()
                            ->title("Accepted by Wevlix: {$result['accepted']}, failed: {$result['failed']}")
                            ->body($result['error'] ?? 'Delivery can take a few minutes. See Message Logs in Wevlix.')
                            ->status($result['failed'] ? 'warning' : 'success')
                            ->persistent()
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
