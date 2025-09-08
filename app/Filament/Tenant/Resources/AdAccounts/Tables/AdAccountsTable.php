<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Tables;

use App\Models\AdAccount;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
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
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
