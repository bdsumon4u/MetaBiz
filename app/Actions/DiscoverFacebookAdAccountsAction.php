<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BusinessManager;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

final class DiscoverFacebookAdAccountsAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Discover Facebook Ad Accounts')
            ->icon('heroicon-o-magnifying-glass')
            ->color('info')
            ->modalHeading('Discover Facebook Ad Accounts')
            ->modalDescription('Discover and sync ad accounts from your Facebook Business Managers')
            ->form([
                Select::make('business_manager_id')
                    ->label('Business Manager')
                    ->options(function () {
                        return BusinessManager::whereNotNull('facebook_bm_id')
                            ->pluck('name', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->placeholder('Select a Business Manager')
                    ->helperText('Choose a Business Manager to discover ad accounts from')
                    ->required(),

                Toggle::make('sync_to_database')
                    ->label('Sync to Database')
                    ->default(true)
                    ->helperText('Automatically create/update ad accounts in your local database'),

                Toggle::make('update_existing')
                    ->label('Update Existing Accounts')
                    ->default(true)
                    ->helperText('Update existing ad accounts with latest data from Facebook'),
            ])
            ->action(function (array $data): void {
                $this->handleDiscovery($data);
            });
    }

    private function handleDiscovery(array $data): void
    {
        try {
            $businessManager = BusinessManager::find($data['business_manager_id']);
            $facebookService = new FacebookMarketingService();

            if (! $businessManager || ! $businessManager->facebook_bm_id) {
                Notification::make()
                    ->title('Invalid Business Manager')
                    ->body('Selected Business Manager does not have a Facebook ID configured.')
                    ->danger()
                    ->send();

                return;
            }

            // First, discover ad accounts
            $discoveryResult = $facebookService->getAllAdAccountsFromBusinessManager($businessManager->facebook_bm_id);

            if (! $discoveryResult['success']) {
                Notification::make()
                    ->title('Discovery Failed')
                    ->body('Failed to discover ad accounts: '.$discoveryResult['message'])
                    ->danger()
                    ->send();

                return;
            }

            $totalDiscovered = $discoveryResult['total_accounts'];

            if ($totalDiscovered === 0) {
                Notification::make()
                    ->title('No Ad Accounts Found')
                    ->body("No ad accounts found in Business Manager: {$businessManager->name}")
                    ->warning()
                    ->send();

                return;
            }

            // If sync is enabled, sync to database
            if ($data['sync_to_database']) {
                $syncResult = $facebookService->discoverAndSyncAdAccounts(
                    $businessManager->facebook_bm_id,
                    $businessManager->id
                );

                if ($syncResult['success']) {
                    $newAccounts = $syncResult['new_accounts_created'];
                    $updatedAccounts = $syncResult['existing_accounts_updated'];

                    $message = "Discovered {$totalDiscovered} ad accounts from {$businessManager->name}. ";
                    if ($newAccounts > 0) {
                        $message .= "Created {$newAccounts} new accounts. ";
                    }
                    if ($updatedAccounts > 0) {
                        $message .= "Updated {$updatedAccounts} existing accounts.";
                    }

                    Notification::make()
                        ->title('Discovery & Sync Completed')
                        ->body($message)
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Sync Failed')
                        ->body('Discovered '.$totalDiscovered.' accounts, but failed to sync: '.$syncResult['message'])
                        ->warning()
                        ->send();
                }
            } else {
                // Just discovery, no sync
                Notification::make()
                    ->title('Discovery Completed')
                    ->body("Discovered {$totalDiscovered} ad accounts from {$businessManager->name}. Sync was not enabled.")
                    ->info()
                    ->send();
            }

        } catch (Exception $e) {
            Log::error('Failed to discover Facebook ad accounts: '.$e->getMessage(), [
                'business_manager_id' => $data['business_manager_id'] ?? null,
                'data' => $data,
            ]);

            Notification::make()
                ->title('Discovery Failed')
                ->body('An error occurred during discovery: '.$e->getMessage())
                ->danger()
                ->send();
        }
    }
}




