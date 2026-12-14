<?php
declare(strict_types=1);

namespace App\Services\Payment;

/**
 * Contrat d'un moyen de paiement. Pour brancher une passerelle en ligne
 * (ex. API marchande Bankily/Masrvi après contrat avec la banque), créer une classe
 * qui implémente cette interface et renvoie true dans isOnline(), puis l'enregistrer
 * dans PaymentRegistry. Aucune commande n'est marquée payée sans vérification.
 */
interface PaymentMethod
{
    public function code(): string;

    public function label(): string;

    public function description(): string;

    public function isAvailable(): bool;

    /** Le client doit-il déclarer une référence de transaction ? */
    public function requiresProof(): bool;

    public function isOnline(): bool;

    /** Instructions affichées après la commande. */
    public function instructions(array $order): array;
}
