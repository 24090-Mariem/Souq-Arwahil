<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Product;
use RuntimeException;

/** Création / modification de produits, partagée par l'espace vendeur et l'administration. */
final class ProductService
{
    public const MAX_IMAGES = 6;

    /**
     * Valide la saisie. $vendorId = vendeur propriétaire (contrôle des catégories autorisées).
     * @return array{0: array, 1: array} [données, erreurs]
     */
    public static function validateInput(int $vendorId): array
    {
        $data = [
            'name' => Request::str('name'),
            'description' => Request::str('description'),
            'price' => str_replace([' ', ','], ['', '.'], Request::str('price')),
            'stock' => Request::str('stock'),
            'category_id' => Request::str('category_id'),
            'status' => Request::str('status', 'active'),
        ];
        $errors = Validator::make($data, [
            'name' => 'required|min:2|max:150',
            'description' => 'required|min:10|max:5000',
            'price' => 'required|numeric|min:1|max:100000000',
            'stock' => 'required|integer|min:0|max:100000',
            'category_id' => 'required|integer',
            'status' => 'required|in:active,draft',
        ]);
        if (!isset($errors['category_id'])) {
            $allowed = array_map('intval', array_column(Category::allowedFor($vendorId), 'id'));
            if (!in_array((int) $data['category_id'], $allowed, true)) {
                $errors['category_id'] = 'Cette catégorie n\'est pas autorisée pour cette boutique.';
            }
        }
        return [$data, $errors];
    }

    /** Enregistre les nouvelles images envoyées (input images[]). */
    public static function storeImages(int $productId): array
    {
        $files = Request::files('images');
        $count = (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = :p', ['p' => $productId]);
        if ($count + count($files) > self::MAX_IMAGES) {
            throw new RuntimeException('Un produit peut avoir ' . self::MAX_IMAGES . ' photos au maximum.');
        }
        $saved = [];
        try {
            foreach ($files as $file) {
                $saved[] = Uploader::image($file, 'products', 1600, false, 300);
            }
        } catch (RuntimeException $e) {
            foreach ($saved as $path) {
                Uploader::delete($path);
            }
            throw $e;
        }
        foreach ($saved as $i => $path) {
            Database::insert('product_images', ['product_id' => $productId, 'path' => $path, 'position' => $count + $i]);
        }
        return $saved;
    }

    public static function create(int $vendorId, array $data): int
    {
        if (!Request::files('images')) {
            throw new RuntimeException('Ajoutez au moins une photo du produit.');
        }
        return Database::transaction(static function () use ($vendorId, $data) {
            $id = Database::insert('products', [
                'vendor_id' => $vendorId, 'category_id' => (int) $data['category_id'], 'name' => $data['name'],
                'slug' => slugify($data['name']), 'description' => $data['description'], 'price' => (float) $data['price'],
                'stock' => (int) $data['stock'], 'status' => $data['status'],
            ]);
            self::storeImages($id);
            return $id;
        });
    }

    public static function update(int $productId, array $data, ?int $newVendorId = null): void
    {
        Database::transaction(static function () use ($productId, $data, $newVendorId) {
            $fields = [
                'category_id' => (int) $data['category_id'], 'name' => $data['name'], 'slug' => slugify($data['name']),
                'description' => $data['description'], 'price' => (float) $data['price'], 'stock' => (int) $data['stock'],
                'status' => $data['status'],
            ];
            if ($newVendorId !== null) {
                $fields['vendor_id'] = $newVendorId;
            }
            Database::update('products', $fields, 'id = :id', ['id' => $productId]);
            self::storeImages($productId);
            if (!Database::value('SELECT id FROM product_images WHERE product_id = :p', ['p' => $productId])) {
                throw new RuntimeException('Un produit doit avoir au moins une photo.');
            }
        });
    }

    public static function deleteImage(int $productId, int $imageId): void
    {
        $count = (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = :p', ['p' => $productId]);
        $image = Database::first('SELECT * FROM product_images WHERE id = :id AND product_id = :p', ['id' => $imageId, 'p' => $productId]);
        if (!$image) {
            throw new RuntimeException('Photo introuvable.');
        }
        if ($count <= 1) {
            throw new RuntimeException('Un produit doit garder au moins une photo. Ajoutez-en une autre avant de supprimer celle-ci.');
        }
        Database::run('DELETE FROM product_images WHERE id = :id', ['id' => $imageId]);
        Uploader::delete($image['path']);
    }

    /** Supprime définitivement un produit jamais commandé ; sinon l'archive (historique des commandes préservé). */
    public static function deleteOrArchive(int $productId): string
    {
        if (Product::hasOrders($productId)) {
            Database::run("UPDATE products SET status = 'archived' WHERE id = :id", ['id' => $productId]);
            return 'archived';
        }
        $images = Product::images($productId);
        Database::run('DELETE FROM products WHERE id = :id', ['id' => $productId]);
        foreach ($images as $img) {
            Uploader::delete($img['path']);
        }
        return 'deleted';
    }
}
