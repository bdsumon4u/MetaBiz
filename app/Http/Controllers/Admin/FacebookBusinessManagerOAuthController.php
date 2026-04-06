<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Filament\Tenant\Resources\BusinessManagers\Pages\ListBusinessManagers;
use App\Models\BusinessManager;
use App\Models\Tenant;
use App\Services\FacebookMarketingService;
use Exception;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class FacebookBusinessManagerOAuthController
{
    public function redirect(Request $request): RedirectResponse
    {
        dd(Filament::getTenant());
        $appId = (string) config('services.facebook.app_id');
        $redirectUri = route('facebook.oauth.callback');

        if ($appId === '') {
            return redirect()->route(ListBusinessManagers::getUrl())
                ->with('facebook_oauth_error', 'Facebook App ID is not configured.');
        }

        $state = Str::random(40);
        $request->session()->put('facebook_oauth_state', $state);
        Cache::put($this->cacheKeyForState($state), true, now()->addMinutes(10));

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

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('facebook_oauth_state', '');
        $providedState = (string) $request->query('state', '');
        $hasValidSessionState = $expectedState !== '' && hash_equals($expectedState, $providedState);
        $cachedState = $this->consumeCachedOAuthState($providedState);

        if (! $hasValidSessionState && ! $cachedState) {
            return redirect()->route('facebook.oauth.error')
                ->with('facebook_oauth_error', 'Invalid OAuth state. Please try connecting again.');
        }

        $tenant = Tenant::find($cachedState['tenant_id'] ?? null);
        Filament::setCurrentPanel($cachedState['panel_id'] ?? null);
        Filament::setTenant($tenant);
        $returnUrl = ListBusinessManagers::getUrl(tenant: $tenant);

        $code = (string) $request->query('code', '');
        if ($code === '') {
            $oauthError = (string) $request->query('error_description', 'Facebook OAuth authorization was not completed.');

            return redirect($returnUrl)->with('facebook_oauth_error', $oauthError);
        }

        try {
            $accessToken = $this->exchangeAuthorizationCodeForAccessToken($code);
            $result = FacebookMarketingService::create($accessToken)->getAllBusinessManagers();

            if (($result['success'] ?? false) !== true) {
                $baseMessage = $result['message'] ?? 'Failed to retrieve business managers from Facebook.';
                $permissionMessage = $result['permission_message'] ?? null;
                $permissionSolution = $result['permission_solution'] ?? null;

                $composedMessage = $baseMessage;

                if (is_string($permissionMessage) && $permissionMessage !== '') {
                    $composedMessage .= ' '.$permissionMessage;
                }

                if (is_string($permissionSolution) && $permissionSolution !== '') {
                    $composedMessage .= ' '.$permissionSolution;
                }

                throw new Exception($composedMessage);
            }

            $importedCount = 0;

            foreach ($result['businesses'] ?? [] as $business) {
                $bmId = (string) ($business['bm_id'] ?? '');
                if ($bmId === '') {
                    continue;
                }

                BusinessManager::query()->updateOrCreate(
                    ['bm_id' => $bmId],
                    [
                        'tenant_id' => $cachedState['tenant_id'] ?? null,
                        'name' => (string) ($business['name'] ?? $bmId),
                        'access_token' => $accessToken,
                    ],
                );

                $importedCount++;
            }

            return redirect($returnUrl)->with('facebook_oauth_success', "Facebook connected successfully. Imported {$importedCount} business managers.");
        } catch (Exception $exception) {
            Log::error('Facebook business manager OAuth callback failed: '.$exception->getMessage());

            return redirect($returnUrl)->with('facebook_oauth_error', $exception->getMessage());
        }
    }

    public function error(Request $request)
    {
        dd($request->all());
    }

    /**
     * @throws Exception
     */
    private function exchangeAuthorizationCodeForAccessToken(string $code): string
    {
        $redirectUri = route('facebook.oauth.callback');

        $response = Http::asForm()->get('https://graph.facebook.com/v21.0/oauth/access_token', [
            'client_id' => config('services.facebook.app_id'),
            'client_secret' => config('services.facebook.app_secret'),
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);

        if ($response->failed()) {
            $errorMessage = $response->json('error.message')
                ?? $response->json('error_description')
                ?? 'Failed to exchange authorization code for access token.';

            throw new Exception($errorMessage);
        }

        $accessToken = (string) $response->json('access_token', '');
        if ($accessToken === '') {
            throw new Exception('Facebook did not return an access token.');
        }

        return $accessToken;
    }

    private function cacheKeyForState(string $state): string
    {
        return 'facebook_oauth_state:'.$state;
    }

    private function consumeCachedOAuthState(string $state): array
    {
        if ($state === '') {
            return [];
        }

        $cacheKey = $this->cacheKeyForState($state);

        if (! $state = Cache::get($cacheKey)) {
            return [];
        }

        Cache::forget($cacheKey);

        return $state;
    }
}
