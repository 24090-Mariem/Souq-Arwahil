<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Product;
use App\Services\Notifier;

final class CatalogController extends Controller
{
    public function index(?array $category = null): string
    {
        $filters = [
            'q' => mb_substr(Request::query('q', ''), 0, 100),
            'category_id' => $category['id'] ?? (Request::query('categorie') !== null && ctype_digit((string) Request::query('categorie')) ? (int) Request::query('categorie') : null),
            'min' => Request::query('min', ''),
            'max' => Request::query('max', ''),
            'in_stock' => Request::query('dispo') === '1',
            'sort' => array_key_exists((string) Request::query('tri'), Product::SORTS) ? Request::query('tri') : 'recent',
        ];
        $result = Product::search($filters, max(1, (int) Request::query('page', '1')), (int) config('app.per_page', 12));
        $categories = Category::active();
        if ($category === null && $filters['category_id']) {
            foreach ($categories as $c) {
                if ((int) $c['id'] === (int) $filters['category_id']) {
                    $category = $c;
                }
            }
        }

        return $this->render('public/catalog', [
            'title' => $category ? $category['name'] : ($filters['q'] !== '' ? 'Recherche : ' . $filters['q'] : 'Catalogue'),
            'category' => $category,
            'categories' => $categories,
            'filters' => $filters,
            'result' => $result,
            'favoriteIds' => self::favoriteIds(),
        ]);
    }

    public function category(string $slug): string
    {
        $category = Category::findBySlug($slug);
        if (!$category) {
            $this->abort(404);
        }
        return $this->index($category);
    }

    public function show(int $id): string
    {
        $product = Product::findPublic($id);
        if (!$product) {
            $this->abort(404);
        }
        $reviews = Database::all(
            'SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = :p ORDER BY r.created_at DESC',
            ['p' => $id]
        );
        $canReview = false;
        if (Auth::is('client')) {
            $canReview = (bool) Database::value(
                "SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id
                 WHERE o.client_id = :c AND oi.product_id = :p AND o.status = 'delivered' LIMIT 1",
                ['c' => Auth::id(), 'p' => $id]
            ) && !array_filter($reviews, static fn ($r) => (int) $r['user_id'] === Auth::id());
        }
        $vendor = Database::first(
            'SELECT u.id, vp.shop_name, vp.avatar_path, vp.city, vp.description FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE u.id = :id',
            ['id' => (int) $product['vendor_id']]
        );

        return $this->render('public/product', [
            'title' => $product['name'],
            'metaDescription' => excerpt($product['description'] ?: $product['name'], 155),
            'product' => $product,
            'images' => Product::images($id),
            'similar' => Product::similar($product),
            'vendor' => $vendor,
            'reviews' => $reviews,
            'rating' => $reviews ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : null,
            'canReview' => $canReview,
            'isFavorite' => in_array($id, self::favoriteIds(), true),
        ]);
    }

    /** Avis réservé aux clients ayant reçu le produit (achat vérifié), un avis par produit. */
    public function review(int $id): never
    {
        $data = ['rating' => Request::str('rating'), 'comment' => Request::str('comment')];
        $errors = Validator::make($data, ['rating' => 'required|integer|min:1|max:5', 'comment' => 'max:1000']);
        if ($errors) {
            back_with_errors($errors, '/produit/' . $id);
        }
        $delivered = Database::value(
            "SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.client_id = :c AND oi.product_id = :p AND o.status = 'delivered' LIMIT 1",
            ['c' => Auth::id(), 'p' => $id]
        );
        if (!$delivered) {
            $this->failure('Vous pourrez donner votre avis après la livraison de ce produit.', '/produit/' . $id);
        }
        try {
            Database::insert('reviews', ['product_id' => $id, 'user_id' => Auth::id(), 'rating' => (int) $data['rating'], 'comment' => $data['comment'] !== '' ? $data['comment'] : null]);
        } catch (\PDOException) {
            $this->failure('Vous avez déjà donné votre avis sur ce produit.', '/produit/' . $id);
        }
        Notifier::log('review.created', 'product', $id);
        $this->success('Merci, votre avis est publié.', '/produit/' . $id . '#avis');
    }

    public function vendors(): string
    {
        $vendors = Database::all(
            "SELECT u.id, vp.shop_name, vp.avatar_path, vp.city, vp.description, vp.is_featured,
                    (SELECT COUNT(*) FROM products p WHERE p.vendor_id = u.id AND p.status = 'active') AS product_count
             FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id
             WHERE u.role = 'vendor' AND u.status = 'active'
             ORDER BY vp.is_featured DESC, product_count DESC, vp.shop_name"
        );
        return $this->render('public/vendors', ['title' => 'Artisans', 'vendors' => $vendors]);
    }

    public function vendor(int $id): string
    {
        $vendor = Database::first(
            "SELECT u.id, u.created_at, vp.* FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id
             WHERE u.id = :id AND u.role = 'vendor' AND u.status = 'active'",
            ['id' => $id]
        );
        if (!$vendor) {
            $this->abort(404);
        }
        $result = Product::search(['vendor_id' => $id, 'sort' => 'recent'], max(1, (int) Request::query('page', '1')), 12);
        return $this->render('public/vendor', [
            'title' => $vendor['shop_name'],
            'metaDescription' => excerpt($vendor['description'] ?: 'Boutique ' . $vendor['shop_name'], 155),
            'vendor' => $vendor,
            'result' => $result,
            'favoriteIds' => self::favoriteIds(),
        ]);
    }

    public function offers(): string
    {
        $promotions = Database::all(
            'SELECT pr.*, c.name AS category_name, c.slug AS category_slug, p.name AS product_name FROM promotions pr
             LEFT JOIN categories c ON c.id = pr.category_id LEFT JOIN products p ON p.id = pr.product_id
             WHERE pr.is_active = 1 AND (pr.starts_at IS NULL OR pr.starts_at <= CURDATE()) AND (pr.ends_at IS NULL OR pr.ends_at >= CURDATE())
             ORDER BY pr.discount_percent IS NULL, pr.discount_percent DESC, pr.id DESC'
        );
        $discounted = array_values(array_filter(
            Product::search(['sort' => 'recent'], 1, 48)['items'],
            static fn ($p) => $p['discount_percent'] > 0
        ));
        return $this->render('public/offers', [
            'title' => 'Offres',
            'promotions' => $promotions,
            'discounted' => $discounted,
            'favoriteIds' => self::favoriteIds(),
        ]);
    }

    public static function favoriteIds(): array
    {
        if (!Auth::is('client')) {
            return [];
        }
        return array_map('intval', array_column(Database::all('SELECT product_id FROM favorites WHERE user_id = :u', ['u' => Auth::id()]), 'product_id'));
    }
}
