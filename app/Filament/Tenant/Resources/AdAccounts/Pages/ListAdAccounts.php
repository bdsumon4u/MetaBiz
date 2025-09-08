<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Pages;

use App\Filament\Tenant\Resources\AdAccounts\AdAccountResource;
use Filament\Actions\Action;
// use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;

final class ListAdAccounts extends ListRecords
{
    protected static string $resource = AdAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import from Meta')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('info')
                ->url(AdAccountResource::getUrl('import')),
            Action::make('importFromMeta')
                ->label('Import from Meta')
                ->icon('heroicon-o-magnifying-glass')
                ->color('success')
                ->modalHeading('Import Ad Accounts from Meta')
                ->modalSubmitActionLabel('Import Selected')
                ->action(function (array $data): void {
                    $businessManagerId = $data['business_manager_id'] ?? null;
                    if (blank($businessManagerId)) {
                        Notification::make()->title('Select a Business Manager')->warning()->send();

                        return;
                    }

                    $businessManager = \App\Models\BusinessManager::query()->find($businessManagerId);
                    if (! $businessManager) {
                        Notification::make()->title('Invalid Business Manager')->danger()->send();

                        return;
                    }

                    $availableMap = $data['available_ad_account_map'] ?? [];
                    if ($availableMap === []) {
                        Notification::make()->title('No new ad accounts')->info()->send();

                        return;
                    }

                    // Import selected accounts
                    $selected = $data['selected_ad_accounts'] ?? [];
                    $selected = collect($selected);
                    if ($selected->isEmpty()) {
                        Notification::make()->title('No ad accounts selected')->warning()->send();

                        return;
                    }

                    $imported = 0;
                    $facebookService = new \App\Services\FacebookMarketingService();
                    foreach ($selected as $actId) {
                        $account = $availableMap[$actId] ?? null;
                        if (! $account) {
                            continue;
                        }

                        $comprehensive = $facebookService->getComprehensiveAdAccountData(
                            $account['facebook_ad_account_id'],
                            $businessManager->access_token
                        );

                        \App\Models\AdAccount::query()->create([
                            'tenant_id' => \Filament\Facades\Filament::getTenant()?->getKey(),
                            'business_manager_id' => $businessManager->id,
                            'name' => $comprehensive['name'] ?? $account['name'],
                            'act_id' => $comprehensive['act_id'] ?? $account['act_id'],
                            'status' => $comprehensive['status'] ?? $account['status'],
                            'currency' => $comprehensive['currency'] ?? $account['currency'],
                            'balance' => $comprehensive['balance'] ?? $account['balance'] ?? 0,
                            'daily_budget' => $comprehensive['daily_budget'] ?? null,
                            'lifetime_budget' => $comprehensive['lifetime_budget'] ?? null,
                            'spent_today' => $comprehensive['spent_today'] ?? null,
                            'spent_yesterday' => $comprehensive['spent_yesterday'] ?? null,
                            'spent_this_month' => $comprehensive['spent_this_month'] ?? null,
                            'spent_last_month' => $comprehensive['spent_last_month'] ?? null,
                            'payment_method' => $comprehensive['payment_method'] ?? null,
                            'card_last_four' => $comprehensive['card_last_four'] ?? null,
                            'card_brand' => $comprehensive['card_brand'] ?? null,
                            'card_expiry' => $comprehensive['card_expiry'] ?? null,
                            'billing_address_country' => $comprehensive['billing_address_country'] ?? null,
                            'spend_cap' => $comprehensive['spend_cap'] ?? null,
                            'daily_spend_limit' => $comprehensive['daily_spend_limit'] ?? null,
                            'lifetime_spend_limit' => $comprehensive['lifetime_spend_limit'] ?? null,
                            'impressions_today' => $comprehensive['impressions_today'] ?? null,
                            'clicks_today' => $comprehensive['clicks_today'] ?? null,
                            'conversions_today' => $comprehensive['conversions_today'] ?? null,
                            'ctr_today' => $comprehensive['ctr_today'] ?? null,
                            'cpc_today' => $comprehensive['cpc_today'] ?? null,
                            'timezone' => $comprehensive['timezone'] ?? $account['timezone'] ?? null,
                            'account_type' => $comprehensive['account_type'] ?? 'business',
                            'description' => $comprehensive['description'] ?? null,
                            'disable_reason' => $comprehensive['disable_reason'] ?? null,
                            'synced_at' => now(),
                            'last_sync_at' => $comprehensive['last_sync_at'] ?? now(),
                        ]);

                        $imported++;
                    }

                    Notification::make()
                        ->title('Import completed')
                        ->body("Imported {$imported} ad account(s).")
                        ->success()
                        ->send();
                })
                ->schema(fn () => [
                    Section::make('Select Source')->components([
                        Hidden::make('available_ad_account_map'),
                        Hidden::make('available_ad_account_options'),
                        Hidden::make('loading')->default(false),
                        Select::make('business_manager_id')
                            ->label('Business Manager')
                            ->options(fn () => \App\Models\BusinessManager::query()->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('loading', true);
                                if (blank($state)) {
                                    $set('available_ad_account_map', []);
                                    $set('available_ad_account_options', []);
                                    $set('loading', false);

                                    return;
                                }
                                $bm = \App\Models\BusinessManager::find($state);
                                if (! $bm) {
                                    $set('available_ad_account_map', []);
                                    $set('available_ad_account_options', []);
                                    $set('loading', false);

                                    return;
                                }
                                $service = new \App\Services\FacebookMarketingService();
                                $all = $service->getBusinessManagerAdAccounts($bm->bm_id, $bm->access_token);
                                $existing = \App\Models\AdAccount::query()->where('business_manager_id', $bm->id)->pluck('act_id')->toArray();
                                $available = $all->filter(fn (array $a) => ! in_array($a['act_id'], $existing));
                                $map = [];
                                $options = [];
                                foreach ($available as $a) {
                                    $map[$a['act_id']] = $a;
                                    $options[$a['act_id']] = sprintf('%s (%s) - %s %s - %s', $a['name'], $a['act_id'], number_format($a['balance'], 2), $a['currency'], is_string($a['status']) ? $a['status'] : ($a['status']->getLabel() ?? ''));
                                }
                                $set('available_ad_account_map', $map);
                                $set('available_ad_account_options', $options);
                                $set('loading', false);
                            })
                            ->helperText(fn (callable $get) => (bool) ($get('loading') ?? false) ? 'Loading available ad accounts from Meta...' : ''),
                        // Loading text is shown below instead of the accounts section
                    ]),
                    View::make(view: 'filament.partials.inline-loading'),
                    Section::make('Select Ad Accounts')->components([
                        TextEntry::make('no_accounts_message')
                            ->hiddenLabel()
                            ->state('No new ad accounts available to import for this Business Manager.')
                            ->visible(fn (callable $get) => ! (bool) ($get('loading') ?? false) && empty($get('available_ad_account_options') ?? [])),
                        CheckboxList::make('selected_ad_accounts')
                            ->hiddenLabel()
                            ->options(fn (callable $get) => $get('available_ad_account_options') ?? [])
                            ->columns(1)
                            ->bulkToggleable()
                            ->searchable()
                            ->disabled(fn (callable $get) => empty($get('available_ad_account_options') ?? []))
                            ->hidden(fn (callable $get) => ! (bool) ($get('loading') ?? false) && empty($get('available_ad_account_options') ?? [])),
                    ])
                        ->visible(fn (callable $get) => ! (bool) ($get('loading') ?? false)),
                ]),
        ];
    }
}
