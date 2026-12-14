<?php
declare(strict_types=1);

namespace App\Controllers\Account;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Services\PricingService;

final class FavoriteController extends Controller
{
    public function index(): string
    {
        $items = PricingService::decorate(Database::all(
            "SELECT p.*, vp.shop_name, c.name AS category_name, u.status AS vendor_status,
                    (SELECT pi.path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position, pi.id LIMIT 1) AS image
             FROM favorites f JOIN products p ON p.id = f.product_id JOIN users u ON u.id = p.vendor_id
             LEFT JOIN vendor_profiles vp ON vp.user_id = p.vendor_id LEFT JOIN categories c ON c.id = p.category_id
             WHERE f.user_id = :u ORDER BY f.created_at DESC",
            ['u' => Auth::id()]
        ));
        return $this->render('account/favorites', ['title' => 'Mes favoris', 'items' => $items], 'layouts/dashboard');
    }

    public function toggle(): string
    {
        $pid = Request::int('product_id');
        $exists = Database::value("SELECT id FROM products WHERE id = :id AND status = 'active'", ['id' => $pid]);
        if (!$exists) {
            return Request::wantsJson() ? $this->json(['ok' => false, 'message' => 'Produit introuvable.'], 404) : $this->failure('Produit introuvable.');
        }
        $deleted = Database::run('DELETE FROM favorites WHERE user_id = :u AND product_id = :p', ['u' => Auth::id(), 'p' => $pid])->rowCount();
        if (!$deleted) {
            Database::insert('favorites', ['user_id' => Auth::id(), 'product_id' => $pid]);
        }
        $message = $deleted ? 'Retiré de vos favoris.' : 'Ajouté à vos favoris.';
        if (Request::wantsJson()) {
            return $this->json(['ok' => true, 'favorite' => !$deleted, 'message' => $message]);
        }
        flash('success', $message);
        back('/compte/favoris');
    }
}
