<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Services\Notifier;
use RuntimeException;

final class ShopController extends Controller
{
    public function edit(): string
    {
        $shop = Database::first(
            'SELECT u.name, u.email, u.phone, vp.* FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE u.id = :id',
            ['id' => Auth::id()]
        );
        $allowed = Database::all(
            'SELECT c.name FROM vendor_categories vc JOIN categories c ON c.id = vc.category_id WHERE vc.vendor_id = :v ORDER BY c.name',
            ['v' => Auth::id()]
        );
        return $this->render('vendor/shop', ['title' => 'Ma boutique', 'shop' => $shop, 'allowed' => $allowed], 'layouts/dashboard');
    }

    public function update(): never
    {
        $data = $this->validate([
            'name' => 'required|min:2|max:120',
            'shop_name' => 'required|min:2|max:150',
            'phone' => 'required|phone',
            'city' => 'required|max:80',
            'description' => 'required|min:30|max:2000',
        ], '/vendeur/boutique');
        $current = Database::first('SELECT avatar_path FROM vendor_profiles WHERE user_id = :id', ['id' => Auth::id()]);
        $avatar = $current['avatar_path'] ?? null;
        if ($file = Request::file('avatar')) {
            try {
                $avatar = Uploader::image($file, 'vendors', 800);
            } catch (RuntimeException $e) {
                back_with_errors(['avatar' => $e->getMessage()], '/vendeur/boutique');
            }
            Uploader::delete($current['avatar_path'] ?? null);
        }
        Database::transaction(static function () use ($data, $avatar) {
            Database::update('users', ['name' => $data['name'], 'phone' => Validator::normalizePhone($data['phone'])], 'id = :id', ['id' => Auth::id()]);
            Database::update('vendor_profiles', [
                'shop_name' => $data['shop_name'], 'city' => $data['city'], 'description' => $data['description'], 'avatar_path' => $avatar,
            ], 'user_id = :id', ['id' => Auth::id()]);
        });
        Notifier::log('shop.updated', 'user', Auth::id());
        $this->success('Votre boutique est mise à jour.', '/vendeur/boutique');
    }
}
