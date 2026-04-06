<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

final class BusinessManager extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'client_id',
        'bm_id',
        'access_token',
        'ad_account_prefix',
        'name',
        'description',
        'status',
        'currency',
        'balance',
        'synced_at',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'balance' => 'integer',
        'synced_at' => 'datetime',
    ];

    protected $hidden = [
        'access_token',
    ];

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<AdAccount, $this>
     */
    public function adAccounts(): HasMany
    {
        return $this->hasMany(AdAccount::class);
    }

    public function linkToFacebook(): HtmlString
    {
        return new HtmlString(
            Blade::render('
                <a class="hover:underline flex items-center gap-1" href="https://business.facebook.com/settings/business/'.$this->bm_id.'?business_id='.$this->bm_id.'" target="_blank" rel="noopener noreferrer">
                    '.$this->bm_id.'<x-heroicon-s-arrow-top-right-on-square class="h-4 w-4 text-blue-600" />
                </a>
            ')
        );
    }
}
