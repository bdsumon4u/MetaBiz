<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Tenancy\Schemas;

use App\Models\Tenant;
use App\Services\OtpService;
use Closure;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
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
            ->hint('Use your organization or brand name.')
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
            ->hint('Enter your subdomain prefix.')
            ->required()
            ->maxLength(63)
            ->minLength(3)
            ->rule('alpha_dash:ascii')
            ->regex('/^[a-z0-9-]+$/')
            ->unique(ignoreRecord: true)
            ->prefixIcon('heroicon-o-globe-alt')
            ->suffix(subdomain())
            ->afterStateHydrated(function (Set $set, ?Tenant $record): void {
                $set('domain', $record?->getRawOriginal('domain'));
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
                // Ensure no dots in subdomain (only subdomain part allowed)
                if (Str::contains($value, '.')) {
                    $fail('Subdomain cannot contain dots. Only enter the subdomain prefix (e.g., "acme" not "acme.com").');
                }

                // For subdomains, check if they resolve to our server
                if (! self::validateSubdomain(subdomain($value))) {
                    $fail('This subdomain does not resolve to our server. Please check your DNS configuration.');
                }
            })
            ->columnSpanFull();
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
            // Email field - full width during registration, with OTP in edit mode
            Grid::make(5)->schema([
                TextInput::make('email')
                    ->label('Tenant Email')
                    ->placeholder('e.g., hello@acme.com')
                    ->hint('Enter the primary email address for your tenant.')
                    ->helperText(function (string $operation): ?string {
                        if ($operation === Operation::Edit->value) {
                            return null;
                        }

                        return 'You need to verify this email address later.';
                    })
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->prefixIcon('heroicon-o-envelope')
                    ->suffixAction(
                        Action::make('send_email_otp')
                            ->label('Send OTP')
                            ->icon('heroicon-o-paper-airplane')
                            ->visible(fn (?Tenant $record): bool => $record instanceof Tenant && ! $record->hasVerifiedEmail())
                            ->action(function (Set $set, Get $get): void {
                                $email = $get('email');
                                if (! $email) {
                                    Notification::make()
                                        ->title('Email required')
                                        ->body('Please enter your email address first.')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                $service = app(OtpService::class);
                                $sessionId = session()->getId();
                                $service->sendEmailOtp($email, $sessionId);

                                Notification::make()
                                    ->title('OTP sent')
                                    ->body('A verification code has been sent to your email address.')
                                    ->success()
                                    ->send();
                            })
                    )
                    ->extraAttributes(fn (?Tenant $record): array => $record instanceof Tenant ? [
                        'x-on:keydown.enter.prevent' => '$wire.sendEmailOtp()',
                    ] : [])
                    ->columnSpan(fn (?Tenant $record): int => $record instanceof Tenant ? 3 : 5),
                TextInput::make('email_otp')
                    ->label('Email OTP')
                    ->placeholder('Enter 6-digit code')
                    ->length(6)
                    ->visible(fn (?Tenant $record): bool => $record instanceof Tenant && ! $record->hasVerifiedEmail())
                    ->required(fn (?Tenant $record): bool => $record instanceof Tenant && $record->isOlderThanOneMonth() && ! $record->hasVerifiedEmail())
                    ->rule(fn (Get $get, ?Tenant $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        // Required if tenant is older than 1 month and not verified
                        if ($record && $record->isOlderThanOneMonth() && ! $record->hasVerifiedEmail() && blank($value)) {
                            $fail('Email verification is required for tenants older than 1 month.');

                            return;
                        }

                        // Only validate if OTP is provided
                        if (blank($value)) {
                            return;
                        }

                        $email = $get('email');
                        $sessionId = session()->getId();

                        if (! $email) {
                            $fail('Email address is required.');

                            return;
                        }

                        $service = app(OtpService::class);
                        if (! $service->verifyOtp($email, 'email', (string) $value, $sessionId)) {
                            $fail('Invalid or expired verification code. Please click "Send OTP" to receive a new code.');
                        }
                    })
                    ->columnSpan(2),
            ])
                ->columnSpanFull(),
            // Phone field - full width during registration, with OTP in edit mode
            Grid::make(5)->schema([
                PhoneInput::make('phone')
                    ->label('Tenant Phone')
                    ->placeholder('01812-345678')
                    ->hint('Enter the primary phone number for your tenant.')
                    ->helperText(function (string $operation): ?string {
                        if ($operation === Operation::Edit->value) {
                            return null;
                        }

                        return 'You need to verify this phone number later.';
                    })
                    ->required()
                    // ->disallowDropdown()
                    ->defaultCountry('BD')
                    ->initialCountry('BD')
                    ->unique(ignoreRecord: true)
                    ->prefixIcon('heroicon-o-phone')
                    ->suffixAction(
                        Action::make('send_phone_otp')
                            ->label('Send OTP')
                            ->icon('heroicon-o-paper-airplane')
                            ->visible(fn (?Tenant $record): bool => $record instanceof Tenant && ! $record->hasVerifiedPhone())
                            ->action(function (Set $set, Get $get): void {
                                $phone = $get('phone');
                                if (! $phone) {
                                    Notification::make()
                                        ->title('Phone required')
                                        ->body('Please enter your phone number first.')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                $service = app(OtpService::class);
                                $sessionId = session()->getId();
                                $service->sendPhoneOtp($phone, $sessionId);

                                Notification::make()
                                    ->title('OTP sent')
                                    ->body('A verification code has been sent to your phone number.')
                                    ->success()
                                    ->send();
                            })
                    )
                    ->extraAttributes(fn (?Tenant $record): array => $record instanceof Tenant ? [
                        'x-on:keydown.enter.prevent' => '$wire.sendPhoneOtp()',
                    ] : [])
                    ->columnSpan(fn (?Tenant $record): int => $record instanceof Tenant ? 3 : 5),
                TextInput::make('phone_otp')
                    ->label('Phone OTP')
                    ->placeholder('Enter 6-digit code')
                    ->length(6)
                    ->visible(fn (?Tenant $record): bool => $record instanceof Tenant && ! $record->hasVerifiedPhone())
                    ->required(fn (?Tenant $record): bool => $record instanceof Tenant && $record->isOlderThanOneMonth() && ! $record->hasVerifiedPhone())
                    ->rule(fn (Get $get, ?Tenant $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        // Required if tenant is older than 1 month and not verified
                        if ($record && $record->isOlderThanOneMonth() && ! $record->hasVerifiedPhone() && blank($value)) {
                            $fail('Phone verification is required for tenants older than 1 month.');

                            return;
                        }

                        // Only validate if OTP is provided
                        if (blank($value)) {
                            return;
                        }

                        $phone = $get('phone');
                        $sessionId = session()->getId();

                        if (! $phone) {
                            $fail('Phone number is required.');

                            return;
                        }

                        $service = app(OtpService::class);
                        if (! $service->verifyOtp($phone, 'phone', (string) $value, $sessionId)) {
                            $fail('Invalid or expired verification code. Please click "Send OTP" to receive a new code.');
                        }
                    })
                    ->columnSpan(2),
            ])
                ->columnSpanFull(),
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
