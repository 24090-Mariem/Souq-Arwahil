<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Services\OrderService;
use App\Services\Payment\PaymentRegistry;
use RuntimeException;

final class OrderController extends Controller
{
    public function index(): string
    {
        $status = (string) Request::query('statut', '');
        $payment = (string) Request::query('paiement', '');
        $q = mb_substr(Request::query('q', ''), 0, 60);
        $where = ['1 = 1'];
        $params = [];
        if (isset(OrderService::STATUS_LABELS[$status])) {
            $where[] = 'o.status = :s';
            $params['s'] = $status;
        }
        if (isset(OrderService::PAYMENT_LABELS[$payment])) {
            $where[] = 'o.payment_status = :p';
            $params['p'] = $payment;
        }
        if ($q !== '') {
            $where[] = '(o.reference LIKE :q1 OR u.name LIKE :q2 OR o.shipping_phone LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $orders = Database::all(
            'SELECT o.*, u.name AS client_name, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS units
             FROM orders o JOIN users u ON u.id = o.client_id WHERE ' . implode(' AND ', $where) . ' ORDER BY o.created_at DESC LIMIT 300',
            $params
        );
        return $this->render('admin/orders', [
            'title' => 'Commandes', 'orders' => $orders, 'status' => $status, 'payment' => $payment, 'q' => $q,
        ], 'layouts/dashboard');
    }

    public function show(int $id): string
    {
        $order = Database::first(
            'SELECT o.*, u.name AS client_name, u.email AS client_email, u.phone AS client_phone FROM orders o JOIN users u ON u.id = o.client_id WHERE o.id = :id',
            ['id' => $id]
        );
        if (!$order) {
            $this->abort(404);
        }
        return $this->render('admin/order', [
            'title' => 'Commande ' . $order['reference'],
            'order' => $order,
            'items' => OrderService::items($id),
            'history' => OrderService::history($id),
            'payments' => OrderService::payments($id),
            'next' => OrderService::TRANSITIONS[$order['status']],
            'methodLabel' => PaymentRegistry::label($order['payment_method']),
        ], 'layouts/dashboard');
    }

    public function status(int $id): never
    {
        try {
            OrderService::changeStatus($id, Request::str('status'), (int) Auth::id(), mb_substr(Request::str('comment'), 0, 255));
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/admin/commandes/' . $id);
        }
        $this->success('Statut de la commande mis à jour.', '/admin/commandes/' . $id);
    }

    public function payment(int $id): never
    {
        $decision = Request::str('decision');
        if (!in_array($decision, ['accept', 'reject'], true)) {
            $this->failure('Décision invalide.', '/admin/commandes/' . $id);
        }
        try {
            OrderService::verifyPayment($id, (int) Auth::id(), $decision === 'accept', mb_substr(Request::str('note'), 0, 255));
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/admin/commandes/' . $id);
        }
        $this->success($decision === 'accept' ? 'Paiement confirmé : la commande est marquée payée.' : 'Paiement refusé : le client est invité à le déclarer de nouveau.', '/admin/commandes/' . $id);
    }
}
