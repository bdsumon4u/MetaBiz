<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Pages;

use App\Filament\Tenant\Resources\AdAccounts\AdAccountResource;
use App\Models\AdAccount;
use App\Models\BusinessManager;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

final class ImportAdAccounts extends Page implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    public ?Collection $availableAdAccounts = null;

    public bool $isLoadingAdAccounts = false;

    public bool $selectAll = false;

    protected static string $resource = AdAccountResource::class;

    protected static ?string $title = 'Import Ad Accounts';

    protected static ?string $navigationLabel = 'Import Ad Accounts';

    public function getView(): string
    {
        return 'filament.tenant.resources.ad-accounts.pages.import-ad-accounts';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('business_manager_id')
                    ->label('Business Manager')
                    ->placeholder('Select a business manager to view available ad accounts')
                    ->options(
                        BusinessManager::query()->where('tenant_id', Filament::getTenant()?->getKey())
                            ->pluck('name', 'id')
                    )
                    ->required()
                    ->live()
                    // ->searchable()
                    ->disabled(fn (): bool => $this->isLoadingAdAccounts)
                    ->afterStateUpdated(function (): void {
                        $this->isLoadingAdAccounts = true;
                        $this->loadAdAccounts();
                    }),

                Section::make('Loading Status')
                    ->description(function (): string {
                        if ($this->isLoadingAdAccounts) {
                            return 'Loading available ad accounts from Facebook...';
                        }

                        if (! $this->availableAdAccounts instanceof Collection) {
                            return 'Select a business manager above to view available ad accounts.';
                        }

                        if ($this->availableAdAccounts->isEmpty()) {
                            return 'No new ad accounts found. All ad accounts from this business manager have already been imported.';
                        }

                        return "Found {$this->availableAdAccounts->count()} available ad account(s) ready for import.";
                    }),

                \Filament\Forms\Components\Checkbox::make('select_all')
                    ->label('Select All Ad Accounts')
                    ->live()
                    ->afterStateUpdated(function (bool $state): void {
                        if ($state) {
                            $this->selectAllAdAccounts();
                        } else {
                            $this->deselectAllAdAccounts();
                        }
                    })
                    ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection && $this->availableAdAccounts->isNotEmpty() && ! $this->isLoadingAdAccounts),

                CheckboxList::make('selected_ad_accounts')
                    ->label('Select Ad Accounts to Import')
                    ->options(function () {
                        if (! $this->availableAdAccounts instanceof Collection) {
                            return [];
                        }

                        return $this->availableAdAccounts->mapWithKeys(fn (array $account): array => [
                            $account['act_id'] => sprintf(
                                '%s (%s) - %s %s - %s',
                                $account['name'],
                                $account['act_id'],
                                number_format($account['balance'], 2),
                                $account['currency'],
                                $account['status']->getLabel()
                            ),
                        ])->toArray();
                    })
                    ->descriptions(function () {
                        if (! $this->availableAdAccounts instanceof Collection) {
                            return [];
                        }

                        return $this->availableAdAccounts->mapWithKeys(function (array $account): array {
                            $status = $account['status']->getLabel();
                            $timezone = $account['timezone'] ?? 'N/A';
                            $balance = number_format($account['balance'], 2);

                            return [
                                $account['act_id'] => "Status: {$status} | Balance: {$balance} {$account['currency']} | Timezone: {$timezone}",
                            ];
                        })->toArray();
                    })
                    ->live()
                    ->afterStateUpdated(function (): void {
                        $this->updateSelectAllState();
                    })
                    ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection && $this->availableAdAccounts->isNotEmpty())
                    ->disabled(fn (): bool => $this->isLoadingAdAccounts)
                    ->searchable()
                    ->searchPrompt('Search ad accounts...')
                    ->required()
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function loadAdAccounts(): void
    {
        if (blank($this->data['business_manager_id'])) {
            $this->availableAdAccounts = null;
            $this->isLoadingAdAccounts = false;

            return;
        }

        try {
            $businessManager = BusinessManager::query()->findOrFail($this->data['business_manager_id']);
            $facebookService = new FacebookMarketingService();

            // Get ad accounts from Facebook API
            $allAdAccounts = $facebookService->getBusinessManagerAdAccounts(
                $businessManager->bm_id,
                $businessManager->access_token
            );

            // Filter out already imported ad accounts
            $existingActIds = AdAccount::query()->where('business_manager_id', $businessManager->id)
                ->pluck('act_id')
                ->toArray();

            $this->availableAdAccounts = $allAdAccounts->filter(fn (array $account): bool => ! in_array($account['act_id'], $existingActIds));

            if ($this->availableAdAccounts->isEmpty()) {
                Notification::make()
                    ->title('No new ad accounts found')
                    ->body('All ad accounts from this business manager have already been imported.')
                    ->info()
                    ->send();
            }
        } catch (Exception $e) {
            Notification::make()
                ->title('Error loading ad accounts')
                ->body('Failed to load ad accounts: '.$e->getMessage())
                ->danger()
                ->send();

            $this->availableAdAccounts = collect();
        } finally {
            $this->isLoadingAdAccounts = false;
            $this->selectAll = false;
        }
    }

    public function selectAllAdAccounts(): void
    {
        if (! $this->availableAdAccounts instanceof Collection) {
            return;
        }

        $this->data['selected_ad_accounts'] = $this->availableAdAccounts->pluck('act_id')->toArray();
        $this->selectAll = true;
    }

    public function deselectAllAdAccounts(): void
    {
        $this->data['selected_ad_accounts'] = [];
        $this->selectAll = false;
    }

    public function updateSelectAllState(): void
    {
        if (! $this->availableAdAccounts instanceof Collection) {
            $this->selectAll = false;

            return;
        }

        $selectedCount = count($this->data['selected_ad_accounts'] ?? []);
        $totalCount = $this->availableAdAccounts->count();

        $this->selectAll = $selectedCount === $totalCount && $totalCount > 0;
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import Selected Ad Accounts')
                ->color('success')
                ->icon('heroicon-o-cloud-arrow-down')
                ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection && $this->availableAdAccounts->isNotEmpty())
                ->disabled(fn (): bool => $this->isLoadingAdAccounts)
                ->action(function (): void {
                    $this->importSelectedAdAccounts();
                })
                ->requiresConfirmation()
                ->modalHeading('Import Ad Accounts')
                ->modalDescription('Are you sure you want to import the selected ad accounts? This action cannot be undone.')
                ->modalSubmitActionLabel('Import'),
        ];
    }

    private function importSelectedAdAccounts(): void
    {
        if (blank($this->data['selected_ad_accounts'])) {
            Notification::make()
                ->title('No ad accounts selected')
                ->body('Please select at least one ad account to import.')
                ->warning()
                ->send();

            return;
        }

        try {
            $businessManager = BusinessManager::query()->findOrFail($this->data['business_manager_id']);
            $selectedActIds = $this->data['selected_ad_accounts'];
            $importedCount = 0;
            $facebookService = new FacebookMarketingService();

            foreach ($selectedActIds as $actId) {
                $accountData = $this->availableAdAccounts->firstWhere('act_id', $actId);

                if ($accountData) {
                    // Get comprehensive data for each selected account
                    $comprehensiveData = $facebookService->getComprehensiveAdAccountData(
                        $accountData['facebook_ad_account_id'],
                        $businessManager->access_token
                    );

                    AdAccount::query()->create([
                        'tenant_id' => Filament::getTenant()?->getKey(),
                        'business_manager_id' => $businessManager->id,
                        'name' => $comprehensiveData['name'],
                        'act_id' => $comprehensiveData['act_id'],
                        'status' => $comprehensiveData['status'],
                        'currency' => $comprehensiveData['currency'],
                        'balance' => $comprehensiveData['balance'],
                        'daily_budget' => $comprehensiveData['daily_budget'],
                        'lifetime_budget' => $comprehensiveData['lifetime_budget'],
                        'spent_today' => $comprehensiveData['spent_today'],
                        'spent_yesterday' => $comprehensiveData['spent_yesterday'],
                        'spent_this_month' => $comprehensiveData['spent_this_month'],
                        'spent_last_month' => $comprehensiveData['spent_last_month'],
                        'payment_method' => $comprehensiveData['payment_method'],
                        'card_last_four' => $comprehensiveData['card_last_four'],
                        'card_brand' => $comprehensiveData['card_brand'],
                        'card_expiry' => $comprehensiveData['card_expiry'],
                        'billing_address_country' => $comprehensiveData['billing_address_country'],
                        'spend_cap' => $comprehensiveData['spend_cap'],
                        'daily_spend_limit' => $comprehensiveData['daily_spend_limit'],
                        'lifetime_spend_limit' => $comprehensiveData['lifetime_spend_limit'],
                        'impressions_today' => $comprehensiveData['impressions_today'],
                        'clicks_today' => $comprehensiveData['clicks_today'],
                        'conversions_today' => $comprehensiveData['conversions_today'],
                        'ctr_today' => $comprehensiveData['ctr_today'],
                        'cpc_today' => $comprehensiveData['cpc_today'],
                        'timezone' => $comprehensiveData['timezone'],
                        'account_type' => $comprehensiveData['account_type'],
                        'description' => $comprehensiveData['description'],
                        'disable_reason' => $comprehensiveData['disable_reason'],
                        'synced_at' => now(),
                        'last_sync_at' => $comprehensiveData['last_sync_at'],
                    ]);

                    $importedCount++;
                }
            }

            Notification::make()
                ->title('Ad accounts imported successfully')
                ->body("Successfully imported {$importedCount} ad account(s) with comprehensive data including budgets, spending, and performance metrics.")
                ->success()
                ->send();

            // Redirect to the ad accounts list
            $this->redirect(AdAccountResource::getUrl('index'));
        } catch (Exception $e) {
            Notification::make()
                ->title('Import failed')
                ->body('Failed to import ad accounts: '.$e->getMessage())
                ->danger()
                ->send();
        }
    }
}
