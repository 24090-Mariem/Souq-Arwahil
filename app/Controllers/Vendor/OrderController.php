<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Services\OrderService;
use RuntimeException;

/** Commandes reçues : le vendeur ne voit que ses lignes et les coordonnées de livraison utiles. */
final class OrderController extends Controller
{
    public function index(): string
    {
        $filter = (string) Request::query('statut', '');
        $where = 'oi.vendor_id = :v';
        $params = ['v' => Auth::id()];
        if (isset(OrderService::STATUS_LABELS[$filter])) {
            $where .= ' AND o.status = :s';
            $params['s'] = $filter;
        }
        $orders = Database::all(
            "SELECT o.id, o.reference, o.created_at, o.status, o.payment_status, o.shipping_city,
                    SUM(oi.quantity) AS units, SUM(oi.line_total) AS amount, MIN(oi.vendor_status) AS vendor_status
             FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE $where
             GROUP BY o.id ORDER BY o.created_at DESC LIMIT 200",
            $params
        );
        return $this->render('vendor/orders', ['title' => 'Commandes reçues', 'orders' => $orders, 'filter' => $filter], 'layouts/dashboard');
    }

    public function show(int $id): string
    {
        $items = OrderService::items($id, (int) Auth::id());
        if (!$items) {
            $this->abort(404);
        }
        $order = Database::first(
            'SELECT id, reference, status, payment_status, payment_method, created_at, shipping_name, shipping_phone, shipping_city, shipping_address, note
             FROM orders WHERE id = :id',
            ['id' => $id]
        );
        $current = null;
        foreach ($items as $i) {
            if ($i['vendor_status'] !== 'cancelled') {
                $current = $i['vendor_status'];
            }
        }
        return $this->render('vendor/order', [
            'title' => 'Commande ' . $order['reference'],
            'order' => $order,
            'items' => $items,
            'vendorStatus' => $current ?? 'cancelled',
            'next' => OrderService::VENDOR_TRANSITIONS[$current ?? 'cancelled'][0] ?? null,
        ], 'layouts/dashboard');
    }

    public function advance(int $id): never
    {
        try {
            OrderService::vendorAdvance($id, (int) Auth::id(), Request::str('status'));
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/vendeur/commandes/' . $id);
        }
        $this->success('Statut de préparation mis à jour.', '/vendeur/commandes/' . $id);
    }
}
