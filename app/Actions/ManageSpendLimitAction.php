<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AdAccount;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

final class ManageSpendLimitAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Manage Spend Limit')
            ->icon('heroicon-o-currency-dollar')
            ->color('warning')
            ->modalHeading('Manage Ad Account Spend Limit')
            ->modalDescription('Set or update the spend limit for this Facebook Ad Account')
            ->form([
                TextInput::make('current_spend_limit')
                    ->label('Current Spend Limit')
                    ->disabled()
                    ->placeholder('Loading...')
                    ->helperText('Current spend limit set on Facebook'),
                TextInput::make('current_balance')
                    ->label('Current Balance')
                    ->disabled()
                    ->placeholder('Loading...')
                    ->helperText('Current account balance'),
                TextInput::make('currency')
                    ->label('Currency')
                    ->disabled()
                    ->placeholder('Loading...'),

                Toggle::make('has_spend_limit')
                    ->label('Set Spend Limit')
                    ->default(true)
                    ->reactive()
                    ->helperText('Enable to set a spend limit, disable to remove limit'),

                TextInput::make('new_spend_limit')
                    ->label('New Spend Limit')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(1000000)
                    ->step(0.01)
                    ->placeholder('1000.00')
                    ->helperText('Maximum amount this account can spend')
                    ->visible(fn ($get) => $get('has_spend_limit'))
                    ->required(fn ($get) => $get('has_spend_limit')),

                Select::make('currency')
                    ->label('Currency')
                    ->options([
                        'USD' => 'USD - US Dollar',
                        'EUR' => 'EUR - Euro',
                        'GBP' => 'GBP - British Pound',
                        'CAD' => 'CAD - Canadian Dollar',
                        'AUD' => 'AUD - Australian Dollar',
                    ])
                    ->default('USD')
                    ->required()
                    ->helperText('Currency for the spend limit'),
            ])
            ->action(function (array $data, AdAccount $record): void {
                $this->handleSpendLimitUpdate($data, $record);
            })
            ->beforeFormFilled(function (AdAccount $record) {
                // Pre-fill current values
                $this->prefillCurrentValues($record);
            });
    }

    public static function getDefaultName(): string
    {
        return 'manage_spend_limit';
    }

    private function prefillCurrentValues(AdAccount $record): void
    {
        try {
            $facebookService = new FacebookMarketingService();
            $spendLimitInfo = $facebookService->getSpendLimit($record->facebook_ad_account_id);

            if ($spendLimitInfo['success']) {
                $this->formData([
                    'current_spend_limit' => $spendLimitInfo['spend_limit'] ?
                        number_format($spendLimitInfo['spend_limit'], 2).' '.$spendLimitInfo['currency'] :
                        'No Limit (Unlimited)',
                    'current_balance' => number_format($spendLimitInfo['balance'], 2).' '.$spendLimitInfo['currency'],
                    'currency' => $spendLimitInfo['currency'],
                    'new_spend_limit' => $spendLimitInfo['spend_limit'] ?? 1000.00,
                    'has_spend_limit' => ! $spendLimitInfo['is_unlimited'],
                ]);
            } else {
                $this->formData([
                    'current_spend_limit' => 'Error loading data',
                    'current_balance' => 'Error loading data',
                    'currency' => 'USD',
                ]);
            }
        } catch (Exception $e) {
            Log::error('Failed to prefill spend limit form: '.$e->getMessage());
            $this->formData([
                'current_spend_limit' => 'Error loading data',
                'current_balance' => 'Error loading data',
                'currency' => 'USD',
            ]);
        }
    }

    private function handleSpendLimitUpdate(array $data, AdAccount $record): void
    {
        try {
            $facebookService = new FacebookMarketingService();

            if (! $data['has_spend_limit']) {
                // Remove spend limit (set to unlimited)
                $result = $facebookService->removeSpendLimit($record->facebook_ad_account_id);

                if ($result['success']) {
                    // Update local database
                    $record->update(['spend_limit' => null]);

                    Notification::make()
                        ->title('Spend Limit Removed')
                        ->body("Spend limit removed successfully for {$record->name}. Account is now unlimited.")
                        ->success()
                        ->send();
                } else {
                    throw new Exception($result['message']);
                }
            } else {
                // Set new spend limit
                $newLimit = (float) $data['new_spend_limit'];
                $currency = $data['currency'];

                // Validate the spend limit
                $validation = $facebookService->validateSpendLimit($newLimit, $currency);
                if (! $validation['valid']) {
                    throw new Exception(implode(', ', $validation['errors']));
                }

                // Set the spend limit on Facebook
                $result = $facebookService->setSpendLimit(
                    $record->facebook_ad_account_id,
                    $newLimit,
                    $currency
                );

                if ($result['success']) {
                    // Update local database
                    $record->update([
                        'spend_limit' => $newLimit,
                        'currency' => $currency,
                    ]);

                    Notification::make()
                        ->title('Spend Limit Updated')
                        ->body("Spend limit updated to {$currency} ".number_format($newLimit, 2)." for {$record->name}")
                        ->success()
                        ->send();
                } else {
                    throw new Exception($result['message']);
                }
            }

        } catch (Exception $e) {
            Log::error("Failed to update spend limit for ad account {$record->id}: ".$e->getMessage());

            Notification::make()
                ->title('Error Updating Spend Limit')
                ->body('Failed to update spend limit: '.$e->getMessage())
                ->danger()
                ->send();
        }
    }
}
