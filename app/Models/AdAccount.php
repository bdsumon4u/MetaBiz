<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdAccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

final class AdAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'business_manager_id',
        'name',
        'act_id',
        'status',
        'currency',
        'balance',
        'daily_budget',
        'lifetime_budget',
        'spent_today',
        'spent_yesterday',
        'spent_this_month',
        'spent_last_month',
        'payment_method',
        'card_last_four',
        'card_brand',
        'card_expiry',
        'billing_address_country',
        'spend_cap',
        'daily_spend_limit',
        'lifetime_spend_limit',
        'impressions_today',
        'clicks_today',
        'conversions_today',
        'ctr_today',
        'cpc_today',
        'timezone',
        'account_type',
        'description',
        'disable_reason',
        'synced_at',
    ];

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<BusinessManager, $this>
     */
    public function businessManager(): BelongsTo
    {
        return $this->belongsTo(BusinessManager::class);
    }

    public function linkToFacebook(): HtmlString
    {
        return new HtmlString(
            Blade::render('
                <a class="hover:underline flex items-center gap-1" href="https://business.facebook.com/adsmanager/manage/accounts?act='.$this->act_id.'" target="_blank" rel="noopener noreferrer">
                    '.$this->act_id.'<x-heroicon-s-arrow-top-right-on-square class="h-4 w-4 text-blue-600" />
                </a>
            ')
        );
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'daily_budget' => 'integer',
            'lifetime_budget' => 'integer',
            'spent_today' => 'integer',
            'spent_yesterday' => 'integer',
            'spent_this_month' => 'integer',
            'spent_last_month' => 'integer',
            'spend_cap' => 'integer',
            'daily_spend_limit' => 'integer',
            'lifetime_spend_limit' => 'integer',
            'impressions_today' => 'integer',
            'clicks_today' => 'integer',
            'conversions_today' => 'integer',
            'ctr_today' => 'decimal:2',
            'cpc_today' => 'decimal:2',
            'card_expiry' => 'date',
            'disable_reason' => 'array',
            'synced_at' => 'datetime',
            'status' => AdAccountStatus::class,
        ];
    }
}
