<?php
/*
 * Moyens de paiement. Aucune passerelle en ligne n'est branchée : les portefeuilles mobiles
 * (Bankily, Masrvi, Sedad) fonctionnent par transfert manuel vers le numéro marchand,
 * puis vérification par un administrateur. Un moyen sans numéro configuré n'est pas proposé.
 */
return [
    'cod_enabled' => (bool) env('PAYMENT_COD_ENABLED', true),
    'account_name' => (string) (env('PAYMENT_ACCOUNT_NAME', '') ?? ''),
    'wallets' => [
        'bankily' => ['label' => 'Bankily', 'number' => (string) (env('PAYMENT_BANKILY_NUMBER', '') ?? '')],
        'masrvi' => ['label' => 'Masrvi', 'number' => (string) (env('PAYMENT_MASRVI_NUMBER', '') ?? '')],
        'sedad' => ['label' => 'Sedad', 'number' => (string) (env('PAYMENT_SEDAD_NUMBER', '') ?? '')],
    ],
];
