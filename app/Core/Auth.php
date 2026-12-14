<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Authentification centralisée. La session ne stocke que l'identifiant ;
 * l'utilisateur est relu en base à chaque requête pour que la suspension
 * d'un compte ou un changement de rôle s'applique immédiatement.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int) ($_SESSION['auth']['id'] ?? 0);
            if ($id > 0) {
                $user = Database::first(
                    'SELECT id, role, status, name, email, phone, password_changed_at FROM users WHERE id = :id',
                    ['id' => $id]
                );
                $validStamp = $user && (string) ($user['password_changed_at'] ?? '') === (string) ($_SESSION['auth']['pwd'] ?? '');
                if ($user && $user['status'] === 'active' && $validStamp) {
                    self::$user = $user;
                } else {
                    self::logout();
                    if ($user && $user['status'] !== 'active') {
                        Session::flash('error', 'Votre compte n\'est pas actif. Contactez l\'administration.');
                    }
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::$user['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function is(string $role): bool
    {
        return self::role() === $role;
    }

    public static function login(array $user): void
    {
        Session::regenerate(); // anti-fixation de session
        Csrf::rotate();
        $_SESSION['auth'] = [
            'id' => (int) $user['id'],
            'role' => $user['role'],
            'pwd' => (string) ($user['password_changed_at'] ?? ''),
            'at' => time(),
        ];
        self::$user = null;
        self::$loaded = false;
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => (int) $user['id']]);
    }

    public static function logout(): void
    {
        unset($_SESSION['auth']);
        self::$user = null;
        if (session_status() === PHP_SESSION_ACTIVE) {
            Session::regenerate();
            Csrf::rotate();
        }
    }

    public static function homeFor(?string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'vendor' => '/vendeur',
            'client' => '/compte',
            default => '/',
        };
    }
}
