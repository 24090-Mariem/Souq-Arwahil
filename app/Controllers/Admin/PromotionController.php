<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Category;
use App\Services\Notifier;
use RuntimeException;

final class PromotionController extends Controller
{
    public function index(): string
    {
        return $this->render('admin/promotions', [
            'title' => 'Offres promotionnelles',
            'promotions' => Database::all(
                'SELECT pr.*, c.name AS category_name, p.name AS product_name FROM promotions pr
                 LEFT JOIN categories c ON c.id = pr.category_id LEFT JOIN products p ON p.id = pr.product_id ORDER BY pr.id DESC'
            ),
            'categories' => Category::all(),
            'products' => Database::all("SELECT id, name FROM products WHERE status = 'active' ORDER BY name"),
        ], 'layouts/dashboard');
    }

    private function input(): array
    {
        $data = [
            'title' => Request::str('title'), 'description' => Request::str('description'), 'scope' => Request::str('scope'),
            'discount_percent' => Request::str('discount_percent'), 'category_id' => Request::str('category_id'),
            'product_id' => Request::str('product_id'), 'starts_at' => Request::str('starts_at'), 'ends_at' => Request::str('ends_at'),
        ];
        $errors = Validator::make($data, [
            'title' => 'required|min:3|max:150', 'description' => 'max:1000', 'scope' => 'required|in:banner,all,category,product',
            'discount_percent' => 'integer|min:1|max:90', 'starts_at' => 'date', 'ends_at' => 'date',
        ]);
        if ($data['scope'] !== 'banner' && $data['discount_percent'] === '') {
            $errors['discount_percent'] = 'Indiquez le pourcentage de remise (1 à 90 %).';
        }
        if ($data['scope'] === 'category' && !Category::find((int) $data['category_id'])) {
            $errors['category_id'] = 'Choisissez la catégorie concernée.';
        }
        if ($data['scope'] === 'product' && !Database::value('SELECT id FROM products WHERE id = :id', ['id' => (int) $data['product_id']])) {
            $errors['product_id'] = 'Choisissez le produit concerné.';
        }
        if ($data['starts_at'] !== '' && $data['ends_at'] !== '' && $data['ends_at'] < $data['starts_at']) {
            $errors['ends_at'] = 'La date de fin doit suivre la date de début.';
        }
        if ($errors) {
            back_with_errors($errors, '/admin/offres');
        }
        return [
            'title' => $data['title'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'scope' => $data['scope'],
            'discount_percent' => $data['scope'] === 'banner' ? null : (int) $data['discount_percent'],
            'category_id' => $data['scope'] === 'category' ? (int) $data['category_id'] : null,
            'product_id' => $data['scope'] === 'product' ? (int) $data['product_id'] : null,
            'starts_at' => $data['starts_at'] !== '' ? $data['starts_at'] : null,
            'ends_at' => $data['ends_at'] !== '' ? $data['ends_at'] : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function image(?string $current): ?string
    {
        if (isset($_POST['remove_image'])) {
            Uploader::delete($current);
            $current = null;
        }
        if ($file = Request::file('image')) {
            try {
                $path = Uploader::image($file, 'promotions', 1400);
            } catch (RuntimeException $e) {
                back_with_errors(['image' => $e->getMessage()], '/admin/offres');
            }
            Uploader::delete($current);
            return $path;
        }
        return $current;
    }

    public function store(): never
    {
        $data = $this->input();
        $data['image_path'] = $this->image(null);
        $id = Database::insert('promotions', $data);
        Notifier::log('promotion.created', 'promotion', $id, $data['title']);
        $this->success('Offre « ' . $data['title'] . ' » créée.', '/admin/offres');
    }

    public function update(int $id): never
    {
        $promo = Database::first('SELECT * FROM promotions WHERE id = :id', ['id' => $id]);
        if (!$promo) {
            $this->abort(404);
        }
        $data = $this->input();
        $data['image_path'] = $this->image($promo['image_path']);
        Database::update('promotions', $data, 'id = :id', ['id' => $id]);
        Notifier::log('promotion.updated', 'promotion', $id, $data['title']);
        $this->success('Offre mise à jour.', '/admin/offres');
    }

    public function destroy(int $id): never
    {
        $promo = Database::first('SELECT * FROM promotions WHERE id = :id', ['id' => $id]);
        if (!$promo) {
            $this->abort(404);
        }
        Database::run('DELETE FROM promotions WHERE id = :id', ['id' => $id]);
        Uploader::delete($promo['image_path']);
        Notifier::log('promotion.deleted', 'promotion', $id, $promo['title']);
        $this->success('Offre supprimée.', '/admin/offres');
    }
}
