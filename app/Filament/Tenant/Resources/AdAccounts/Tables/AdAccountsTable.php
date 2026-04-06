<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Tables;

use App\Enums\AdAccountStatus;
use App\Enums\Currency;
use App\Filament\Tables\Columns\DateTimeColumn;
use App\Models\AdAccount;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

final class AdAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Ad Account')
                    ->description(fn (AdAccount $record): HtmlString => $record->linkToFacebook())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client.name')
                    ->label('Client')
                    ->description(fn (AdAccount $record) => $record->client?->email)
                    ->searchable()
                    ->sortable()
                    ->default('N/A'),
                TextColumn::make('businessManager.name')
                    ->label('Business Manager')
                    ->description(fn (AdAccount $record) => $record->businessManager->linkToFacebook())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currency')
                    ->searchable(),
                TextColumn::make('balance')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('spend_cap')
                    ->label('Spend Cap')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('daily_budget')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('lifetime_budget')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('spent_today')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('spent_this_month')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('impressions_today')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('clicks_today')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('conversions_today')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('ctr_today')
                    ->numeric(2)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('cpc_today')
                    ->numeric(2)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('timezone')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                DateTimeColumn::make('synced_at')
                    ->sortable(),
                DateTimeColumn::make('created_at')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                DateTimeColumn::make('updated_at')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AdAccountStatus::class)
                    ->searchable(),
                SelectFilter::make('currency')
                    ->options(Currency::class)
                    ->searchable(),
                SelectFilter::make('business_manager_id')
                    ->label('Business Manager')
                    ->relationship('businessManager', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Action::make('limit')
                        ->icon('heroicon-o-currency-dollar')
                        ->modalHeading('Set Spend Cap on Meta')
                        ->schema([
                            TextInput::make('spend_limit')
                                ->label('Spend Cap')
                                ->numeric()
                                ->minValue(0.01)
                                ->step(0.01)
                                ->required(),
                        ])
                        ->action(function (AdAccount $record, array $data): void {
                            $service = new \App\Services\FacebookMarketingService($record->businessManager->access_token);

                            $validation = $service->validateSpendLimit($data['spend_limit'], $record->currency);
                            if (! $validation['valid']) {
                                Notification::make()
                                    ->title('Invalid spend cap')
                                    ->body(implode("\n", $validation['errors']))
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $response = $service->setSpendLimit('act_'.$record->act_id, $data['spend_limit']);

                            if (! ($response['success'] ?? false)) {
                                Notification::make()
                                    ->title('Failed to update spend cap')
                                    ->body($response['message'] ?? 'Unknown error')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $record->update([
                                'spend_cap' => $response['spend_limit'],
                                'synced_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Spend cap updated')
                                ->body('Spend cap set to '.number_format((float) ($response['spend_limit'] ?? $data['spend_limit']), 2).' '.$record->currency)
                                ->success()
                                ->send();
                        }),
                ]),
            ], RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
