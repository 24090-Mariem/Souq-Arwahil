<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Models\Category;
use App\Models\Product;
use App\Services\Notifier;
use App\Services\ProductService;
use RuntimeException;

/** Le vendeur ne voit et ne modifie que ses propres produits (filtre vendor_id systématique). */
final class ProductController extends Controller
{
    private function owned(int $id): array
    {
        $product = Product::findOwned($id, (int) Auth::id());
        if (!$product) {
            $this->abort(404);
        }
        return $product;
    }

    public function index(): string
    {
        $q = mb_substr(Request::query('q', ''), 0, 100);
        $status = (string) Request::query('statut', '');
        return $this->render('vendor/products', [
            'title' => 'Mes produits',
            'result' => Product::manage((int) Auth::id(), $q, $status, max(1, (int) Request::query('page', '1'))),
            'q' => $q, 'status' => $status,
        ], 'layouts/dashboard');
    }

    public function create(): string
    {
        return $this->render('vendor/product-form', [
            'title' => 'Nouveau produit',
            'product' => null, 'images' => [],
            'categories' => Category::allowedFor((int) Auth::id()),
            'action' => '/vendeur/produits',
            'cancel' => '/vendeur/produits',
        ], 'layouts/dashboard');
    }

    public function store(): never
    {
        [$data, $errors] = ProductService::validateInput((int) Auth::id());
        if ($errors) {
            back_with_errors($errors, '/vendeur/produits/nouveau');
        }
        try {
            $id = ProductService::create((int) Auth::id(), $data);
        } catch (RuntimeException $e) {
            back_with_errors(['images' => $e->getMessage()], '/vendeur/produits/nouveau');
        }
        Notifier::log('product.created', 'product', $id, $data['name']);
        $this->success('Produit « ' . $data['name'] . ' » enregistré.', '/vendeur/produits');
    }

    public function edit(int $id): string
    {
        $product = $this->owned($id);
        return $this->render('vendor/product-form', [
            'title' => 'Modifier « ' . $product['name'] . ' »',
            'product' => $product, 'images' => Product::images($id),
            'categories' => Category::allowedFor((int) Auth::id()),
            'action' => '/vendeur/produits/' . $id,
            'cancel' => '/vendeur/produits',
            'imageDeleteBase' => '/vendeur/produits/' . $id . '/images/',
        ], 'layouts/dashboard');
    }

    public function update(int $id): never
    {
        $product = $this->owned($id);
        if ($product['status'] === 'archived') {
            $this->failure('Ce produit est archivé et ne peut plus être modifié.', '/vendeur/produits');
        }
        [$data, $errors] = ProductService::validateInput((int) Auth::id());
        if ($errors) {
            back_with_errors($errors, '/vendeur/produits/' . $id . '/modifier');
        }
        try {
            ProductService::update($id, $data);
        } catch (RuntimeException $e) {
            back_with_errors(['images' => $e->getMessage()], '/vendeur/produits/' . $id . '/modifier');
        }
        Notifier::log('product.updated', 'product', $id, $data['name']);
        $this->success('Modifications enregistrées.', '/vendeur/produits/' . $id . '/modifier');
    }

    public function stock(int $id): never
    {
        $this->owned($id);
        $stock = Request::str('stock');
        if (!preg_match('/^\d{1,6}$/', $stock) || (int) $stock > 100000) {
            $this->failure('Le stock doit être un nombre entier entre 0 et 100 000.');
        }
        Database::run('UPDATE products SET stock = :s WHERE id = :id AND vendor_id = :v', ['s' => (int) $stock, 'id' => $id, 'v' => Auth::id()]);
        Notifier::log('product.stock', 'product', $id, 'stock=' . (int) $stock);
        flash('success', 'Stock mis à jour.');
        back('/vendeur/produits');
    }

    public function destroy(int $id): never
    {
        $product = $this->owned($id);
        $result = ProductService::deleteOrArchive($id);
        Notifier::log('product.' . $result, 'product', $id, $product['name']);
        $this->success(
            $result === 'archived' ? 'Ce produit figure dans des commandes : il a été archivé (retiré de la vente) plutôt que supprimé.' : 'Produit supprimé.',
            '/vendeur/produits'
        );
    }

    public function deleteImage(int $id, int $image): never
    {
        $this->owned($id);
        try {
            ProductService::deleteImage($id, $image);
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/vendeur/produits/' . $id . '/modifier');
        }
        $this->success('Photo supprimée.', '/vendeur/produits/' . $id . '/modifier');
    }
}
