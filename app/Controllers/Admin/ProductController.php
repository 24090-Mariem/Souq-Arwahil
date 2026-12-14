<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Models\Category;
use App\Models\Product;
use App\Services\Notifier;
use App\Services\ProductService;
use RuntimeException;

/** Modération du catalogue : l'administration peut corriger, réattribuer, publier ou archiver tout produit. */
final class ProductController extends Controller
{
    public function index(): string
    {
        $q = mb_substr(Request::query('q', ''), 0, 100);
        $status = (string) Request::query('statut', '');
        return $this->render('admin/products', [
            'title' => 'Produits',
            'result' => Product::manage(null, $q, $status, max(1, (int) Request::query('page', '1'))),
            'q' => $q, 'status' => $status,
        ], 'layouts/dashboard');
    }

    public function edit(int $id): string
    {
        $product = Product::find($id);
        if (!$product) {
            $this->abort(404);
        }
        return $this->render('vendor/product-form', [
            'title' => 'Modifier « ' . $product['name'] . ' »',
            'product' => $product,
            'images' => Product::images($id),
            'categories' => Category::allowedFor((int) $product['vendor_id']),
            'vendors' => Database::all("SELECT u.id, vp.shop_name, u.status FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id WHERE u.role = 'vendor' ORDER BY vp.shop_name"),
            'action' => '/admin/produits/' . $id,
            'cancel' => '/admin/produits',
            'imageDeleteBase' => '/admin/produits/' . $id . '/images/',
            'adminMode' => true,
        ], 'layouts/dashboard');
    }

    public function update(int $id): never
    {
        $product = Product::find($id);
        if (!$product) {
            $this->abort(404);
        }
        $back = '/admin/produits/' . $id . '/modifier';
        $vendorId = Request::int('vendor_id', (int) $product['vendor_id']);
        if (!Database::value("SELECT id FROM users WHERE id = :id AND role = 'vendor'", ['id' => $vendorId])) {
            back_with_errors(['vendor_id' => 'Choisissez une boutique existante.'], $back);
        }
        if (Request::str('status') === 'archived') {
            $_POST['status'] = 'archived';
        }
        [$data, $errors] = ProductService::validateInput($vendorId);
        if (Request::str('status') === 'archived') {
            unset($errors['status']);
            $data['status'] = 'archived';
        }
        if ($errors) {
            back_with_errors($errors, $back);
        }
        try {
            ProductService::update($id, $data, $vendorId);
        } catch (RuntimeException $e) {
            back_with_errors(['images' => $e->getMessage()], $back);
        }
        Notifier::log('product.admin_updated', 'product', $id, $data['name'] . ' [' . $data['status'] . ']');
        if ($vendorId !== (int) $product['vendor_id']) {
            Notifier::notify($vendorId, 'product.assigned', 'Un produit a été rattaché à votre boutique', $data['name'], '/vendeur/produits/' . $id . '/modifier');
        }
        $this->success('Produit mis à jour.', $back);
    }

    public function deleteImage(int $id, int $image): never
    {
        try {
            ProductService::deleteImage($id, $image);
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/admin/produits/' . $id . '/modifier');
        }
        Notifier::log('product.image_deleted', 'product', $id);
        $this->success('Photo supprimée.', '/admin/produits/' . $id . '/modifier');
    }
}
