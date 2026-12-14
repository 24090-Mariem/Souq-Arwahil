<?php
declare(strict_types=1);

namespace App\Controllers\Account;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Services\OrderService;
use App\Services\Payment\PaymentRegistry;
use RuntimeException;

final class OrderController extends Controller
{
    public function index(): string
    {
        $orders = Database::all(
            'SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count
             FROM orders o WHERE o.client_id = :u ORDER BY o.created_at DESC',
            ['u' => Auth::id()]
        );
        return $this->render('account/orders', ['title' => 'Mes commandes', 'orders' => $orders], 'layouts/dashboard');
    }

    private function findOwn(int $id): array
    {
        $order = Database::first('SELECT * FROM orders WHERE id = :id AND client_id = :u', ['id' => $id, 'u' => Auth::id()]);
        if (!$order) {
            $this->abort(404); // pas de 403 : on ne révèle pas l'existence des commandes des autres
        }
        return $order;
    }

    public function show(int $id): string
    {
        $order = $this->findOwn($id);
        $method = PaymentRegistry::get($order['payment_method']);
        return $this->render('account/order', [
            'title' => 'Commande ' . $order['reference'],
            'order' => $order,
            'items' => OrderService::items($id),
            'history' => OrderService::history($id),
            'payments' => OrderService::payments($id),
            'method' => $method,
            'canDeclare' => $method && $method->requiresProof() && $order['status'] !== 'cancelled' && in_array($order['payment_status'], ['unpaid', 'failed'], true),
        ], 'layouts/dashboard');
    }

    public function cancel(int $id): never
    {
        $this->findOwn($id);
        try {
            OrderService::cancelByClient($id, (int) Auth::id());
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/compte/commandes/' . $id);
        }
        $this->success('Commande annulée.', '/compte/commandes/' . $id);
    }

    public function declarePayment(int $id): never
    {
        $this->findOwn($id);
        $data = ['transaction_ref' => Request::str('transaction_ref'), 'payer_phone' => Request::str('payer_phone')];
        $errors = Validator::make($data, ['transaction_ref' => 'required|min:4|max:60', 'payer_phone' => 'required|phone']);
        if (!$errors && !preg_match('/^[A-Za-z0-9\-\/ ]+$/', $data['transaction_ref'])) {
            $errors['transaction_ref'] = 'La référence ne peut contenir que des lettres, chiffres, tirets et barres obliques.';
        }
        if ($errors) {
            back_with_errors($errors, '/compte/commandes/' . $id);
        }
        $proof = null;
        if ($file = Request::file('proof')) {
            try {
                $proof = Uploader::image($file, 'proofs', 1400, true, 100);
            } catch (RuntimeException $e) {
                back_with_errors(['proof' => $e->getMessage()], '/compte/commandes/' . $id);
            }
        }
        try {
            OrderService::declarePayment($id, (int) Auth::id(), strtoupper($data['transaction_ref']), Validator::normalizePhone($data['payer_phone']), $proof);
        } catch (RuntimeException $e) {
            Uploader::delete($proof, true);
            $this->failure($e->getMessage(), '/compte/commandes/' . $id);
        }
        $this->success('Paiement déclaré. Nous le vérifions et vous prévenons dès sa confirmation.', '/compte/commandes/' . $id);
    }
}
