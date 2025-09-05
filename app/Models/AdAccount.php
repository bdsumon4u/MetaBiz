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

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'synced_at' => 'datetime',
            'status' => AdAccountStatus::class,
        ];
    }
}
