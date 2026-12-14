<?php
declare(strict_types=1);

namespace App\Controllers\Account;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;

final class NotificationController extends Controller
{
    public function index(): string
    {
        $items = Database::all('SELECT * FROM notifications WHERE user_id = :u ORDER BY created_at DESC, id DESC LIMIT 100', ['u' => Auth::id()]);
        return $this->render('account/notifications', ['title' => 'Notifications', 'items' => $items], 'layouts/dashboard');
    }

    /** Marque comme lue puis ouvre le lien interne associé. */
    public function open(int $id): never
    {
        $n = Database::first('SELECT * FROM notifications WHERE id = :id AND user_id = :u', ['id' => $id, 'u' => Auth::id()]);
        if (!$n) {
            $this->abort(404);
        }
        Database::run('UPDATE notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = :id', ['id' => $id]);
        $link = (string) $n['link'];
        redirect($link !== '' && str_starts_with($link, '/') && !str_starts_with($link, '//') ? $link : '/notifications');
    }

    public function markAllRead(): never
    {
        Database::run('UPDATE notifications SET read_at = NOW() WHERE user_id = :u AND read_at IS NULL', ['u' => Auth::id()]);
        $this->success('Toutes les notifications sont marquées comme lues.', '/notifications');
    }
}
