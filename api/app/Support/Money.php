<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Money is stored as an integer in 1/10000 of its currency, so 0.03 is exactly 300 and no float is involved.
 * The exchange rate of a document is the value of one unit of its currency in the base currency.
 */
final class Money
{
    public const UNITS = 10_000;

    /** One hundredth of a currency unit, the step document totals are rounded to. */
    public const CENT = 100;

    public static function toStored(string $amount): int
    {
        return BigDecimal::of($amount)->multipliedBy(self::UNITS)->toScale(0, RoundingMode::HalfUp)->toInt();
    }

    public static function toAmount(int $stored): string
    {
        return (string) BigDecimal::of($stored)->dividedBy(self::UNITS, 4, RoundingMode::Unnecessary);
    }

    /** For exports: two decimals, and a third and fourth only when they are not zero. */
    public static function format(int $stored): string
    {
        return (string) preg_replace('/0{1,2}$/', '', self::toAmount($stored));
    }

    /** A total worked out from unit prices and quantities, or from a rate. */
    public static function roundToCent(BigDecimal $stored): int
    {
        return $stored->dividedBy(self::CENT, 0, RoundingMode::HalfUp)->toInt() * self::CENT;
    }

    /** Stored money of one currency in another, through the rates (value of one unit in the base currency). */
    public static function convert(int $stored, string $fromRate, string $toRate): int
    {
        return BigDecimal::of($stored)->multipliedBy($fromRate)->dividedBy($toRate, 0, RoundingMode::HalfUp)->toInt();
    }
}
