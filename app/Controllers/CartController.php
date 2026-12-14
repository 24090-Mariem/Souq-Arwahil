<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Services\CartService;
use RuntimeException;

final class CartController extends Controller
{
    public function index(): string
    {
        return $this->render('public/cart', [
            'title' => 'Panier',
            'cart' => CartService::details(),
            'blockedRole' => Auth::check() && !Auth::is('client'),
        ]);
    }

    public function add(): string
    {
        return $this->mutate(static function () {
            CartService::add(Request::int('product_id'), max(1, min(CartService::MAX_QTY, Request::int('quantity', 1))));
        }, 'Article ajouté au panier.');
    }

    public function update(): string
    {
        return $this->mutate(static function () {
            CartService::update(Request::int('product_id'), max(0, min(CartService::MAX_QTY, Request::int('quantity', 1))));
        }, 'Quantité mise à jour.');
    }

    public function remove(): string
    {
        return $this->mutate(static function () {
            CartService::remove(Request::int('product_id'));
        }, 'Article retiré du panier.');
    }

    /** Répond en JSON (requêtes fetch) ou par redirection (sans JavaScript). */
    private function mutate(callable $action, string $message): string
    {
        if (Auth::check() && !Auth::is('client')) {
            $error = 'Le panier est réservé aux comptes clients.';
            if (Request::wantsJson()) {
                return $this->json(['ok' => false, 'message' => $error], 403);
            }
            $this->failure($error);
        }
        try {
            $action();
        } catch (RuntimeException $e) {
            if (Request::wantsJson()) {
                return $this->json(['ok' => false, 'message' => $e->getMessage(), 'count' => CartService::count()], 422);
            }
            $this->failure($e->getMessage());
        }
        if (Request::wantsJson()) {
            return $this->json(['ok' => true, 'message' => $message, 'count' => CartService::count()]);
        }
        flash('success', $message);
        back('/panier');
    }
}
