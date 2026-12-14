<?php
declare(strict_types=1);

namespace App\Services\Payment;

final class PaymentRegistry
{
    /** @return array<string, PaymentMethod> tous les moyens déclarés */
    public static function all(): array
    {
        $methods = ['cod' => new CashOnDelivery()];
        foreach ((array) config('payments.wallets', []) as $code => $w) {
            $methods[$code] = new MobileWalletTransfer($code, $w['label'], (string) $w['number']);
        }
        return $methods;
    }

    /** @return array<string, PaymentMethod> moyens réellement proposés aux clients */
    public static function available(): array
    {
        return array_filter(self::all(), static fn (PaymentMethod $m) => $m->isAvailable());
    }

    public static function get(string $code): ?PaymentMethod
    {
        return self::all()[$code] ?? null;
    }

    public static function label(string $code): string
    {
        return self::get($code)?->label() ?? $code;
    }
}
