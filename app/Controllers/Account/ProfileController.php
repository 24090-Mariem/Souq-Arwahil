<?php
declare(strict_types=1);

namespace App\Controllers\Account;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Services\Notifier;

final class ProfileController extends Controller
{
    public function edit(): string
    {
        return $this->render('account/profile', [
            'title' => 'Mes informations',
            'user' => Auth::user(),
            'addresses' => Database::all('SELECT * FROM addresses WHERE user_id = :u ORDER BY is_default DESC, id DESC', ['u' => Auth::id()]),
        ], 'layouts/dashboard');
    }

    public function update(): never
    {
        $data = $this->validate(['name' => 'required|min:2|max:120', 'email' => 'required|email', 'phone' => 'required|phone'], '/compte/profil');
        $email = strtolower($data['email']);
        if (Database::value('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => Auth::id()])) {
            back_with_errors(['email' => 'Cet e-mail est déjà utilisé par un autre compte.'], '/compte/profil');
        }
        Database::update('users', ['name' => $data['name'], 'email' => $email, 'phone' => Validator::normalizePhone($data['phone'])], 'id = :id', ['id' => Auth::id()]);
        Notifier::log('profile.updated', 'user', Auth::id());
        $this->success('Vos informations sont enregistrées.', '/compte/profil');
    }

    public function addAddress(): never
    {
        $data = $this->validate([
            'full_name' => 'required|max:120', 'phone' => 'required|phone', 'city' => 'required|max:80', 'address' => 'required|min:5|max:255',
        ], '/compte/profil');
        if ((int) Database::value('SELECT COUNT(*) FROM addresses WHERE user_id = :u', ['u' => Auth::id()]) >= 10) {
            $this->failure('Vous pouvez enregistrer 10 adresses au maximum.', '/compte/profil');
        }
        $makeDefault = isset($_POST['is_default']) || !Database::value('SELECT id FROM addresses WHERE user_id = :u', ['u' => Auth::id()]);
        if ($makeDefault) {
            Database::run('UPDATE addresses SET is_default = 0 WHERE user_id = :u', ['u' => Auth::id()]);
        }
        Database::insert('addresses', [
            'user_id' => Auth::id(), 'full_name' => $data['full_name'], 'phone' => Validator::normalizePhone($data['phone']),
            'city' => $data['city'], 'address_line' => $data['address'], 'is_default' => $makeDefault ? 1 : 0,
        ]);
        $this->success('Adresse ajoutée.', '/compte/profil');
    }

    public function deleteAddress(int $id): never
    {
        // Le filtre user_id empêche de supprimer l'adresse d'un autre compte.
        $deleted = Database::run('DELETE FROM addresses WHERE id = :id AND user_id = :u', ['id' => $id, 'u' => Auth::id()])->rowCount();
        if (!$deleted) {
            $this->abort(404);
        }
        $this->success('Adresse supprimée.', '/compte/profil');
    }
}
