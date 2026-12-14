<?php
declare(strict_types=1);

namespace App\Core;

/** Limitation de débit persistée en base (connexion, mot de passe oublié, contact). */
final class Throttle
{
    public static function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        $count = (int) Database::value(
            'SELECT COUNT(*) FROM throttle WHERE key_hash = :k AND created_at > (NOW() - INTERVAL :w SECOND)',
            ['k' => hash('sha256', $key), 'w' => $windowSeconds]
        );
        return $count >= $max;
    }

    public static function hit(string $key): void
    {
        Database::insert('throttle', ['key_hash' => hash('sha256', $key)]);
        if (random_int(1, 50) === 1) {
            Database::run('DELETE FROM throttle WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        }
    }

    public static function clear(string $key): void
    {
        Database::run('DELETE FROM throttle WHERE key_hash = :k', ['k' => hash('sha256', $key)]);
    }
}
