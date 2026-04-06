<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Tables;

use App\Filament\Tables\Columns\DateTimeColumn;
use App\Models\BusinessManager;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;

final class BusinessManagersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Business Manager')
                    ->description(fn (BusinessManager $record): \Illuminate\Support\HtmlString => $record->linkToFacebook())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('currency')
                    ->searchable(),
                TextColumn::make('balance')
                    ->numeric()
                    ->sortable(),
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
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    // ViewAction::make(),
                    EditAction::make(),
                    Action::make('sync')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->action(function (BusinessManager $record): void {
                            try {
                                $service = FacebookMarketingService::create($record->access_token);
                                $adAccounts = $service->getBusinessManagerAdAccounts($record->bm_id);

                                foreach ($adAccounts as $adAccountData) {
                                    $record->adAccounts()->updateOrCreate(
                                        ['act_id' => $adAccountData['act_id']],
                                        Arr::except($adAccountData, [
                                            'id',
                                            'created_time',
                                            'amount_spent',
                                            'business_id',
                                            'synced_at',
                                        ]),
                                    );
                                }

                                Notification::make()
                                    ->title('Sync Successful')
                                    ->body("Business Manager {$record->name} synced successfully with Facebook.")
                                    ->success()
                                    ->send();
                            } catch (Exception $e) {
                                Notification::make()
                                    ->title('Sync Failed')
                                    ->body("Failed to sync Business Manager {$record->name}: ".$e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
