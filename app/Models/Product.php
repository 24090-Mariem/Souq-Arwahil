<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\PricingService;

final class Product
{
    private const BASE_SELECT = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            vp.shop_name, u.status AS vendor_status,
            (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position, pi.id LIMIT 1) AS image
        FROM products p
        JOIN users u ON u.id = p.vendor_id
        LEFT JOIN vendor_profiles vp ON vp.user_id = p.vendor_id
        LEFT JOIN categories c ON c.id = p.category_id";

    /** Condition de visibilité publique : produit actif d'un vendeur actif. */
    private const PUBLIC_WHERE = "p.status = 'active' AND u.status = 'active'";

    public const SORTS = [
        'recent' => 'Nouveautés',
        'prix-asc' => 'Prix croissant',
        'prix-desc' => 'Prix décroissant',
        'nom' => 'Nom (A → Z)',
    ];

    /**
     * Recherche publique filtrée et paginée.
     * Filtres : q, category_id, vendor_id, min, max, in_stock, sort, promo.
     */
    public static function search(array $f, int $page = 1, int $perPage = 12): array
    {
        [$where, $params] = self::filters($f);
        $total = (int) Database::value(
            'SELECT COUNT(*) FROM products p JOIN users u ON u.id = p.vendor_id WHERE ' . $where,
            $params
        );
        $order = match ($f['sort'] ?? 'recent') {
            'prix-asc' => 'p.price ASC, p.id DESC',
            'prix-desc' => 'p.price DESC, p.id DESC',
            'nom' => 'p.name ASC',
            default => 'p.created_at DESC, p.id DESC',
        };
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $params['lim'] = $perPage;
        $params['off'] = ($page - 1) * $perPage;
        $items = Database::all(self::BASE_SELECT . " WHERE $where ORDER BY $order LIMIT :lim OFFSET :off", $params);
        return ['items' => PricingService::decorate($items), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    private static function filters(array $f): array
    {
        $where = [self::PUBLIC_WHERE];
        $params = [];
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = '(p.name LIKE :q1 OR p.description LIKE :q2)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if (!empty($f['category_id'])) {
            $where[] = 'p.category_id = :cat';
            $params['cat'] = (int) $f['category_id'];
        }
        if (!empty($f['vendor_id'])) {
            $where[] = 'p.vendor_id = :vendor';
            $params['vendor'] = (int) $f['vendor_id'];
        }
        if (isset($f['min']) && $f['min'] !== '' && is_numeric($f['min'])) {
            $where[] = 'p.price >= :min';
            $params['min'] = (float) $f['min'];
        }
        if (isset($f['max']) && $f['max'] !== '' && is_numeric($f['max'])) {
            $where[] = 'p.price <= :max';
            $params['max'] = (float) $f['max'];
        }
        if (!empty($f['in_stock'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($f['ids'])) {
            [$in, $inParams] = Database::in($f['ids'], 'id');
            $where[] = "p.id IN ($in)";
            $params += $inParams;
        }
        return [implode(' AND ', $where), $params];
    }

    public static function latest(int $limit = 8): array
    {
        return PricingService::decorate(Database::all(
            self::BASE_SELECT . ' WHERE ' . self::PUBLIC_WHERE . ' ORDER BY p.created_at DESC, p.id DESC LIMIT :l',
            ['l' => $limit]
        ));
    }

    public static function findPublic(int $id): ?array
    {
        $row = Database::first(self::BASE_SELECT . ' WHERE p.id = :id AND ' . self::PUBLIC_WHERE, ['id' => $id]);
        return $row ? PricingService::decorate([$row])[0] : null;
    }

    /** Produit sans filtre de visibilité (espaces vendeur / admin). */
    public static function find(int $id): ?array
    {
        return Database::first(self::BASE_SELECT . ' WHERE p.id = :id', ['id' => $id]);
    }

    public static function findOwned(int $id, int $vendorId): ?array
    {
        return Database::first(self::BASE_SELECT . ' WHERE p.id = :id AND p.vendor_id = :v', ['id' => $id, 'v' => $vendorId]);
    }

    public static function images(int $productId): array
    {
        return Database::all('SELECT * FROM product_images WHERE product_id = :p ORDER BY position, id', ['p' => $productId]);
    }

    public static function similar(array $product, int $limit = 4): array
    {
        return PricingService::decorate(Database::all(
            self::BASE_SELECT . ' WHERE ' . self::PUBLIC_WHERE . ' AND p.id <> :id
              AND (p.category_id <=> :cat OR p.vendor_id = :v)
              ORDER BY (p.category_id <=> :cat2) DESC, p.created_at DESC LIMIT :l',
            ['id' => (int) $product['id'], 'cat' => $product['category_id'], 'cat2' => $product['category_id'], 'v' => (int) $product['vendor_id'], 'l' => $limit]
        ));
    }

    /** Liste pour les espaces vendeur/admin, filtrable par statut et recherche. */
    public static function manage(?int $vendorId, string $q = '', string $status = '', int $page = 1, int $perPage = 20): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($vendorId !== null) {
            $where[] = 'p.vendor_id = :v';
            $params['v'] = $vendorId;
        }
        if ($q !== '') {
            $where[] = '(p.name LIKE :q1 OR vp.shop_name LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if (in_array($status, ['active', 'draft', 'archived'], true)) {
            $where[] = 'p.status = :st';
            $params['st'] = $status;
        } elseif ($status === 'rupture') {
            $where[] = 'p.stock = 0 AND p.status = \'active\'';
        }
        $w = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM products p LEFT JOIN vendor_profiles vp ON vp.user_id = p.vendor_id WHERE $w", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $params['lim'] = $perPage;
        $params['off'] = ($page - 1) * $perPage;
        $items = Database::all(self::BASE_SELECT . " WHERE $w ORDER BY p.updated_at DESC, p.id DESC LIMIT :lim OFFSET :off", $params);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function hasOrders(int $id): bool
    {
        return (bool) Database::value('SELECT 1 FROM order_items WHERE product_id = :id LIMIT 1', ['id' => $id]);
    }
}
