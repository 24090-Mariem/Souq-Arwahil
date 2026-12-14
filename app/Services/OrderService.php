<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Services\Payment\PaymentRegistry;
use RuntimeException;

/**
 * Cycle de vie des commandes.
 *
 * Statut de commande :  pending → confirmed → processing → shipped → delivered
 *                       pending / confirmed / processing → cancelled (stock restitué)
 * Statut de paiement :  unpaid → pending_verification → paid | failed
 *                       (paid uniquement après vérification d'un administrateur)
 * Statut vendeur (par ligne) : pending → preparing → shipped
 */
final class OrderService
{
    public const STATUS_LABELS = [
        'pending' => 'En attente de confirmation',
        'confirmed' => 'Confirmée',
        'processing' => 'En préparation',
        'shipped' => 'Expédiée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    public const PAYMENT_LABELS = [
        'unpaid' => 'Non payée',
        'pending_verification' => 'Paiement à vérifier',
        'paid' => 'Payée',
        'failed' => 'Paiement refusé',
        'refunded' => 'Remboursée',
    ];

    public const VENDOR_LABELS = [
        'pending' => 'À préparer',
        'preparing' => 'En préparation',
        'shipped' => 'Expédié',
        'cancelled' => 'Annulé',
    ];

    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public const VENDOR_TRANSITIONS = [
        'pending' => ['preparing'],
        'preparing' => ['shipped'],
        'shipped' => [],
        'cancelled' => [],
    ];

    /**
     * Crée la commande à partir du panier, dans une transaction :
     * verrouillage des produits, contrôle du stock, prix recalculés côté serveur,
     * décrément du stock, historique, notifications.
     * Le jeton de validation (unique en base) empêche toute commande en double.
     */
    public static function placeOrder(int $clientId, array $shipping, string $paymentCode, string $checkoutToken): array
    {
        $method = PaymentRegistry::available()[$paymentCode] ?? null;
        if (!$method) {
            throw new RuntimeException('Choisissez un moyen de paiement disponible.');
        }
        $existing = Database::first('SELECT id, reference FROM orders WHERE checkout_token = :t', ['t' => $checkoutToken]);
        if ($existing) {
            return $existing; // double soumission : on renvoie la commande déjà créée
        }

        $cart = Database::all('SELECT product_id, quantity FROM cart_items WHERE user_id = :u', ['u' => $clientId]);
        if (!$cart) {
            throw new RuntimeException('Votre panier est vide.');
        }

        $order = Database::transaction(static function () use ($clientId, $shipping, $method, $checkoutToken, $cart) {
            $qtyById = array_column($cart, 'quantity', 'product_id');
            [$in, $params] = Database::in(array_keys($qtyById), 'id');
            $products = Database::all(
                "SELECT p.id, p.name, p.price, p.stock, p.category_id, p.vendor_id, p.status, u.status AS vendor_status
                 FROM products p JOIN users u ON u.id = p.vendor_id
                 WHERE p.id IN ($in) ORDER BY p.id FOR UPDATE",
                $params
            );
            if (count($products) !== count($qtyById)) {
                throw new RuntimeException('Un article de votre panier n\'existe plus. Vérifiez votre panier.');
            }

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $lines = [];
            foreach ($products as $p) {
                $qty = (int) $qtyById[$p['id']];
                if ($p['status'] !== 'active' || $p['vendor_status'] !== 'active') {
                    throw new RuntimeException('« ' . $p['name'] . ' » n\'est plus en vente. Retirez-le du panier.');
                }
                if ($qty < 1 || $qty > (int) $p['stock']) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $p['name'] . ' » (disponible : ' . (int) $p['stock'] . ').');
                }
                $pct = PricingService::discountFor((int) $p['id'], $p['category_id'] !== null ? (int) $p['category_id'] : null);
                $unit = PricingService::finalPrice((float) $p['price'], $pct);
                $subtotal += (float) $p['price'] * $qty;
                $discountTotal += ((float) $p['price'] - $unit) * $qty;
                $lines[] = [
                    'product_id' => (int) $p['id'], 'vendor_id' => (int) $p['vendor_id'], 'product_name' => $p['name'],
                    'unit_price' => $unit, 'discount_percent' => $pct, 'quantity' => $qty, 'line_total' => round($unit * $qty, 2),
                ];
            }
            $shippingFee = max(0, (float) \App\Models\Setting::get('shipping_fee', '0'));
            $total = round($subtotal - $discountTotal + $shippingFee, 2);

            $orderId = Database::insert('orders', [
                'reference' => 'TMP-' . bin2hex(random_bytes(6)),
                'client_id' => $clientId,
                'status' => 'pending',
                'payment_method' => $method->code(),
                'payment_status' => 'unpaid',
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'shipping_total' => $shippingFee,
                'total' => $total,
                'shipping_name' => $shipping['name'],
                'shipping_phone' => $shipping['phone'],
                'shipping_city' => $shipping['city'],
                'shipping_address' => $shipping['address'],
                'note' => $shipping['note'] !== '' ? $shipping['note'] : null,
                'checkout_token' => $checkoutToken,
            ]);
            $reference = sprintf('SA-%s-%05d', date('ym'), $orderId);
            Database::run('UPDATE orders SET reference = :r WHERE id = :id', ['r' => $reference, 'id' => $orderId]);

            foreach ($lines as $line) {
                Database::insert('order_items', $line + ['order_id' => $orderId]);
                $updated = Database::run(
                    'UPDATE products SET stock = stock - :q WHERE id = :id AND stock >= :q2',
                    ['q' => $line['quantity'], 'id' => $line['product_id'], 'q2' => $line['quantity']]
                )->rowCount();
                if ($updated !== 1) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $line['product_name'] . ' ».');
                }
            }
            Database::insert('order_status_history', ['order_id' => $orderId, 'status' => 'pending', 'comment' => 'Commande passée', 'changed_by' => $clientId]);
            Database::run('DELETE FROM cart_items WHERE user_id = :u', ['u' => $clientId]);

            return ['id' => $orderId, 'reference' => $reference, 'lines' => $lines, 'total' => $total];
        });

        foreach (array_unique(array_column($order['lines'], 'vendor_id')) as $vendorId) {
            Notifier::notify((int) $vendorId, 'order.new', 'Nouvelle commande ' . $order['reference'], 'Un client a commandé un ou plusieurs de vos produits.', '/vendeur/commandes/' . $order['id']);
        }
        Notifier::notifyAdmins('order.new', 'Nouvelle commande ' . $order['reference'], 'Montant : ' . money($order['total']), '/admin/commandes/' . $order['id']);
        Notifier::log('order.placed', 'order', (int) $order['id'], $order['reference'], $clientId);

        return $order;
    }

    /** Changement de statut par un administrateur (transitions contrôlées). */
    public static function changeStatus(int $orderId, string $newStatus, int $byUserId, string $comment = ''): void
    {
        Database::transaction(static function () use ($orderId, $newStatus, $byUserId, $comment) {
            $order = Database::first('SELECT * FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if (!$order) {
                throw new RuntimeException('Commande introuvable.');
            }
            if (!in_array($newStatus, self::TRANSITIONS[$order['status']] ?? [], true)) {
                throw new RuntimeException('Passage de « ' . self::STATUS_LABELS[$order['status']] . ' » à « ' . (self::STATUS_LABELS[$newStatus] ?? $newStatus) . ' » impossible.');
            }
            if ($newStatus === 'cancelled') {
                self::restock($orderId);
                Database::run("UPDATE order_items SET vendor_status = 'cancelled' WHERE order_id = :id", ['id' => $orderId]);
            }
            Database::run('UPDATE orders SET status = :s WHERE id = :id', ['s' => $newStatus, 'id' => $orderId]);
            Database::insert('order_status_history', ['order_id' => $orderId, 'status' => $newStatus, 'comment' => $comment !== '' ? mb_substr($comment, 0, 255) : null, 'changed_by' => $byUserId]);

            Notifier::notify((int) $order['client_id'], 'order.status', 'Commande ' . $order['reference'] . ' : ' . mb_strtolower(self::STATUS_LABELS[$newStatus]), $comment !== '' ? $comment : null, '/compte/commandes/' . $orderId);
            foreach (Database::all('SELECT DISTINCT vendor_id FROM order_items WHERE order_id = :id', ['id' => $orderId]) as $v) {
                Notifier::notify((int) $v['vendor_id'], 'order.status', 'Commande ' . $order['reference'] . ' : ' . mb_strtolower(self::STATUS_LABELS[$newStatus]), null, '/vendeur/commandes/' . $orderId);
            }
        });
        Notifier::log('order.status', 'order', $orderId, $newStatus, $byUserId);
    }

    /** Annulation par le client, uniquement tant que la commande n'est pas confirmée. */
    public static function cancelByClient(int $orderId, int $clientId): void
    {
        $order = Database::first('SELECT status FROM orders WHERE id = :id AND client_id = :c', ['id' => $orderId, 'c' => $clientId]);
        if (!$order) {
            throw new RuntimeException('Commande introuvable.');
        }
        if ($order['status'] !== 'pending') {
            throw new RuntimeException('Cette commande est déjà confirmée : contactez-nous pour l\'annuler.');
        }
        self::changeStatus($orderId, 'cancelled', $clientId, 'Annulée par le client');
    }

    private static function restock(int $orderId): void
    {
        foreach (Database::all("SELECT product_id, quantity FROM order_items WHERE order_id = :id AND product_id IS NOT NULL AND vendor_status <> 'cancelled'", ['id' => $orderId]) as $i) {
            Database::run('UPDATE products SET stock = stock + :q WHERE id = :id', ['q' => (int) $i['quantity'], 'id' => (int) $i['product_id']]);
        }
    }

    /** Avancement de la préparation par le vendeur, limité à ses propres lignes. */
    public static function vendorAdvance(int $orderId, int $vendorId, string $newStatus): void
    {
        $order = Database::first('SELECT id, reference, status FROM orders WHERE id = :id', ['id' => $orderId]);
        if (!$order || in_array($order['status'], ['cancelled', 'delivered'], true)) {
            throw new RuntimeException('Cette commande ne peut plus être modifiée.');
        }
        if ($order['status'] === 'pending') {
            throw new RuntimeException('Attendez la confirmation de la commande par l\'administration avant de la préparer.');
        }
        $current = Database::value(
            "SELECT vendor_status FROM order_items WHERE order_id = :id AND vendor_id = :v AND vendor_status <> 'cancelled' LIMIT 1",
            ['id' => $orderId, 'v' => $vendorId]
        );
        if ($current === null) {
            throw new RuntimeException('Commande introuvable.');
        }
        if (!in_array($newStatus, self::VENDOR_TRANSITIONS[$current] ?? [], true)) {
            throw new RuntimeException('Cette étape n\'est pas possible depuis « ' . self::VENDOR_LABELS[$current] . ' ».');
        }
        Database::run(
            "UPDATE order_items SET vendor_status = :s WHERE order_id = :id AND vendor_id = :v AND vendor_status <> 'cancelled'",
            ['s' => $newStatus, 'id' => $orderId, 'v' => $vendorId]
        );
        if ($order['status'] === 'confirmed' && $newStatus === 'preparing') {
            Database::run("UPDATE orders SET status = 'processing' WHERE id = :id AND status = 'confirmed'", ['id' => $orderId]);
            Database::insert('order_status_history', ['order_id' => $orderId, 'status' => 'processing', 'comment' => 'Préparation commencée par un vendeur', 'changed_by' => $vendorId]);
        }
        Notifier::notifyAdmins('order.vendor', 'Commande ' . $order['reference'] . ' : ' . mb_strtolower(self::VENDOR_LABELS[$newStatus]) . ' par un vendeur', null, '/admin/commandes/' . $orderId);
        Notifier::log('order.vendor_status', 'order', $orderId, $newStatus, $vendorId);
    }

    /** Déclaration de paiement par le client (référence + capture facultative). */
    public static function declarePayment(int $orderId, int $clientId, string $ref, string $phone, ?string $proofPath): void
    {
        Database::transaction(static function () use ($orderId, $clientId, $ref, $phone, $proofPath) {
            $order = Database::first('SELECT * FROM orders WHERE id = :id AND client_id = :c FOR UPDATE', ['id' => $orderId, 'c' => $clientId]);
            if (!$order) {
                throw new RuntimeException('Commande introuvable.');
            }
            $method = PaymentRegistry::get($order['payment_method']);
            if (!$method || !$method->requiresProof()) {
                throw new RuntimeException('Cette commande se règle à la livraison.');
            }
            if ($order['status'] === 'cancelled' || !in_array($order['payment_status'], ['unpaid', 'failed'], true)) {
                throw new RuntimeException('Le paiement de cette commande est déjà déclaré ou réglé.');
            }
            if (Database::value('SELECT id FROM payments WHERE method = :m AND transaction_ref = :r', ['m' => $order['payment_method'], 'r' => $ref])) {
                throw new RuntimeException('Cette référence de transaction a déjà été utilisée.');
            }
            Database::insert('payments', [
                'order_id' => $orderId, 'method' => $order['payment_method'], 'amount' => $order['total'], 'status' => 'pending',
                'transaction_ref' => $ref, 'payer_phone' => $phone, 'proof_path' => $proofPath,
            ]);
            Database::run("UPDATE orders SET payment_status = 'pending_verification' WHERE id = :id", ['id' => $orderId]);
            Database::insert('order_status_history', ['order_id' => $orderId, 'status' => 'payment_declared', 'comment' => 'Paiement déclaré (réf. ' . $ref . ')', 'changed_by' => $clientId]);
            Notifier::notifyAdmins('payment.declared', 'Paiement à vérifier : ' . $order['reference'], PaymentRegistry::label($order['payment_method']) . ' — réf. ' . $ref, '/admin/commandes/' . $orderId);
        });
        Notifier::log('payment.declared', 'order', $orderId, $ref, $clientId);
    }

    /**
     * Vérification par un administrateur.
     *  - paiement déclaré : accept=true le valide, false le refuse ;
     *  - paiement à la livraison : enregistre l'encaissement constaté à la livraison.
     */
    public static function verifyPayment(int $orderId, int $adminId, bool $accept, string $note): void
    {
        Database::transaction(static function () use ($orderId, $adminId, $accept, $note) {
            $order = Database::first('SELECT * FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if (!$order) {
                throw new RuntimeException('Commande introuvable.');
            }
            if ($order['payment_status'] === 'paid') {
                throw new RuntimeException('Cette commande est déjà payée.');
            }
            if ($order['payment_method'] === 'cod') {
                if (!$accept) {
                    throw new RuntimeException('Action non disponible pour un paiement à la livraison.');
                }
                if ($order['status'] !== 'delivered') {
                    throw new RuntimeException('L\'encaissement à la livraison ne peut être enregistré qu\'après la livraison.');
                }
                Database::insert('payments', [
                    'order_id' => $orderId, 'method' => 'cod', 'amount' => $order['total'], 'status' => 'verified',
                    'admin_note' => $note !== '' ? mb_substr($note, 0, 255) : 'Encaissé à la livraison', 'verified_by' => $adminId, 'verified_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $payment = Database::first("SELECT * FROM payments WHERE order_id = :id AND status = 'pending' ORDER BY id DESC LIMIT 1", ['id' => $orderId]);
                if (!$payment) {
                    throw new RuntimeException('Aucun paiement déclaré à vérifier.');
                }
                Database::run(
                    'UPDATE payments SET status = :s, admin_note = :n, verified_by = :a, verified_at = NOW() WHERE id = :id',
                    ['s' => $accept ? 'verified' : 'rejected', 'n' => $note !== '' ? mb_substr($note, 0, 255) : null, 'a' => $adminId, 'id' => (int) $payment['id']]
                );
            }
            $newPayment = $accept ? 'paid' : 'failed';
            Database::run('UPDATE orders SET payment_status = :p WHERE id = :id', ['p' => $newPayment, 'id' => $orderId]);
            Database::insert('order_status_history', ['order_id' => $orderId, 'status' => 'payment_' . $newPayment, 'comment' => $note !== '' ? mb_substr($note, 0, 255) : null, 'changed_by' => $adminId]);
            Notifier::notify(
                (int) $order['client_id'],
                'payment.' . $newPayment,
                $accept ? 'Paiement confirmé pour ' . $order['reference'] : 'Paiement non validé pour ' . $order['reference'],
                $accept ? null : ($note !== '' ? $note : 'Vérifiez la référence de transaction et déclarez de nouveau votre paiement.'),
                '/compte/commandes/' . $orderId
            );
        });
        Notifier::log($accept ? 'payment.verified' : 'payment.rejected', 'order', $orderId, $note, $adminId);
    }

    public static function items(int $orderId, ?int $vendorId = null): array
    {
        $sql = 'SELECT oi.*, vp.shop_name,
                (SELECT pi.path FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.position, pi.id LIMIT 1) AS image
                FROM order_items oi LEFT JOIN vendor_profiles vp ON vp.user_id = oi.vendor_id WHERE oi.order_id = :id';
        $params = ['id' => $orderId];
        if ($vendorId !== null) {
            $sql .= ' AND oi.vendor_id = :v';
            $params['v'] = $vendorId;
        }
        return Database::all($sql . ' ORDER BY oi.id', $params);
    }

    public static function history(int $orderId): array
    {
        return Database::all(
            'SELECT h.*, u.name AS author_name, u.role AS author_role FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = :id ORDER BY h.created_at, h.id',
            ['id' => $orderId]
        );
    }

    public static function payments(int $orderId): array
    {
        return Database::all('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC', ['id' => $orderId]);
    }

    public static function historyLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? match ($status) {
            'payment_declared' => 'Paiement déclaré',
            'payment_paid' => 'Paiement confirmé',
            'payment_failed' => 'Paiement refusé',
            default => $status,
        };
    }
}
