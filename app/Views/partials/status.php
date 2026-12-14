<?php
/** Badge de statut. @var string $value @var string $kind order|payment|vendor|user|product */
use App\Services\OrderService;

$kind = $kind ?? 'order';
[$label, $tone] = match ($kind) {
    'payment' => [OrderService::PAYMENT_LABELS[$value] ?? $value, match ($value) { 'paid' => 'ok', 'pending_verification' => 'warn', 'failed' => 'err', default => '' }],
    'vendor' => [OrderService::VENDOR_LABELS[$value] ?? $value, match ($value) { 'shipped' => 'ok', 'preparing' => 'info', 'cancelled' => 'err', default => 'warn' }],
    'user' => [['active' => 'Actif', 'pending' => 'En attente', 'suspended' => 'Suspendu'][$value] ?? $value, match ($value) { 'active' => 'ok', 'pending' => 'warn', default => 'err' }],
    'product' => [['active' => 'En vente', 'draft' => 'Brouillon', 'archived' => 'Archivé'][$value] ?? $value, match ($value) { 'active' => 'ok', 'draft' => 'warn', default => '' }],
    default => [OrderService::STATUS_LABELS[$value] ?? $value, match ($value) { 'delivered' => 'ok', 'cancelled' => 'err', 'pending' => 'warn', default => 'info' }],
};
?>
<span class="badge<?= $tone ? ' badge-' . $tone : '' ?>"><?= e($label) ?></span>
