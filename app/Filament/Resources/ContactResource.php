<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactResource\Pages;
use App\Models\Contact;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationGroup = 'Messages';
    protected static ?string $navigationLabel = 'Contact us messages';
    protected static ?string $modelLabel = 'message';
    protected static ?string $pluralModelLabel = 'Contact us messages';
    protected static ?int $navigationSort = 0;

    public static function canCreate(): bool
    {
        return false;
    }

    /** How many messages nobody has opened yet. */
    public static function getNavigationBadge(): ?string
    {
        return Contact::whereNull('read_at')->count() ?: null;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->columns(2)->schema([
            TextEntry::make('name'),
            TextEntry::make('email')->copyable(),
            TextEntry::make('site.name_en')->label('Site')->placeholder('-'),
            TextEntry::make('created_at')->label('Received')->dateTime()->timezone(config('messages.timezone')),
            TextEntry::make('subject')->placeholder('-')->columnSpanFull()->extraAttributes(['dir' => 'auto']),
            TextEntry::make('message')
                ->formatStateUsing(fn (string $state) => new HtmlString(nl2br(e($state))))
                ->columnSpanFull()
                ->extraAttributes(['dir' => 'auto']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->columns([
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->state(fn (Contact $record) => $record->read_at ? 'Read' : 'New')
                    ->color(fn (string $state) => $state === 'New' ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('site.name_en')->label('Site')->badge(),
                Tables\Columns\TextColumn::make('subject')->limit(40)->searchable(),
                Tables\Columns\TextColumn::make('message')->limit(60)->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime()
                    ->timezone(config('messages.timezone'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('site_id')
                    ->label('Site')
                    ->relationship('site', 'name_en'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->label('Open')
                        ->modalHeading(fn (Contact $record) => 'Message from ' . $record->name)
                        ->mountUsing(fn (Contact $record) => $record->read_at ?? $record->update(['read_at' => now()])),
                    Tables\Actions\Action::make('reply')
                        ->label('Reply by email')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('gray')
                        ->url(fn (Contact $record) => 'mailto:' . rawurlencode($record->email)
                            . '?subject=' . rawurlencode('Re: ' . ($record->subject ?: 'Heroes Station'))),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ], position: ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListContacts::route('/')];
    }
}
