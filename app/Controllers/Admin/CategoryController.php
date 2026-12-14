<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Models\Category;
use App\Services\Notifier;
use RuntimeException;

final class CategoryController extends Controller
{
    public function index(): string
    {
        return $this->render('admin/categories', ['title' => 'Catégories', 'categories' => Category::all()], 'layouts/dashboard');
    }

    private function input(int $ignoreId): array
    {
        $data = $this->validate(['name' => 'required|min:2|max:100', 'description' => 'max:2000', 'position' => 'integer|max:999'], '/admin/categories');
        if (Database::value('SELECT id FROM categories WHERE name = :n AND id <> :id', ['n' => $data['name'], 'id' => $ignoreId])) {
            back_with_errors(['name' => 'Une catégorie porte déjà ce nom.'], '/admin/categories');
        }
        return $data;
    }

    public function store(): never
    {
        $data = $this->input(0);
        $image = null;
        if ($file = Request::file('image')) {
            try {
                $image = Uploader::image($file, 'categories', 1000);
            } catch (RuntimeException $e) {
                back_with_errors(['image' => $e->getMessage()], '/admin/categories');
            }
        }
        $id = Database::insert('categories', [
            'name' => $data['name'], 'slug' => Category::uniqueSlug($data['name']), 'description' => $data['description'] !== '' ? $data['description'] : null,
            'image_path' => $image, 'position' => (int) $data['position'], 'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);
        Notifier::log('category.created', 'category', $id, $data['name']);
        $this->success('Catégorie « ' . $data['name'] . ' » créée.', '/admin/categories');
    }

    public function update(int $id): never
    {
        $category = Category::find($id);
        if (!$category) {
            $this->abort(404);
        }
        $data = $this->input($id);
        $image = $category['image_path'];
        if ($file = Request::file('image')) {
            try {
                $image = Uploader::image($file, 'categories', 1000);
            } catch (RuntimeException $e) {
                back_with_errors(['image' => $e->getMessage()], '/admin/categories');
            }
            Uploader::delete($category['image_path']);
        }
        Database::update('categories', [
            'name' => $data['name'], 'slug' => Category::uniqueSlug($data['name'], $id), 'description' => $data['description'] !== '' ? $data['description'] : null,
            'image_path' => $image, 'position' => (int) $data['position'], 'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ], 'id = :id', ['id' => $id]);
        Notifier::log('category.updated', 'category', $id, $data['name']);
        $this->success('Catégorie mise à jour.', '/admin/categories');
    }

    public function destroy(int $id): never
    {
        $category = Category::find($id);
        if (!$category) {
            $this->abort(404);
        }
        $count = (int) Database::value('SELECT COUNT(*) FROM products WHERE category_id = :id', ['id' => $id]);
        if ($count > 0) {
            $this->failure("Cette catégorie contient $count produit(s). Déplacez-les ou désactivez la catégorie au lieu de la supprimer.", '/admin/categories');
        }
        Database::run('DELETE FROM categories WHERE id = :id', ['id' => $id]);
        Uploader::delete($category['image_path']);
        Notifier::log('category.deleted', 'category', $id, $category['name']);
        $this->success('Catégorie supprimée.', '/admin/categories');
    }
}
