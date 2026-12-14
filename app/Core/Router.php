<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Routeur minimal. Chaque route déclare son contrôleur et ses protections :
 *   'auth'        => utilisateur connecté requis
 *   'role'        => rôle(s) exigé(s) côté serveur
 *   'guest'       => réservé aux visiteurs non connectés
 * Toute requête POST est soumise à la vérification CSRF.
 */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $action, array $options = []): void
    {
        $this->add('GET', $pattern, $action, $options);
    }

    public function post(string $pattern, array $action, array $options = []): void
    {
        $this->add('POST', $pattern, $action, $options);
    }

    private function add(string $method, string $pattern, array $action, array $options): void
    {
        $regex = preg_replace_callback('/\{(\w+)\}/', static function ($m) {
            return match ($m[1]) {
                'token' => '(?P<token>[a-f0-9]{64})',
                'slug' => '(?P<slug>[a-z0-9-]+)',
                default => '(?P<' . $m[1] . '>\d{1,10})',
            };
        }, $pattern);
        $this->routes[] = [$method, '#^' . $regex . '$#', $action, $options];
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = false;
        foreach ($this->routes as [$m, $regex, $action, $options]) {
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($m !== $method && !($method === 'HEAD' && $m === 'GET')) {
                $allowed = true;
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->guard($options);
            [$class, $fn] = $action;
            $result = (new $class())->$fn(...array_values(array_map(
                static fn ($v) => ctype_digit($v) ? (int) $v : $v,
                $params
            )));
            if (is_string($result)) {
                echo $result;
            }
            return;
        }
        throw new HttpException($allowed ? 405 : 404);
    }

    private function guard(array $options): void
    {
        if (Request::isPost()) {
            $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                throw new HttpException(419, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            }
        }
        if (!empty($options['guest']) && Auth::check()) {
            redirect(Auth::homeFor(Auth::role()));
        }
        if (!empty($options['auth']) || !empty($options['role'])) {
            if (!Auth::check()) {
                if (Request::method() === 'GET') {
                    Session::put('intended', Request::path() . (empty($_GET) ? '' : '?' . http_build_query($_GET)));
                }
                Session::flash('info', 'Connectez-vous pour accéder à cette page.');
                redirect('/connexion');
            }
            $roles = (array) ($options['role'] ?? []);
            if ($roles && !in_array(Auth::role(), $roles, true)) {
                throw new HttpException(403);
            }
        }
    }
}
