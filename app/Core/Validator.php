<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validation serveur. Règles : required, email, min:n, max:n (longueur ou valeur numérique
 * selon 'numeric'/'integer'), numeric, integer, in:a,b, confirmed, phone, password, url_path, date.
 */
final class Validator
{
    private const LABELS = [
        'name' => 'Le nom', 'email' => 'L\'adresse e-mail', 'phone' => 'Le téléphone', 'password' => 'Le mot de passe',
        'title' => 'Le titre', 'description' => 'La description', 'price' => 'Le prix', 'stock' => 'Le stock',
        'category_id' => 'La catégorie', 'shop_name' => 'Le nom de la boutique', 'message' => 'Le message',
        'subject' => 'L\'objet', 'city' => 'La ville', 'address' => 'L\'adresse', 'quantity' => 'La quantité',
        'rating' => 'La note', 'comment' => 'Le commentaire', 'nni' => 'Le NNI', 'discount_percent' => 'La remise',
        'transaction_ref' => 'La référence de transaction', 'payer_phone' => 'Le numéro utilisé',
    ];

    public static function make(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $rules = explode('|', $ruleString);
            $isNumeric = in_array('numeric', $rules, true) || in_array('integer', $rules, true);
            $empty = $value === null || $value === '';
            $label = self::LABELS[$field] ?? 'Ce champ';

            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name !== 'required' && $empty) {
                    continue;
                }
                $error = match ($name) {
                    'required' => $empty ? "$label est obligatoire." : null,
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) && mb_strlen((string) $value) <= 190 ? null : "$label n'est pas valide.",
                    'numeric' => is_numeric($value) && preg_match('/^\d+(\.\d{1,2})?$/', (string) $value) ? null : "$label doit être un nombre positif (2 décimales max).",
                    'integer' => preg_match('/^\d{1,9}$/', (string) $value) ? null : "$label doit être un nombre entier positif.",
                    'min' => $isNumeric
                        ? ((float) $value >= (float) $arg ? null : "$label doit être au moins $arg.")
                        : (mb_strlen((string) $value) >= (int) $arg ? null : "$label doit contenir au moins $arg caractères."),
                    'max' => $isNumeric
                        ? ((float) $value <= (float) $arg ? null : "$label ne peut pas dépasser $arg.")
                        : (mb_strlen((string) $value) <= (int) $arg ? null : "$label ne peut pas dépasser $arg caractères."),
                    'in' => in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label n'est pas une valeur autorisée.",
                    'confirmed' => ($data[$field . '_confirmation'] ?? null) === $value ? null : 'Les deux mots de passe ne correspondent pas.',
                    'phone' => preg_match('/^(\+222)?[234]\d{7}$/', preg_replace('/[\s.-]/', '', (string) $value)) ? null : "$label doit être un numéro mauritanien à 8 chiffres (commençant par 2, 3 ou 4).",
                    'password' => (mb_strlen((string) $value) >= 8 && preg_match('/[A-Za-z]/', (string) $value) && preg_match('/\d/', (string) $value))
                        ? null : 'Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre.',
                    'nni' => preg_match('/^\d{10}$/', (string) $value) ? null : 'Le NNI doit comporter 10 chiffres.',
                    'date' => \DateTime::createFromFormat('Y-m-d', (string) $value) ? null : "$label doit être une date valide.",
                    'url_path' => preg_match('#^(/(?!/)[A-Za-z0-9/_\-?=&%.]*)?$#', (string) $value) ? null : 'Le lien doit être un chemin interne commençant par /.',
                    default => null,
                };
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }
        return $errors;
    }

    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[^\d+]/', '', $phone);
        return preg_replace('/^\+222/', '', $p);
    }
}
