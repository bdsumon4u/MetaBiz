<?php

declare(strict_types=1);

namespace App\Enums;

enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case CAD = 'CAD';
    case AUD = 'AUD';
    case BDT = 'BDT';
    case INR = 'INR';
    case CNY = 'CNY';
    case JPY = 'JPY';

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [
            $case->value => $case->getLabel(),
        ])->toArray();
    }

    public static function optionsWithIcons(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [
            $case->value => [
                'label' => $case->getLabel(),
                'icon' => $case->getIcon(),
                'color' => $case->getColor(),
                'symbol' => $case->getSymbol(),
            ],
        ])->toArray();
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::USD => 'US Dollar',
            self::EUR => 'Euro',
            self::GBP => 'British Pound',
            self::CAD => 'Canadian Dollar',
            self::AUD => 'Australian Dollar',
            self::BDT => 'Bangladeshi Taka',
            self::INR => 'Indian Rupee',
            self::CNY => 'Chinese Yuan',
            self::JPY => 'Japanese Yen',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::USD => 'heroicon-o-currency-dollar',
            self::EUR => 'heroicon-o-currency-euro',
            self::GBP => 'heroicon-o-currency-pound',
            self::CAD => 'heroicon-o-currency-dollar',
            self::AUD => 'heroicon-o-currency-dollar',
            self::BDT => 'heroicon-o-currency-rupee',
            self::INR => 'heroicon-o-currency-rupee',
            self::CNY => 'heroicon-o-currency-yen',
            self::JPY => 'heroicon-o-currency-yen',
        };
    }

    public function getSymbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
            self::CAD => 'C$',
            self::AUD => 'A$',
            self::BDT => '৳',
            self::INR => '₹',
            self::CNY => '¥',
            self::JPY => '¥',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::USD => 'success',
            self::EUR => 'info',
            self::GBP => 'warning',
            self::CAD => 'success',
            self::AUD => 'success',
            self::BDT => 'primary',
            self::INR => 'primary',
            self::CNY => 'danger',
            self::JPY => 'danger',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::USD => 'United States Dollar - Primary currency',
            self::EUR => 'Euro - European Union currency',
            self::GBP => 'British Pound Sterling - UK currency',
            self::CAD => 'Canadian Dollar - Canada currency',
            self::AUD => 'Australian Dollar - Australia currency',
            self::BDT => 'Bangladeshi Taka - Bangladesh currency',
            self::INR => 'Indian Rupee - India currency',
            self::CNY => 'Chinese Yuan - China currency',
            self::JPY => 'Japanese Yen - Japan currency',
        };
    }

    public function getDecimalPlaces(): int
    {
        return match ($this) {
            self::JPY => 0,
            default => 2,
        };
    }

    public function isBaseCurrency(): bool
    {
        return $this === self::USD;
    }

    public function isMajorCurrency(): bool
    {
        return in_array($this, [
            self::USD,
            self::EUR,
            self::GBP,
            self::JPY,
        ]);
    }

    public function isAsianCurrency(): bool
    {
        return in_array($this, [
            self::BDT,
            self::INR,
            self::CNY,
            self::JPY,
        ]);
    }
}
