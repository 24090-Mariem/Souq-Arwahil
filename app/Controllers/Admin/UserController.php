<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Services\Notifier;

final class UserController extends Controller
{
    public function clients(): string
    {
        $q = mb_substr(Request::query('q', ''), 0, 100);
        $params = [];
        $where = "u.role = 'client'";
        if ($q !== '') {
            $where .= ' AND (u.name LIKE :q1 OR u.email LIKE :q2 OR u.phone LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $clients = Database::all(
            "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.client_id = u.id) AS order_count,
                    (SELECT COALESCE(SUM(total), 0) FROM orders o WHERE o.client_id = u.id AND o.status <> 'cancelled') AS spent
             FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT 300",
            $params
        );
        return $this->render('admin/clients', ['title' => 'Clients', 'clients' => $clients, 'q' => $q], 'layouts/dashboard');
    }

    /** Activer / suspendre un compte (client, vendeur ou administrateur). */
    public function status(int $id): never
    {
        $status = Request::str('status');
        if (!in_array($status, ['active', 'suspended'], true)) {
            $this->failure('Statut invalide.');
        }
        if ($id === Auth::id()) {
            $this->failure('Vous ne pouvez pas modifier le statut de votre propre compte.');
        }
        $user = Database::first('SELECT id, role, name, email FROM users WHERE id = :id', ['id' => $id]);
        if (!$user) {
            $this->abort(404);
        }
        if ($status === 'active' && str_ends_with($user['email'], '@import.invalid')) {
            $this->failure('Ce compte importé a une adresse provisoire : renseignez d\'abord une vraie adresse e-mail.');
        }
        Database::run('UPDATE users SET status = :s WHERE id = :id', ['s' => $status, 'id' => $id]);
        if ($status === 'active' && $user['role'] === 'vendor') {
            Database::run('UPDATE vendor_profiles SET approved_at = COALESCE(approved_at, NOW()), approved_by = COALESCE(approved_by, :a) WHERE user_id = :id', ['a' => Auth::id(), 'id' => $id]);
        }
        Notifier::log('user.' . $status, 'user', $id, $user['role'] . ' ' . $user['email']);
        flash('success', $status === 'active' ? 'Compte « ' . $user['name'] . ' » activé.' : 'Compte « ' . $user['name'] . ' » suspendu : il ne peut plus se connecter.');
        back('/admin');
    }

    public function admins(): string
    {
        $admins = Database::all("SELECT * FROM users WHERE role = 'admin' ORDER BY created_at");
        return $this->render('admin/admins', ['title' => 'Administrateurs', 'admins' => $admins], 'layouts/dashboard');
    }

    /** Création d'un administrateur par un administrateur connecté (jamais en libre accès). */
    public function storeAdmin(): never
    {
        $current = Database::first('SELECT password_hash FROM users WHERE id = :id', ['id' => Auth::id()]);
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $current['password_hash'])) {
            back_with_errors(['current_password' => 'Confirmez avec votre propre mot de passe.'], '/admin/administrateurs');
        }
        $data = $this->validate(['name' => 'required|min:2|max:120', 'email' => 'required|email', 'password' => 'required|password|confirmed'], '/admin/administrateurs');
        $email = strtolower($data['email']);
        if (Database::value('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
            back_with_errors(['email' => 'Un compte existe déjà avec cet e-mail.'], '/admin/administrateurs');
        }
        $id = Database::insert('users', [
            'role' => 'admin', 'status' => 'active', 'name' => $data['name'], 'email' => $email,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        Notifier::log('admin.created', 'user', $id, $email);
        $this->success('Administrateur « ' . $data['name'] . ' » créé.', '/admin/administrateurs');
    }
}
