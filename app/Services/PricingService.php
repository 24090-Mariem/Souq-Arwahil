<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Calcule le prix final d'un produit en appliquant la meilleure promotion active
 * (portée : toute la boutique, une catégorie ou un produit). Les promotions de type
 * "banner" sont de simples annonces et ne modifient jamais les prix.
 * Le même calcul est utilisé à l'affichage et lors de la validation de commande.
 */
final class PricingService
{
    private static ?array $active = null;

    public static function activePromotions(): array
    {
        if (self::$active === null) {
            self::$active = Database::all(
                "SELECT id, title, scope, discount_percent, category_id, product_id FROM promotions
                 WHERE is_active = 1 AND scope <> 'banner' AND discount_percent IS NOT NULL
                   AND (starts_at IS NULL OR starts_at <= CURDATE())
                   AND (ends_at IS NULL OR ends_at >= CURDATE())"
            );
        }
        return self::$active;
    }

    public static function reset(): void
    {
        self::$active = null;
    }

    public static function discountFor(int $productId, ?int $categoryId): int
    {
        $best = 0;
        foreach (self::activePromotions() as $p) {
            $applies = match ($p['scope']) {
                'all' => true,
                'category' => $categoryId !== null && (int) $p['category_id'] === $categoryId,
                'product' => (int) $p['product_id'] === $productId,
                default => false,
            };
            if ($applies) {
                $best = max($best, (int) $p['discount_percent']);
            }
        }
        return min($best, 90);
    }

    public static function finalPrice(float $price, int $discount): float
    {
        return round($price * (100 - $discount) / 100, 2);
    }

    /** Ajoute discount_percent et final_price à chaque ligne produit. */
    public static function decorate(array $products): array
    {
        foreach ($products as &$p) {
            $discount = self::discountFor((int) $p['id'], $p['category_id'] !== null ? (int) $p['category_id'] : null);
            $p['discount_percent'] = $discount;
            $p['final_price'] = self::finalPrice((float) $p['price'], $discount);
        }
        return $products;
    }
}
