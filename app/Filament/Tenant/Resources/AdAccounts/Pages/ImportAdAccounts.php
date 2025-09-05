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
                    ->afterStateUpdated(fn () => $this->loadAdAccounts()),

                Section::make('Available Ad Accounts')
                    ->description(function (): string {
                        if (! $this->availableAdAccounts instanceof Collection) {
                            return 'Select a business manager above to view available ad accounts.';
                        }

                        if ($this->availableAdAccounts->isEmpty()) {
                            return 'No new ad accounts found. All ad accounts from this business manager have already been imported.';
                        }

                        $accounts = $this->availableAdAccounts->map(function (array $account): string {
                            $status = $account['status']->getLabel();

                            return "• {$account['name']} ({$account['act_id']}) - ".number_format($account['balance'], 2)." {$account['currency']} - Status: {$status}";
                        })->implode("\n");

                        return "Found {$this->availableAdAccounts->count()} available ad account(s):\n\n{$accounts}";
                    })
                    ->schema([])
                    ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection),

                CheckboxList::make('selected_ad_accounts')
                    ->label('Select Ad Accounts to Import')
                    ->options(function () {
                        if (! $this->availableAdAccounts instanceof Collection) {
                            return [];
                        }

                        return $this->availableAdAccounts->mapWithKeys(fn (array $account) => [
                            $account['act_id'] => sprintf(
                                '%s (%s) - %s %s',
                                $account['name'],
                                $account['act_id'],
                                number_format($account['balance'], 2),
                                $account['currency']
                            ),
                        ])->toArray();
                    })
                    ->descriptions(function () {
                        if (! $this->availableAdAccounts instanceof Collection) {
                            return [];
                        }

                        return $this->availableAdAccounts->mapWithKeys(function (array $account) {
                            $status = $account['status']->getLabel();
                            $timezone = $account['timezone'] ?? 'N/A';

                            return [
                                $account['act_id'] => "Status: {$status} | Timezone: {$timezone}",
                            ];
                        })->toArray();
                    })
                    ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection && $this->availableAdAccounts->isNotEmpty())
                    ->required()
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function loadAdAccounts(): void
    {
        if (blank($this->data['business_manager_id'])) {
            $this->availableAdAccounts = null;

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
        }
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import Selected Ad Accounts')
                ->color('success')
                ->icon('heroicon-o-cloud-arrow-down')
                ->visible(fn (): bool => $this->availableAdAccounts instanceof Collection && $this->availableAdAccounts->isNotEmpty())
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

            foreach ($selectedActIds as $actId) {
                $accountData = $this->availableAdAccounts->firstWhere('act_id', $actId);

                if ($accountData) {
                    AdAccount::query()->create([
                        'tenant_id' => Filament::getTenant()?->getKey(),
                        'business_manager_id' => $businessManager->id,
                        'name' => $accountData['name'],
                        'act_id' => $accountData['act_id'],
                        'status' => $accountData['status'],
                        'currency' => $accountData['currency'],
                        'balance' => (int) ($accountData['balance'] * 100), // Convert to cents
                        'synced_at' => now(),
                    ]);

                    $importedCount++;
                }
            }

            Notification::make()
                ->title('Ad accounts imported successfully')
                ->body("Successfully imported {$importedCount} ad account(s).")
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
