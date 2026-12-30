<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MessageLogResource\Pages;
use App\Models\MessageLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MessageLogResource extends Resource
{
    protected static ?string $model = MessageLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Messages';
    protected static ?string $navigationLabel = 'Sending history';
    protected static ?string $modelLabel = 'message';
    protected static ?string $pluralModelLabel = 'sending history';
    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('rule.name')->label('Message'),
                Tables\Columns\TextColumn::make('name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('phone')->searchable(),
                Tables\Columns\TextColumn::make('occasion')
                    ->label('For')
                    ->formatStateUsing(fn (string $state) => $state === 'once' ? 'One time' : "Birthday $state"),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        MessageLog::SENT => 'success',
                        MessageLog::FAILED => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('error')->label('Problem')->wrap(),
                Tables\Columns\TextColumn::make('attempts'),
                Tables\Columns\TextColumn::make('sent_at')
                    ->dateTime()
                    ->timezone(config('messages.timezone')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    MessageLog::SENT => 'Sent',
                    MessageLog::FAILED => 'Failed',
                    MessageLog::PENDING => 'Pending',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMessageLogs::route('/')];
    }
}
