<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;

/** Notifications internes et journal d'activité. */
final class Notifier
{
    public static function notify(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        Database::insert('notifications', [
            'user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 150),
            'body' => $body !== null ? mb_substr($body, 0, 500) : null, 'link' => $link,
        ]);
    }

    public static function notifyAdmins(string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        foreach (Database::all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $a) {
            self::notify((int) $a['id'], $type, $title, $body, $link);
        }
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL', ['u' => $userId]);
    }

    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null, ?int $userId = null): void
    {
        Database::insert('activity_logs', [
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details !== null ? mb_substr($details, 0, 500) : null,
            'ip' => PHP_SAPI === 'cli' ? null : Request::ip(),
        ]);
    }
}
