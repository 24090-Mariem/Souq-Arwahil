<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

/**
 * Panier unique :
 *  - visiteur : stocké en session ;
 *  - client connecté : stocké en base (cart_items), conservé entre les visites ;
 *  - à la connexion, le panier de session est fusionné dans le panier en base.
 * Le stock est vérifié à chaque ajout/modification et de nouveau à la validation.
 */
final class CartService
{
    public const MAX_QTY = 99;

    private static function usesDatabase(): bool
    {
        return Auth::check() && Auth::is('client');
    }

    /** @return array<int,int> product_id => quantité */
    public static function raw(): array
    {
        if (self::usesDatabase()) {
            $out = [];
            foreach (Database::all('SELECT product_id, quantity FROM cart_items WHERE user_id = :u', ['u' => Auth::id()]) as $r) {
                $out[(int) $r['product_id']] = (int) $r['quantity'];
            }
            return $out;
        }
        $cart = $_SESSION['cart'] ?? [];
        return is_array($cart) ? array_map('intval', $cart) : [];
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    private static function save(int $productId, int $qty): void
    {
        if (self::usesDatabase()) {
            if ($qty <= 0) {
                Database::run('DELETE FROM cart_items WHERE user_id = :u AND product_id = :p', ['u' => Auth::id(), 'p' => $productId]);
            } else {
                Database::run(
                    'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:u, :p, :q)
                     ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)',
                    ['u' => Auth::id(), 'p' => $productId, 'q' => $qty]
                );
            }
            return;
        }
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId] = $qty;
        }
    }

    private static function purchasable(int $productId): array
    {
        $p = Database::first(
            "SELECT p.id, p.name, p.stock FROM products p JOIN users u ON u.id = p.vendor_id
             WHERE p.id = :id AND p.status = 'active' AND u.status = 'active'",
            ['id' => $productId]
        );
        if (!$p) {
            throw new RuntimeException('Ce produit n\'est plus disponible.');
        }
        return $p;
    }

    public static function add(int $productId, int $qty = 1): void
    {
        $p = self::purchasable($productId);
        $current = self::raw()[$productId] ?? 0;
        $wanted = $current + max(1, $qty);
        if ((int) $p['stock'] <= 0) {
            throw new RuntimeException('« ' . $p['name'] . ' » est en rupture de stock.');
        }
        if ($wanted > (int) $p['stock']) {
            throw new RuntimeException('Il ne reste que ' . (int) $p['stock'] . ' exemplaire(s) de « ' . $p['name'] . ' ».');
        }
        self::save($productId, min($wanted, self::MAX_QTY));
    }

    public static function update(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            self::save($productId, 0);
            return;
        }
        $p = self::purchasable($productId);
        if ($qty > (int) $p['stock']) {
            throw new RuntimeException('Il ne reste que ' . (int) $p['stock'] . ' exemplaire(s) de « ' . $p['name'] . ' ».');
        }
        self::save($productId, min($qty, self::MAX_QTY));
    }

    public static function remove(int $productId): void
    {
        self::save($productId, 0);
    }

    public static function clear(): void
    {
        if (self::usesDatabase()) {
            Database::run('DELETE FROM cart_items WHERE user_id = :u', ['u' => Auth::id()]);
        }
        unset($_SESSION['cart']);
    }

    /** Fusion du panier visiteur dans le panier du client qui vient de se connecter. */
    public static function mergeSessionInto(int $userId): void
    {
        $session = $_SESSION['cart'] ?? [];
        unset($_SESSION['cart']);
        foreach ($session as $pid => $qty) {
            $stock = (int) Database::value("SELECT stock FROM products WHERE id = :id AND status = 'active'", ['id' => (int) $pid]);
            if ($stock <= 0) {
                continue;
            }
            Database::run(
                'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:u, :p, :q)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), :stock, :max)',
                ['u' => $userId, 'p' => (int) $pid, 'q' => min((int) $qty, $stock, self::MAX_QTY), 'stock' => $stock, 'max' => self::MAX_QTY]
            );
        }
    }

    /**
     * Contenu détaillé : lignes avec prix à jour, alertes de stock, totaux.
     */
    public static function details(): array
    {
        $raw = self::raw();
        $lines = [];
        $warnings = [];
        $subtotal = 0.0;
        $discount = 0.0;
        if ($raw) {
            [$in, $params] = Database::in(array_keys($raw), 'id');
            $rows = Database::all(
                "SELECT p.id, p.name, p.price, p.stock, p.category_id, p.vendor_id, p.status, u.status AS vendor_status, vp.shop_name,
                        (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position, pi.id LIMIT 1) AS image
                 FROM products p JOIN users u ON u.id = p.vendor_id LEFT JOIN vendor_profiles vp ON vp.user_id = p.vendor_id
                 WHERE p.id IN ($in)",
                $params
            );
            $byId = array_column($rows, null, 'id');
            foreach ($raw as $pid => $qty) {
                $p = $byId[$pid] ?? null;
                if (!$p || $p['status'] !== 'active' || $p['vendor_status'] !== 'active') {
                    $warnings[] = 'Un article n\'est plus disponible et a été retiré du panier.';
                    self::save($pid, 0);
                    continue;
                }
                if ((int) $p['stock'] <= 0) {
                    $warnings[] = '« ' . $p['name'] . ' » est en rupture de stock et a été retiré du panier.';
                    self::save($pid, 0);
                    continue;
                }
                if ($qty > (int) $p['stock']) {
                    $qty = (int) $p['stock'];
                    self::save($pid, $qty);
                    $warnings[] = 'La quantité de « ' . $p['name'] . ' » a été ajustée au stock disponible (' . $qty . ').';
                }
                $pct = PricingService::discountFor((int) $p['id'], $p['category_id'] !== null ? (int) $p['category_id'] : null);
                $unit = PricingService::finalPrice((float) $p['price'], $pct);
                $lines[] = $p + ['quantity' => $qty, 'discount_percent' => $pct, 'unit_price' => $unit, 'line_total' => round($unit * $qty, 2)];
                $subtotal += (float) $p['price'] * $qty;
                $discount += ((float) $p['price'] - $unit) * $qty;
            }
        }
        $shipping = $lines ? max(0.0, (float) \App\Models\Setting::get('shipping_fee', '0')) : 0.0;
        return [
            'lines' => $lines,
            'warnings' => array_values(array_unique($warnings)),
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'shipping' => $shipping,
            'total' => round($subtotal - $discount + $shipping, 2),
            'count' => array_sum(array_column($lines, 'quantity')),
        ];
    }
}
