<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AdAccount;
use App\Models\BusinessManager;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

final class ConnectFacebookAdAccountAction
{
    public function __construct(
        private FacebookMarketingService $facebookService
    ) {}

    public function handle(array $data): void
    {
        try {
            $adAccountId = $data['facebook_ad_account_id'];
            $businessManagerId = $data['business_manager_id'] ?? null;
            $customName = $data['custom_name'] ?? null;
            $description = $data['description'] ?? null;

            // Check if account already exists
            $existingAccount = AdAccount::where('facebook_ad_account_id', $adAccountId)->first();
            if ($existingAccount) {
                Notification::make()
                    ->title('Ad Account Already Connected')
                    ->body("Ad Account {$adAccountId} is already connected to the CRM.")
                    ->warning()
                    ->send();

                return;
            }

            // Test API connection first
            if (! $this->facebookService->testConnection($adAccountId)) {
                Notification::make()
                    ->title('Facebook API Connection Failed')
                    ->body('Failed to connect to Facebook API. Please check your credentials.')
                    ->danger()
                    ->send();

                return;
            }

            // Get account details from Facebook
            $accountDetails = $this->facebookService->getAdAccountDetails($adAccountId);

            // Find or create Business Manager
            $businessManager = null;
            if ($businessManagerId) {
                $businessManager = BusinessManager::find($businessManagerId);
            } else {
                // Create a default business manager if none specified
                $businessManager = BusinessManager::firstOrCreate(
                    ['facebook_bm_id' => 'default'],
                    [
                        'name' => 'Default Business Manager',
                        'access_token' => config('services.facebook.access_token'),
                        'description' => 'Default business manager for connected ad accounts',
                        'status' => 'active',
                        'total_balance' => 0,
                        'currency' => $accountDetails['currency'],
                    ]
                );
            }

            // Create the Ad Account
            $adAccount = AdAccount::create([
                'business_manager_id' => $businessManager->id,
                'client_id' => $data['client_id'] ?? null,
                'name' => $customName ?: $accountDetails['name'],
                'facebook_ad_account_id' => $accountDetails['facebook_ad_account_id'],
                'account_type' => $accountDetails['account_type'],
                'status' => $accountDetails['status'],
                'balance' => $accountDetails['balance'],
                'spend_limit' => $accountDetails['spend_limit'],
                'currency' => $accountDetails['currency'],
                'timezone' => $accountDetails['timezone'],
                'description' => $description ?: 'Connected via Facebook Marketing API on '.now()->format('Y-m-d H:i:s'),
                'last_sync_at' => now(),
            ]);

            // Update business manager total balance
            $businessManager->update([
                'total_balance' => $businessManager->adAccounts()->sum('balance'),
                'last_sync_at' => now(),
            ]);

            Notification::make()
                ->title('Ad Account Connected Successfully')
                ->body("Successfully connected Facebook Ad Account: {$adAccount->name}")
                ->success()
                ->send();

        } catch (Exception $e) {
            Log::error('Failed to connect Facebook Ad Account: '.$e->getMessage(), [
                'data' => $data,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            Notification::make()
                ->title('Connection Failed')
                ->body('Failed to connect Ad Account: '.$e->getMessage())
                ->danger()
                ->send();
        }
    }
}
