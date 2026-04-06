<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Pages;

use App\Filament\Tenant\Resources\BusinessManagers\BusinessManagerResource;
use App\Filament\Tenant\Resources\BusinessManagers\Schemas\BusinessManagerForm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class ListBusinessManagers extends ListRecords
{
    protected static string $resource = BusinessManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->slideOver()
                ->steps([
                    BusinessManagerForm::accessTab(),
                    BusinessManagerForm::detailsTab(),
                    BusinessManagerForm::importTab(),
                ])
                ->action(function (array $data): void {
                    DB::transaction(function () use ($data): void {
                        $businessManager = self::getResource()::getModel()::create([
                            'bm_id' => $data['bm_id'],
                            'name' => $data['name'],
                            'access_token' => $data['access_token'],
                            'ad_account_prefix' => $data['ad_account_prefix'],
                            'description' => $data['description'],
                        ]);

                        foreach ($data['selected_ad_accounts'] ?? [] as $actId) {
                            $account = $data['available_ad_accounts'][$actId];
                            $businessManager->adAccounts()->create(Arr::except($account, [
                                'id',
                                'created_time',
                                'amount_spent',
                                'business_id',
                                'synced_at',
                            ]));
                        }
                    });
                }),
            Action::make('connect_facebook_oauth')
                ->label('Connect Facebook (OAuth)')
                ->icon(Heroicon::OutlinedLink)
                ->url(FacebookOAuthRedirect::getUrl())
                ->openUrlInNewTab(),
        ];
    }
}
