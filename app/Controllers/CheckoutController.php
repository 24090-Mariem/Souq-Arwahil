<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payment\PaymentRegistry;
use RuntimeException;

final class CheckoutController extends Controller
{
    public function form(): string
    {
        $cart = CartService::details();
        if (!$cart['lines']) {
            $this->failure('Votre panier est vide.', '/panier');
        }
        // Jeton à usage unique : une même soumission ne peut créer qu'une commande.
        // Il reste stable jusqu'à la commande (plusieurs onglets, rechargement) et est oublié ensuite.
        $token = (string) Session::get('checkout_token', '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            Session::put('checkout_token', $token);
        }
        $addresses = Database::all('SELECT * FROM addresses WHERE user_id = :u ORDER BY is_default DESC, id DESC', ['u' => Auth::id()]);

        return $this->render('public/checkout', [
            'title' => 'Validation de la commande',
            'cart' => $cart,
            'methods' => PaymentRegistry::available(),
            'addresses' => $addresses,
            'default' => $addresses[0] ?? null,
            'user' => Auth::user(),
            'checkoutToken' => $token,
        ]);
    }

    public function place(): never
    {
        $token = Request::str('checkout_token');
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || !hash_equals((string) Session::get('checkout_token', ''), $token)) {
            // Formulaire déjà soumis : retrouver la commande créée avec ce jeton.
            $existing = preg_match('/^[a-f0-9]{64}$/', $token)
                ? Database::first('SELECT id FROM orders WHERE checkout_token = :t AND client_id = :c', ['t' => $token, 'c' => Auth::id()])
                : null;
            if ($existing) {
                redirect('/compte/commandes/' . $existing['id']);
            }
            $this->failure('Ce formulaire a expiré. Vérifiez votre panier puis validez de nouveau.', '/panier');
        }

        $data = [
            'name' => Request::str('name'), 'phone' => Request::str('phone'), 'city' => Request::str('city'),
            'address' => Request::str('address'), 'note' => Request::str('note'), 'payment' => Request::str('payment'),
        ];
        $errors = Validator::make($data, [
            'name' => 'required|max:120', 'phone' => 'required|phone', 'city' => 'required|max:80',
            'address' => 'required|min:5|max:255', 'note' => 'max:500',
        ]);
        if (!isset(PaymentRegistry::available()[$data['payment']])) {
            $errors['payment'] = 'Choisissez un moyen de paiement.';
        }
        if ($errors) {
            back_with_errors($errors, '/commande');
        }
        $data['phone'] = Validator::normalizePhone($data['phone']);

        try {
            $order = OrderService::placeOrder((int) Auth::id(), $data, $data['payment'], $token);
        } catch (RuntimeException $e) {
            $this->failure($e->getMessage(), '/panier');
        }
        Session::forget('checkout_token');

        if (isset($_POST['save_address']) && !Database::value(
            'SELECT id FROM addresses WHERE user_id = :u AND address_line = :a AND city = :c',
            ['u' => Auth::id(), 'a' => $data['address'], 'c' => $data['city']]
        )) {
            Database::insert('addresses', [
                'user_id' => Auth::id(), 'full_name' => $data['name'], 'phone' => $data['phone'], 'city' => $data['city'],
                'address_line' => $data['address'],
                'is_default' => Database::value('SELECT COUNT(*) FROM addresses WHERE user_id = :u', ['u' => Auth::id()]) ? 0 : 1,
            ]);
        }
        $this->success('Commande ' . $order['reference'] . ' enregistrée. Merci !', '/compte/commandes/' . $order['id']);
    }
}
