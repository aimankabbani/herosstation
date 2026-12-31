<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReservationResource\Pages;
use App\Filament\Resources\ReservationResource\RelationManagers;
use App\Http\Services\BotMessenger;
use App\Models\Reservation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Reservations';
    protected static ?string $pluralLabel = 'Reservations';
    protected static ?string $modelLabel = 'Reservation';


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->label('User')
                    ->searchable()
                    ->required(),

                Forms\Components\Select::make('site_id')
                    ->relationship('site', 'name')
                    ->label('Activity')
                    ->searchable()
                    ->required(),

                Forms\Components\DatePicker::make('date')
                    ->label('Date')
                    ->required(),

                Forms\Components\TimePicker::make('time')
                    ->label('Time')
                    ->required(),

                Forms\Components\Textarea::make('note')
                    ->label('Note')
                    ->rows(3),

                Forms\Components\TextInput::make('phone_number')
                    ->label('Hall phone number')
                    ->required(),

                Forms\Components\TextInput::make('customer_phone')
                    ->label('Customer WhatsApp number')
                    ->placeholder('+963...')
                    ->regex('/^\+[1-9]\d{7,14}$/'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('ID')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('User')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('site.name_en')->label('Activity')
                    ->badge()->sortable()->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        Reservation::CONFIRMED => 'success',
                        Reservation::CANCELLED => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('requested_date')
                    ->label('Asks to move to')
                    ->formatStateUsing(fn (Reservation $record) => $record->requested_date . ' ' . substr($record->requested_time, 0, 5))
                    ->badge()->color('warning'),
                Tables\Columns\TextColumn::make('date')->date()->label('Date')->sortable(),
                Tables\Columns\TextColumn::make('time')->label('Time')->sortable(),
                Tables\Columns\TextColumn::make('note')->limit(30)->label('Note'),
                Tables\Columns\TextColumn::make('phone_number')->label('Hall phone')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Created At')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('site_id')
                    ->label('Site')
                    ->relationship('site', 'name_en'),
                Tables\Filters\SelectFilter::make('status')->options([
                    Reservation::NEW => 'New',
                    Reservation::CONFIRMED => 'Confirmed',
                    Reservation::CANCELLED => 'Cancelled',
                ]),
                Tables\Filters\Filter::make('change')
                    ->label('Asks for a change')
                    ->query(fn (Builder $query) => $query->whereNotNull('requested_date')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    self::decision('confirm', 'Confirm', 'success', 'staff_confirmed',
                        fn (Reservation $r) => $r->status === Reservation::NEW && ! $r->requested_date,
                        fn (Reservation $r) => ['status' => Reservation::CONFIRMED]),
                    self::decision('acceptChange', 'Accept change', 'success', 'staff_change_accepted',
                        fn (Reservation $r) => $r->requested_date !== null,
                        fn (Reservation $r) => [
                            'date' => $r->requested_date, 'time' => $r->requested_time, 'status' => Reservation::CONFIRMED,
                            'requested_date' => null, 'requested_time' => null,
                        ]),
                    self::decision('declineChange', 'Decline change', 'warning', 'staff_change_declined',
                        fn (Reservation $r) => $r->requested_date !== null,
                        fn (Reservation $r) => ['requested_date' => null, 'requested_time' => null]),
                    self::decision('cancel', 'Cancel', 'danger', 'staff_cancelled',
                        fn (Reservation $r) => $r->status !== Reservation::CANCELLED,
                        fn (Reservation $r) => ['status' => Reservation::CANCELLED, 'requested_date' => null, 'requested_time' => null]),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ], position: ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    /** A button that changes a booking and tells the customer, if WhatsApp allows it at that moment. */
    private static function decision(string $name, string $label, string $color, string $message, \Closure $visible, \Closure $changes): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label($label)
            ->color($color)
            ->visible(fn (Reservation $record) => $visible($record))
            ->requiresConfirmation()
            ->action(function (Reservation $record) use ($changes, $message) {
                $record->update($changes($record));
                $told = app(BotMessenger::class)->tell($record, $message);

                Notification::make()
                    ->title('Booking saved')
                    ->body($told ? 'The customer was told on WhatsApp.' : 'The customer was not told on WhatsApp. Please contact them yourself.')
                    ->color($told ? 'success' : 'warning')
                    ->send();
            });
    }

    /** How many customers are waiting for an answer to a change they asked for. */
    public static function getNavigationBadge(): ?string
    {
        return Reservation::whereNotNull('requested_date')->count() ?: null;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReservations::route('/'),
            'create' => Pages\CreateReservation::route('/create'),
            'edit' => Pages\EditReservation::route('/{record}/edit'),
        ];
    }
}
