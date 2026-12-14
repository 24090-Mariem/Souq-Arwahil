<?php
declare(strict_types=1);

namespace App\Controllers\Account;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Services\Notifier;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $orders = Database::all(
            'SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count
             FROM orders o WHERE o.client_id = :u ORDER BY o.created_at DESC LIMIT 5',
            ['u' => $uid]
        );
        $stats = Database::first(
            "SELECT COUNT(*) AS total,
                    SUM(status IN ('pending','confirmed','processing','shipped')) AS ongoing,
                    SUM(payment_status IN ('unpaid','failed') AND payment_method <> 'cod' AND status <> 'cancelled') AS to_pay
             FROM orders WHERE client_id = :u",
            ['u' => $uid]
        );
        return $this->render('account/dashboard', [
            'title' => 'Mon espace',
            'orders' => $orders,
            'stats' => $stats,
            'favorites' => (int) Database::value('SELECT COUNT(*) FROM favorites WHERE user_id = :u', ['u' => $uid]),
            'unread' => Notifier::unreadCount($uid),
        ], 'layouts/dashboard');
    }
}
