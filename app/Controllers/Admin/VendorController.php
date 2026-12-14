<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Category;
use App\Services\Notifier;
use RuntimeException;

final class VendorController extends Controller
{
    public function index(): string
    {
        $status = (string) Request::query('statut', '');
        $q = mb_substr(Request::query('q', ''), 0, 100);
        $where = "u.role = 'vendor'";
        $params = [];
        if (in_array($status, ['active', 'pending', 'suspended'], true)) {
            $where .= ' AND u.status = :s';
            $params['s'] = $status;
        }
        if ($q !== '') {
            $where .= ' AND (u.name LIKE :q1 OR vp.shop_name LIKE :q2 OR u.email LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $vendors = Database::all(
            "SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, vp.shop_name, vp.city, vp.is_featured, vp.avatar_path,
                    (SELECT COUNT(*) FROM products p WHERE p.vendor_id = u.id AND p.status = 'active') AS product_count,
                    (SELECT COALESCE(SUM(oi.line_total), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.vendor_id = u.id AND o.status <> 'cancelled') AS revenue
             FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE $where
             ORDER BY FIELD(u.status, 'pending', 'active', 'suspended'), vp.shop_name",
            $params
        );
        $counts = Database::all("SELECT status, COUNT(*) AS n FROM users WHERE role = 'vendor' GROUP BY status");
        return $this->render('admin/vendors', [
            'title' => 'Vendeurs', 'vendors' => $vendors, 'status' => $status, 'q' => $q,
            'counts' => array_column($counts, 'n', 'status'),
        ], 'layouts/dashboard');
    }

    public function create(): string
    {
        return $this->render('admin/vendor-form', [
            'title' => 'Nouveau vendeur', 'vendor' => null, 'categories' => Category::all(), 'allowed' => [],
        ], 'layouts/dashboard');
    }

    private function rules(bool $creating): array
    {
        $rules = [
            'name' => 'required|min:2|max:120',
            'shop_name' => 'required|min:2|max:150',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'nni' => 'nni',
            'city' => 'max:80',
            'description' => 'max:2000',
        ];
        if ($creating) {
            $rules['password'] = 'required|password|confirmed';
        }
        return $rules;
    }

    public function store(): never
    {
        $data = $this->validate($this->rules(true), '/admin/vendeurs/nouveau');
        $email = strtolower($data['email']);
        $this->checkUnique($email, $data['nni'], 0, '/admin/vendeurs/nouveau');
        $avatar = $this->avatar(null, '/admin/vendeurs/nouveau');
        $id = Database::transaction(function () use ($data, $email, $avatar) {
            $id = Database::insert('users', [
                'role' => 'vendor', 'status' => 'active', 'name' => $data['name'], 'email' => $email,
                'phone' => Validator::normalizePhone($data['phone']), 'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            Database::insert('vendor_profiles', [
                'user_id' => $id, 'shop_name' => $data['shop_name'], 'nni' => $data['nni'] !== '' ? $data['nni'] : null,
                'city' => $data['city'] !== '' ? $data['city'] : null, 'description' => $data['description'] !== '' ? $data['description'] : null,
                'avatar_path' => $avatar, 'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
                'approved_at' => date('Y-m-d H:i:s'), 'approved_by' => Auth::id(),
            ]);
            $this->syncCategories($id);
            return $id;
        });
        Notifier::log('vendor.created', 'user', $id, $data['shop_name']);
        $this->success('Boutique « ' . $data['shop_name'] . ' » créée.', '/admin/vendeurs');
    }

    public function edit(int $id): string
    {
        $vendor = Database::first(
            "SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at, u.legacy_source, vp.* FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id
             WHERE u.id = :id AND u.role = 'vendor'",
            ['id' => $id]
        );
        if (!$vendor) {
            $this->abort(404);
        }
        $allowed = array_map('intval', array_column(Database::all('SELECT category_id FROM vendor_categories WHERE vendor_id = :v', ['v' => $id]), 'category_id'));
        return $this->render('admin/vendor-form', [
            'title' => 'Boutique « ' . $vendor['shop_name'] . ' »', 'vendor' => $vendor, 'categories' => Category::all(), 'allowed' => $allowed,
        ], 'layouts/dashboard');
    }

    public function update(int $id): never
    {
        $vendor = Database::first("SELECT u.id, vp.avatar_path FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE u.id = :id AND u.role = 'vendor'", ['id' => $id]);
        if (!$vendor) {
            $this->abort(404);
        }
        $back = '/admin/vendeurs/' . $id . '/modifier';
        $data = $this->validate($this->rules(false), $back);
        $email = strtolower($data['email']);
        $this->checkUnique($email, $data['nni'], $id, $back);
        $avatar = $this->avatar($vendor['avatar_path'], $back);
        Database::transaction(function () use ($id, $data, $email, $avatar) {
            Database::update('users', ['name' => $data['name'], 'email' => $email, 'phone' => Validator::normalizePhone($data['phone'])], 'id = :id', ['id' => $id]);
            Database::update('vendor_profiles', [
                'shop_name' => $data['shop_name'], 'nni' => $data['nni'] !== '' ? $data['nni'] : null,
                'city' => $data['city'] !== '' ? $data['city'] : null, 'description' => $data['description'] !== '' ? $data['description'] : null,
                'avatar_path' => $avatar, 'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            ], 'user_id = :id', ['id' => $id]);
            $this->syncCategories($id);
        });
        Notifier::log('vendor.updated', 'user', $id, $data['shop_name']);
        $this->success('Boutique mise à jour.', $back);
    }

    /** Approbation d'une demande de boutique. */
    public function approve(int $id): never
    {
        $vendor = Database::first("SELECT u.id, u.name, u.email, vp.shop_name FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE u.id = :id AND u.role = 'vendor' AND u.status = 'pending'", ['id' => $id]);
        if (!$vendor) {
            $this->failure('Cette demande n\'est plus en attente.', '/admin/vendeurs');
        }
        Database::transaction(static function () use ($id) {
            Database::run("UPDATE users SET status = 'active' WHERE id = :id", ['id' => $id]);
            Database::run('UPDATE vendor_profiles SET approved_at = NOW(), approved_by = :a WHERE user_id = :id', ['a' => Auth::id(), 'id' => $id]);
        });
        Notifier::notify($id, 'vendor.approved', 'Votre boutique est approuvée', 'Vous pouvez maintenant publier vos produits.', '/vendeur/produits/nouveau');
        Mailer::send($vendor['email'], 'Votre boutique est approuvée', "Bonjour {$vendor['name']},\n\nVotre boutique « {$vendor['shop_name']} » est approuvée. Connectez-vous pour publier vos produits.\n\nSouq Arwahil");
        Notifier::log('vendor.approved', 'user', $id, $vendor['shop_name']);
        $this->success('Boutique « ' . $vendor['shop_name'] . ' » approuvée.', '/admin/vendeurs');
    }

    private function checkUnique(string $email, string $nni, int $ignoreId, string $back): void
    {
        if (Database::value('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => $ignoreId])) {
            back_with_errors(['email' => 'Cet e-mail est déjà utilisé.'], $back);
        }
        if ($nni !== '' && Database::value('SELECT user_id FROM vendor_profiles WHERE nni = :n AND user_id <> :id', ['n' => $nni, 'id' => $ignoreId])) {
            back_with_errors(['nni' => 'Ce NNI est déjà associé à une autre boutique.'], $back);
        }
    }

    private function avatar(?string $current, string $back): ?string
    {
        $file = Request::file('avatar');
        if (!$file) {
            return $current;
        }
        try {
            $path = Uploader::image($file, 'vendors', 800);
        } catch (RuntimeException $e) {
            back_with_errors(['avatar' => $e->getMessage()], $back);
        }
        Uploader::delete($current);
        return $path;
    }

    private function syncCategories(int $vendorId): void
    {
        Database::run('DELETE FROM vendor_categories WHERE vendor_id = :v', ['v' => $vendorId]);
        foreach ((array) ($_POST['categories'] ?? []) as $cid) {
            if (is_string($cid) && ctype_digit($cid) && Category::find((int) $cid)) {
                Database::insert('vendor_categories', ['vendor_id' => $vendorId, 'category_id' => (int) $cid]);
            }
        }
    }
}
