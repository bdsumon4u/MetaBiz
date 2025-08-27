<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Tenancy\Schemas;

use Closure;
use Exception;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;

final class TenantSchema
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    // General Step
                    Wizard\Step::make('General')
                        ->schema([
                            self::nameField(),
                            self::domainField(),
                            ...self::contactFields(),
                            self::aboutField(),
                        ])
                        ->columns(2),

                    // Branding Step
                    Wizard\Step::make('Branding')
                        ->schema(self::brandingFields())
                        ->visibleOn('edit')
                        ->columns(2),

                    // Location Step
                    Wizard\Step::make('Location')
                        ->schema(self::locationFields())
                        ->hiddenOn('edit')
                        ->columns(2),

                    // Social Media Step
                    Wizard\Step::make('Social Media')
                        ->schema(self::socialFields())
                        ->columns(2),
                ])
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    <x-filament::button
                        type="submit"
                    >
                        Submit
                    </x-filament::button>
                BLADE))),
            ]);
    }

    private static function nameField(bool $syncDomain = true): TextInput
    {
        $field = TextInput::make('name')
            ->label('Tenant Name')
            ->placeholder('e.g., Acme Inc.')
            ->helperText('Use your organization or brand name.')
            ->required()
            ->maxLength(255)
            ->prefixIcon('heroicon-o-building-storefront')
            ->columnSpanFull();

        if ($syncDomain) {
            return $field
                ->live(debounce: 500)
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    $name = (string) $state;
                    if ($name !== '' && $name !== '0') {
                        $set('domain', Str::slug($name));
                    }
                });
        }

        return $field;
    }

    private static function domainField(): TextInput
    {
        return TextInput::make('domain')
            ->placeholder('e.g., acme')
            ->hint(fn (string $operation): string => match ($operation) {
                Operation::Create->value => 'Enter your subdomain prefix',
                Operation::Edit->value => 'Enter your full custom domain (e.g., yourdomain.com)',
                default => '',
            })
            ->required()
            ->maxLength(63)
            ->minLength(3)
            ->rule('alpha_dash:ascii')
            ->regex('/^[a-z0-9-]+$/')
            ->unique(ignoreRecord: true)
            ->prefixIcon('heroicon-o-globe-alt')
            ->suffix(fn (string $operation): string => match ($operation) {
                Operation::Edit->value => '',
                default => subdomain(''),
            })
            ->live(debounce: 500)
            ->afterStateUpdated(function (Set $set, ?string $state): void {
                $set('domain', Str::slug((string) $state));
            })
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                $reserved = [
                    'www', 'admin', 'user', 'api', 'app', 'tenant', 'filament',
                    'master', 'domain', 'test', 'localhost', 'main', 'manager',
                    'dashboard', 'panel', 'platform', 'central', 'manage',
                ];
                if (in_array((string) $value, $reserved, true)) {
                    $fail('This subdomain is reserved. Please choose a different one.');
                }
            })
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                // DNS validation for custom domains
                if (Str::contains($value, '.')) {
                    if (! self::validateCustomDomain($value)) {
                        $fail('This domain does not point to our server. Please ensure your DNS records (CNAME/A) are properly configured to point to: '.domain());
                    }
                } else {
                    // For subdomains, check if they resolve to our server
                    $fullDomain = $value.'.'.domain();
                    if (! self::validateSubdomain($fullDomain)) {
                        $fail('This subdomain does not resolve to our server. Please check your DNS configuration.');
                    }
                }
            })
            ->columnSpanFull();
    }

    private static function validateCustomDomain(string $domain): bool
    {
        try {
            $records = dns_get_record($domain, DNS_A + DNS_CNAME);
            $serverIP = gethostbyname(domain());

            foreach ($records as $record) {
                if (isset($record['target'])) {
                    // CNAME record - check if it points to our domain
                    $targetIP = gethostbyname($record['target']);
                    if ($targetIP === $serverIP) {
                        return true;
                    }
                } elseif (isset($record['ip'])) {
                    // A record - check if it points to our server IP
                    if ($record['ip'] === $serverIP) {
                        return true;
                    }
                }
            }

            return false;
        } catch (Exception) {
            return false;
        }
    }

    private static function validateSubdomain(string $fullDomain): bool
    {
        try {
            $serverIP = gethostbyname(domain());
            $subdomainIP = gethostbyname($fullDomain);

            return $subdomainIP === $serverIP;
        } catch (Exception) {
            return false;
        }
    }

    private static function contactFields(): array
    {
        return [
            PhoneInput::make('phone')
                ->label('Tenant Phone')
                ->placeholder('01812-345678')
                ->required()
                ->disallowDropdown()
                ->defaultCountry('BD')
                ->initialCountry('BD')
                ->unique(ignoreRecord: true),
            TextInput::make('email')
                ->label('Tenant Email')
                ->placeholder('e.g., hello@acme.com')
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->prefixIcon('heroicon-o-envelope'),
        ];
    }

    private static function aboutField(): RichEditor
    {
        return RichEditor::make('about')
            ->label('About')
            ->hint('Tell us about your tenant.')
            ->required()
            ->minLength(50)
            ->maxLength(500)
            ->columnSpanFull()
            ->toolbarButtons([
                ['h1', 'h2', 'h3', 'bold', 'italic', 'underline', 'strike'],
            ]);
    }

    private static function brandingFields(): array
    {
        return [
            FileUpload::make('logo')
                ->image()
                ->directory('tenant/logos')
                ->maxSize(512),
            FileUpload::make('favicon')
                ->image()
                ->imageResizeMode('force')
                ->imageResizeTargetHeight('48')
                ->imageResizeTargetWidth('48')
                ->directory('tenant/favicons')
                ->maxSize(512),
        ];
    }

    private static function locationFields(): array
    {
        return [
            Textarea::make('street')
                ->label('Street Address')
                ->placeholder('House, Road, Area')
                ->minLength(10)
                ->maxLength(255)
                ->required()
                ->columnSpanFull(),
            TextInput::make('district')
                ->label('District')
                ->required(),
            TextInput::make('city')
                ->label('City')
                ->required(),
        ];
    }

    private static function socialFields(): array
    {
        return [
            TextInput::make('facebook')
                ->label('Facebook')
                ->placeholder('https://facebook.com/username')
                ->url(),
            TextInput::make('twitter')
                ->label('Twitter')
                ->placeholder('https://twitter.com/username')
                ->url(),
            TextInput::make('instagram')
                ->label('Instagram')
                ->placeholder('https://instagram.com/username')
                ->url(),
            TextInput::make('tiktok')
                ->label('TikTok')
                ->placeholder('https://tiktok.com/@username')
                ->url(),
            TextInput::make('youtube')
                ->label('YouTube')
                ->placeholder('https://youtube.com/channel/username')
                ->url(),
            TextInput::make('linkedin')
                ->label('LinkedIn')
                ->placeholder('https://linkedin.com/in/username')
                ->url(),
        ];
    }
}
