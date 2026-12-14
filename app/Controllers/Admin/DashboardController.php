<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $kpi = Database::first(
            "SELECT
               (SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'paid') AS revenue_paid,
               (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS month_volume,
               (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS orders_pending,
               (SELECT COUNT(*) FROM orders WHERE payment_status = 'pending_verification') AS payments_to_verify,
               (SELECT COUNT(*) FROM users WHERE role = 'vendor' AND status = 'pending') AS vendors_pending,
               (SELECT COUNT(*) FROM users WHERE role = 'vendor' AND status = 'active') AS vendors_active,
               (SELECT COUNT(*) FROM users WHERE role = 'client') AS clients,
               (SELECT COUNT(*) FROM products WHERE status = 'active') AS products_active,
               (SELECT COUNT(*) FROM products WHERE status = 'active' AND stock = 0) AS out_of_stock,
               (SELECT COUNT(*) FROM contact_messages WHERE handled_at IS NULL) AS messages_open"
        );
        $rows = Database::all(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS orders, SUM(total) AS amount FROM orders
             WHERE status <> 'cancelled' AND created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym"
        );
        $byMonth = array_column($rows, null, 'ym');
        $labels = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $chart = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -$i month");
            $chart[] = ['label' => $labels[(int) date('n', $ts) - 1], 'value' => (float) ($byMonth[date('Y-m', $ts)]['amount'] ?? 0), 'orders' => (int) ($byMonth[date('Y-m', $ts)]['orders'] ?? 0)];
        }
        $byCategory = Database::all(
            "SELECT COALESCE(c.name, 'Sans catégorie') AS name, COUNT(p.id) AS n FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active' GROUP BY c.id, c.name ORDER BY n DESC LIMIT 8"
        );
        $recentOrders = Database::all(
            'SELECT o.id, o.reference, o.total, o.status, o.payment_status, o.created_at, u.name AS client_name
             FROM orders o JOIN users u ON u.id = o.client_id ORDER BY o.created_at DESC LIMIT 6'
        );
        $pendingVendors = Database::all(
            "SELECT u.id, u.name, u.created_at, vp.shop_name, vp.city FROM users u JOIN vendor_profiles vp ON vp.user_id = u.id
             WHERE u.role = 'vendor' AND u.status = 'pending' ORDER BY u.created_at LIMIT 5"
        );
        return $this->render('admin/dashboard', [
            'title' => 'Vue d\'ensemble',
            'kpi' => $kpi, 'chart' => $chart, 'byCategory' => $byCategory,
            'recentOrders' => $recentOrders, 'pendingVendors' => $pendingVendors,
        ], 'layouts/dashboard');
    }

    public function activity(): string
    {
        $page = max(1, (int) Request::query('page', '1'));
        $action = (string) Request::query('action', '');
        $where = '1 = 1';
        $params = [];
        if ($action !== '' && preg_match('/^[a-z_.]+$/', $action)) {
            $where = 'l.action LIKE :a';
            $params['a'] = addcslashes($action, '%_') . '%';
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM activity_logs l WHERE $where", $params);
        $pages = max(1, (int) ceil($total / 50));
        $params['lim'] = 50;
        $params['off'] = (min($page, $pages) - 1) * 50;
        $logs = Database::all(
            "SELECT l.*, u.name AS user_name, u.role AS user_role FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
             WHERE $where ORDER BY l.id DESC LIMIT :lim OFFSET :off",
            $params
        );
        return $this->render('admin/activity', [
            'title' => 'Journal d\'activité', 'logs' => $logs, 'page' => min($page, $pages), 'pages' => $pages, 'action' => $action,
        ], 'layouts/dashboard');
    }
}
