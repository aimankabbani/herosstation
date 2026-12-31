<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BotConversationResource\Pages;
use App\Http\Services\BotMessenger;
use App\Models\BotConversation;
use App\Models\BotMessage;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BotConversationResource extends Resource
{
    protected static ?string $model = BotConversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'Messages';
    protected static ?string $navigationLabel = 'WhatsApp chats';
    protected static ?string $modelLabel = 'chat';
    protected static ?string $pluralModelLabel = 'WhatsApp chats';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    /** How many customers are waiting for a person. */
    public static function getNavigationBadge(): ?string
    {
        return BotConversation::where('needs_staff', true)->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('phone')->searchable(),
                Tables\Columns\TextColumn::make('needs_staff')
                    ->label('Answered by')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Waiting for your team' : 'Bot')
                    ->color(fn (bool $state) => $state ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('last_inbound_at')
                    ->label('Last message from customer')
                    ->dateTime()
                    ->timezone(config('messages.timezone')),
            ])
            ->filters([
                Tables\Filters\Filter::make('waiting')
                    ->label('Waiting for your team')
                    ->query(fn ($query) => $query->where('needs_staff', true)),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->modalHeading(fn (BotConversation $record) => $record->phone)
                    ->modalContent(fn (BotConversation $record) => view('filament.bot-chat', ['messages' => $record->messages]))
                    ->form([
                        Forms\Components\Textarea::make('text')
                            ->label('Your reply')
                            ->helperText('WhatsApp only delivers replies within 24 hours of the customer\'s last message.')
                            ->required()
                            ->maxLength(4096),
                    ])
                    ->modalSubmitActionLabel('Send on WhatsApp')
                    ->action(function (BotConversation $record, array $data) {
                        // Once a person writes, the bot stays out of the chat.
                        $record->update(['needs_staff' => true]);
                        $sent = app(BotMessenger::class)->send($record, BotMessage::STAFF, $data['text']);

                        Notification::make()
                            ->title($sent ? 'Sent' : 'Not sent')
                            ->body($sent ? null : 'The bot is switched off, 24 hours have passed, or Wevlix refused the message.')
                            ->color($sent ? 'success' : 'danger')
                            ->send();
                    }),
                Tables\Actions\Action::make('handBack')
                    ->label('Hand back to the bot')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (BotConversation $record) => $record->needs_staff)
                    ->action(fn (BotConversation $record) => $record->update(['needs_staff' => false, 'state' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListBotConversations::route('/')];
    }
}
