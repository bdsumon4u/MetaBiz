<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Tables;

use App\Models\AdAccount;
use Filament\Actions\Action as PageAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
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
                TextColumn::make('act_id')
                    ->label('ACT ID')
                    ->searchable()
                    ->sortable(),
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
                    ->toggleable(isToggledHiddenByDefault: true)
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
                TextColumn::make('last_sync_at')
                    ->label('Last Sync')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('synced_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'DISABLED' => 'Disabled',
                        'UNSETTLED' => 'Unsettled',
                        'PENDING_RISK_REVIEW' => 'Pending Risk Review',
                        'PENDING_SETTLEMENT' => 'Pending Settlement',
                        'IN_GRACE_PERIOD' => 'In Grace Period',
                        'PENDING_CLOSURE' => 'Pending Closure',
                        'CLOSED' => 'Closed',
                    ]),
                SelectFilter::make('currency')
                    ->options(fn () => AdAccount::query()->select('currency')->distinct()->pluck('currency', 'currency')->toArray()),
                SelectFilter::make('business_manager_id')
                    ->label('Business Manager')
                    ->options(fn () => \App\Models\BusinessManager::query()->pluck('name', 'id')->toArray()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                PageAction::make('setSpendCap')
                    ->label('Set Spend Cap')
                    ->icon('heroicon-o-currency-dollar')
                    ->modalHeading('Set Spend Cap on Meta')
                    ->form([
                        TextInput::make('spend_limit')
                            ->label('Spend Cap')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->required(),
                    ])
                    ->action(function (AdAccount $record, array $data): void {
                        $service = new \App\Services\FacebookMarketingService();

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
                            'last_sync_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Spend cap updated')
                            ->body('Spend cap set to '.number_format((float) ($response['spend_limit'] ?? $data['spend_limit']), 2).' '.$record->currency)
                            ->success()
                            ->send();
                    }),
                PageAction::make('removeSpendCap')
                    ->label('Remove Spend Cap')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (AdAccount $record): void {
                        $service = new \App\Services\FacebookMarketingService();
                        $response = $service->removeSpendLimit('act_'.$record->act_id);

                        if (! ($response['success'] ?? false)) {
                            Notification::make()
                                ->title('Failed to remove spend cap')
                                ->body($response['message'] ?? 'Unknown error')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'spend_cap' => null,
                            'last_sync_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Spend cap removed')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
