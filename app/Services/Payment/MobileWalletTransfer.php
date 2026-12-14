<?php
declare(strict_types=1);

namespace App\Services\Payment;

/**
 * Transfert manuel via un portefeuille mobile mauritanien (Bankily, Masrvi, Sedad).
 * Le client envoie le montant au numéro marchand configuré, puis déclare la référence
 * de la transaction (et peut joindre une capture). Un administrateur vérifie le
 * transfert avant de marquer la commande payée.
 */
final class MobileWalletTransfer implements PaymentMethod
{
    public function __construct(private string $code, private string $label, private string $number)
    {
    }

    public function code(): string
    {
        return $this->code;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function description(): string
    {
        return 'Transfert depuis votre application ' . $this->label . ', puis saisie de la référence de transaction.';
    }

    public function isAvailable(): bool
    {
        return preg_match('/^\+?\d{8,15}$/', preg_replace('/\s/', '', $this->number)) === 1;
    }

    public function requiresProof(): bool
    {
        return true;
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function number(): string
    {
        return $this->number;
    }

    public function instructions(array $order): array
    {
        $name = (string) config('payments.account_name', '');
        return [
            'Ouvrez votre application ' . $this->label . ' et transférez ' . money($order['total']) . ' au numéro ' . $this->number . ($name !== '' ? ' (' . $name . ')' : '') . '.',
            'Indiquez la référence de commande ' . $order['reference'] . ' dans le motif si l\'application le permet.',
            'Saisissez ensuite la référence de transaction reçue par SMS dans le formulaire ci-dessous.',
            'Votre commande sera marquée payée après vérification par notre équipe.',
        ];
    }
}
