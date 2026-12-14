<?php
declare(strict_types=1);

/* Contrôleur frontal : toutes les pages passent par ce fichier. */

// Serveur de développement PHP : servir directement les fichiers statiques existants.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (!str_contains($file, '..') && is_file($file) && !str_ends_with(strtolower($file), '.php')) {
        if (str_contains($file, DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR) || str_contains($file, '/uploads/')) {
            header('X-Content-Type-Options: nosniff');
        }
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

App\Core\SecurityHeaders::send();
Session::start();

$router = new Router();
require BASE_PATH . '/app/routes.php';

ob_start();
try {
    $router->dispatch(Request::method(), Request::path());
    ob_end_flush();
} catch (HttpException $e) {
    ob_end_clean();
    $status = $e->status;
    http_response_code($status);
    if (Request::wantsJson()) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => $e->getMessage() ?: 'Erreur ' . $status], JSON_UNESCAPED_UNICODE);
        return;
    }
    if ($status === 419) {
        flash('error', $e->getMessage());
        back();
    }
    $titles = [403 => 'Accès refusé', 404 => 'Page introuvable', 405 => 'Méthode non autorisée'];
    echo View::render('errors/http', ['status' => $status, 'title' => $titles[$status] ?? 'Erreur'], 'layouts/public');
}
