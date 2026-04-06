<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Pages;

use App\Filament\Tenant\Resources\BusinessManagers\BusinessManagerResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class FacebookOAuthRedirect extends Page
{
    protected static string $resource = BusinessManagerResource::class;

    public function mount(): RedirectResponse
    {
        $appId = (string) config('services.facebook.app_id');
        $redirectUri = route('facebook.oauth.callback');

        if ($appId === '') {
            return redirect()->route(ListBusinessManagers::getUrl())
                ->with('facebook_oauth_error', 'Facebook App ID is not configured.');
        }

        $state = Str::random(40);
        request()->session()->put('facebook_oauth_state', $state);
        Cache::put($this->cacheKeyForState($state), [
            'panel_id' => Filament::getCurrentPanel()->getId(),
            'tenant_id' => Filament::getTenant()->getKey(),
        ], now()->addMinutes(10));

        $scopes = array_values(array_filter(array_map(
            static fn (mixed $scope): string => mb_trim((string) $scope),
            (array) config('services.facebook.oauth_scopes', ['business_management', 'ads_management'])
        )));

        $query = http_build_query([
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'scope' => implode(',', $scopes),
            'response_type' => 'code',
            'state' => $state,
        ]);

        return redirect()->away("https://www.facebook.com/v21.0/dialog/oauth?{$query}");
    }

    private function cacheKeyForState(string $state): string
    {
        return 'facebook_oauth_state:'.$state;
    }
}
