<?php
declare(strict_types=1);

namespace App\Services\Payment;

final class CashOnDelivery implements PaymentMethod
{
    public function code(): string
    {
        return 'cod';
    }

    public function label(): string
    {
        return 'Paiement à la livraison';
    }

    public function description(): string
    {
        return 'Vous payez en espèces au moment de la remise de votre colis.';
    }

    public function isAvailable(): bool
    {
        return (bool) config('payments.cod_enabled', true);
    }

    public function requiresProof(): bool
    {
        return false;
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function instructions(array $order): array
    {
        return [
            'Préparez le montant exact de ' . money($order['total']) . ' pour la livraison.',
            'Le paiement est enregistré par notre équipe une fois le colis remis.',
        ];
    }
}
