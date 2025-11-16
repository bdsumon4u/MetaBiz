<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Enums\DomainStatus;
use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\DomainVerificationService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

final class CustomDomain extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'domain';

    protected static ?string $navigationLabel = 'Domain';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.tenant.clusters.settings.pages.custom-domain';

    protected static ?string $cluster = SettingsCluster::class;

    public static function getLabel(): string
    {
        return 'Domain';
    }

    public function table(Table $table): Table
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return $table;
        }

        return $table
            ->query($tenant->domains()->getQuery())
            ->columns([
                TextColumn::make('domain')
                    ->label('Domain')
                    ->searchable()
                    ->sortable()
                    ->url(fn (TenantDomain $record): string => request()->getScheme().'://'.$record->domain)
                    ->openUrlInNewTab()
                    ->icon(Heroicon::OutlinedGlobeAlt),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (TenantDomain $record) => $record->status)
                    ->color(fn (DomainStatus $state): string => $state->getColor())
                    ->formatStateUsing(fn (DomainStatus $state): string => $state->getLabel()),
                TextColumn::make('token')
                    ->label('TXT Record Value')
                    ->state(fn (TenantDomain $record): string => $record->token)
                    ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(
                        '<code class="text-xs font-mono">'.$state.'</code>'
                    ))
                    ->copyable()
                    ->copyableState(fn (TenantDomain $record): string => $record->token)
                    ->copyMessage('TXT record value copied!')
                    ->copyMessageDuration(1500)
                    ->toggleable(isToggledHiddenByDefault: false),
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean()
                    ->tooltip(fn (TenantDomain $record): ?string => $record->is_primary && ! $record->isVerified()
                        ? 'Primary domain must be verified. Please verify this domain.'
                        : ($record->is_primary
                            ? 'This is the primary domain used for emails and links'
                            : null)),
                TextColumn::make('verified_at')
                    ->label('Verified At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_verified_at')
                    ->label('Last Checked')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (TenantDomain $record): void {
                        // Check if another tenant has already verified this domain
                        $existingVerified = TenantDomain::query()
                            ->where('domain', $record->domain)
                            ->where('status', DomainStatus::VERIFIED)
                            ->where('id', '!=', $record->id)
                            ->exists();

                        if ($existingVerified) {
                            Notification::make()
                                ->title('Domain already verified')
                                ->body('This domain has already been verified by another tenant. Only one tenant can verify a domain.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $service = app(DomainVerificationService::class);
                        $verified = $service->verifyDomain($record);

                        if ($verified) {
                            Notification::make()
                                ->title('Domain verified successfully')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Domain verification failed')
                                ->body('Please ensure the TXT record is correctly configured in your DNS settings.')
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn (TenantDomain $record): bool => ! $record->isVerified()),
                Action::make('set_primary')
                    ->label('Set as Primary')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Set as Primary Domain')
                    ->modalDescription('This domain will be used for emails, links, and as the default domain. Only verified domains can be set as primary.')
                    ->action(function (TenantDomain $record) use ($tenant): void {
                        // Ensure domain is verified before setting as primary
                        if (! $record->isVerified()) {
                            Notification::make()
                                ->title('Domain must be verified')
                                ->body('Please verify the domain before setting it as primary.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Verify DNS configuration is working (skip for .test domains in local)
                        if (! (app()->environment('local') && str($record->domain)->endsWith('.test'))) {
                            $service = app(DomainVerificationService::class);

                            if (! $service->verifyDnsConfiguration($record->domain)) {
                                Notification::make()
                                    ->title('DNS not configured')
                                    ->body('Please ensure your DNS records (CNAME/A) are properly configured before setting as primary.')
                                    ->warning()
                                    ->send();

                                return;
                            }
                        }

                        // Unset other primary domains
                        $tenant->domains()->where('id', '!=', $record->id)->update(['is_primary' => false]);

                        // Set this domain as primary
                        $record->update(['is_primary' => true]);

                        Notification::make()
                            ->title('Primary domain updated')
                            ->body('This domain will now be used for emails and links. Make sure to keep it active and verified.')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (TenantDomain $record): bool => ! $record->is_primary && $record->isVerified()),
                ActionGroup::make([
                    DeleteAction::make(),
                ]),
            ])
            ->headerActions([
                Action::make('add_domain')
                    ->label('Add Domain')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain')
                            ->placeholder('example.com')
                            ->required()
                            ->rules([
                                'regex:/^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,}$/i',
                                function (): Closure {
                                    return function (string $attribute, mixed $value, Closure $fail): void {
                                        $tenant = Filament::getTenant();
                                        if (! $tenant instanceof Tenant) {
                                            return;
                                        }

                                        $domain = str($value)->lower()->trim()->toString();
                                        if ($tenant->domains()->where('domain', $domain)->exists()) {
                                            $fail('This domain has already been added to your tenant profile.');
                                        }
                                    };
                                },
                            ])
                            ->validationMessages([
                                'regex' => 'Please enter a valid domain name (e.g., example.com)',
                            ])
                            ->helperText('Enter your custom domain (e.g., example.com)'),
                    ])
                    ->action(function (array $data) use ($tenant): void {
                        $domain = str($data['domain'])->lower()->trim()->toString();

                        // Ensure it's a TLD domain (custom domain), not a subdomain
                        if (! is_tld($domain)) {
                            Notification::make()
                                ->title('Invalid domain')
                                ->body('Please enter a valid custom domain (e.g., example.com). Subdomains are not allowed here.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Ensure it's not a subdomain of the root domain
                        if (is_subdomain($domain)) {
                            Notification::make()
                                ->title('Subdomain not allowed')
                                ->body('Subdomains cannot be added as custom domains. Please use a different domain.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Check if tenant already has 2 or more unverified domains
                        $unverifiedCount = $tenant->domains()
                            ->where('status', DomainStatus::PENDING)
                            ->count();

                        if ($unverifiedCount >= 2) {
                            Notification::make()
                                ->title('Unverified domain limit reached')
                                ->body('You can only have up to 2 unverified domains at a time. Please verify your existing domains before adding new ones.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Check if domain already exists for this tenant
                        if ($tenant->domains()->where('domain', $domain)->exists()) {
                            Notification::make()
                                ->title('Domain already added')
                                ->body('This domain has already been added to your account.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Check if domain already exists for another tenant
                        if (TenantDomain::query()->where('domain', $domain)->where('tenant_id', '!=', $tenant->id)->exists()) {
                            Notification::make()
                                ->title('Domain already in use')
                                ->body('This domain is already in use by another tenant.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $tenantDomain = $tenant->domains()->create([
                            'domain' => $domain,
                            'status' => DomainStatus::PENDING,
                        ]);

                        Notification::make()
                            ->title('Domain added')
                            ->body('Please add the TXT record to your DNS settings to verify ownership.')
                            ->success()
                            ->send();
                    })
                    ->slideOver()
                    ->modalWidth(Width::Small)
                    ->visible(fn (): bool => $tenant->domains()->count() < 4),
            ])
            ->emptyStateHeading('No domains added')
            ->emptyStateDescription('Add your first custom domain to get started.')
            ->emptyStateIcon('heroicon-o-globe-alt');
    }

    public function getTitle(): string
    {
        return self::getLabel();
    }
}
