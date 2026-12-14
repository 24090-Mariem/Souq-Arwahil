<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    /** Catégories actives avec le nombre de produits en vente. */
    public static function active(): array
    {
        return Database::all(
            "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 'active') AS product_count
             FROM categories c WHERE c.is_active = 1 ORDER BY c.position, c.name"
        );
    }

    public static function all(): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
             FROM categories c ORDER BY c.position, c.name'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::first('SELECT * FROM categories WHERE id = :id', ['id' => $id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::first('SELECT * FROM categories WHERE slug = :s AND is_active = 1', ['s' => $slug]);
    }

    /** Catégories qu'un vendeur peut utiliser (aucune restriction définie = toutes les actives). */
    public static function allowedFor(int $vendorId): array
    {
        $restricted = Database::all(
            'SELECT c.* FROM categories c JOIN vendor_categories vc ON vc.category_id = c.id
             WHERE vc.vendor_id = :v AND c.is_active = 1 ORDER BY c.position, c.name',
            ['v' => $vendorId]
        );
        return $restricted ?: Database::all('SELECT * FROM categories WHERE is_active = 1 ORDER BY position, name');
    }

    public static function uniqueSlug(string $name, int $ignoreId = 0): string
    {
        $base = slugify($name);
        $slug = $base;
        $i = 2;
        while (Database::value('SELECT id FROM categories WHERE slug = :s AND id <> :id', ['s' => $slug, 'id' => $ignoreId])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
