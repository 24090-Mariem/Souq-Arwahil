<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Category;
use App\Models\Product;

final class HomeController extends Controller
{
    public function index(): string
    {
        $slides = Database::all('SELECT * FROM home_slides WHERE is_active = 1 ORDER BY position, id LIMIT 6');
        $promotions = Database::all(
            'SELECT * FROM promotions WHERE is_active = 1
               AND (starts_at IS NULL OR starts_at <= CURDATE()) AND (ends_at IS NULL OR ends_at >= CURDATE())
             ORDER BY id DESC LIMIT 3'
        );
        $artisans = Database::all(
            "SELECT u.id, vp.shop_name, vp.avatar_path, vp.city, vp.description,
                    (SELECT COUNT(*) FROM products p WHERE p.vendor_id = u.id AND p.status = 'active') AS product_count
             FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id
             WHERE u.role = 'vendor' AND u.status = 'active' AND vp.is_featured = 1
             ORDER BY vp.shop_name LIMIT 4"
        );

        return $this->render('public/home', [
            'title' => null,
            'slides' => $slides,
            'categories' => array_values(array_filter(Category::active(), static fn ($c) => (int) $c['product_count'] > 0 || $c['image_path'])),
            'latest' => Product::latest(8),
            'promotions' => $promotions,
            'artisans' => $artisans,
            'metaDescription' => 'Marketplace de l\'artisanat mauritanien : melhfa, deraa, bijoux, objets traditionnels vendus directement par les artisans.',
        ]);
    }
}
