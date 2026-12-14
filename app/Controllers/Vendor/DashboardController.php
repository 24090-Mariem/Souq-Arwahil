<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $v = (int) Auth::id();
        $sales = Database::first(
            "SELECT COALESCE(SUM(oi.line_total), 0) AS revenue, COALESCE(SUM(oi.quantity), 0) AS units, COUNT(DISTINCT oi.order_id) AS orders
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE oi.vendor_id = :v AND o.status <> 'cancelled'",
            ['v' => $v]
        );
        $month = Database::value(
            "SELECT COALESCE(SUM(oi.line_total), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE oi.vendor_id = :v AND o.status <> 'cancelled' AND o.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
            ['v' => $v]
        );
        $catalog = Database::first(
            "SELECT COUNT(*) AS total, SUM(status = 'active') AS active, SUM(status = 'active' AND stock = 0) AS out_of_stock,
                    SUM(status = 'active' AND stock BETWEEN 1 AND 3) AS low_stock
             FROM products WHERE vendor_id = :v",
            ['v' => $v]
        );
        $toPrepare = Database::all(
            "SELECT o.id, o.reference, o.created_at, o.status, SUM(oi.quantity) AS units, SUM(oi.line_total) AS amount, MIN(oi.vendor_status) AS vendor_status
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE oi.vendor_id = :v AND oi.vendor_status IN ('pending','preparing') AND o.status IN ('confirmed','processing')
             GROUP BY o.id ORDER BY o.created_at LIMIT 8",
            ['v' => $v]
        );
        // Ventes des 6 derniers mois (graphique en barres)
        $rows = Database::all(
            "SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS ym, SUM(oi.line_total) AS amount
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE oi.vendor_id = :v AND o.status <> 'cancelled' AND o.created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
             GROUP BY ym",
            ['v' => $v]
        );
        $byMonth = array_column($rows, 'amount', 'ym');
        $chart = [];
        $labels = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -$i month");
            $chart[] = ['label' => $labels[(int) date('n', $ts) - 1], 'value' => (float) ($byMonth[date('Y-m', $ts)] ?? 0)];
        }
        $top = Database::all(
            "SELECT oi.product_name, SUM(oi.quantity) AS units, SUM(oi.line_total) AS amount
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE oi.vendor_id = :v AND o.status <> 'cancelled' GROUP BY oi.product_id, oi.product_name ORDER BY units DESC LIMIT 5",
            ['v' => $v]
        );
        $lowStock = Database::all(
            "SELECT id, name, stock FROM products WHERE vendor_id = :v AND status = 'active' AND stock <= 3 ORDER BY stock, name LIMIT 6",
            ['v' => $v]
        );

        return $this->render('vendor/dashboard', [
            'title' => 'Tableau de bord',
            'sales' => $sales, 'month' => (float) $month, 'catalog' => $catalog, 'toPrepare' => $toPrepare,
            'chart' => $chart, 'top' => $top, 'lowStock' => $lowStock,
        ], 'layouts/dashboard');
    }
}
