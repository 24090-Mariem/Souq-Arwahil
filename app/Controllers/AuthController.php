<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Session;
use App\Core\Throttle;
use App\Core\Uploader;
use App\Core\Validator;
use App\Services\CartService;
use App\Services\Notifier;

final class AuthController extends Controller
{
    private const MAX_ATTEMPTS_EMAIL = 5;   // par e-mail / 15 min
    private const MAX_ATTEMPTS_IP = 20;     // par adresse IP / 15 min

    public function loginForm(): string
    {
        return $this->render('auth/login', ['title' => 'Connexion'], 'layouts/auth');
    }

    public function login(): never
    {
        $email = strtolower(Request::str('email'));
        $password = (string) ($_POST['password'] ?? '');
        $emailKey = 'login|' . $email;
        $ipKey = 'login-ip|' . Request::ip();

        if (Throttle::tooMany($emailKey, self::MAX_ATTEMPTS_EMAIL, 900) || Throttle::tooMany($ipKey, self::MAX_ATTEMPTS_IP, 900)) {
            Notifier::log('auth.locked', 'user', null, $email, null);
            Session::flash('_old', ['email' => $email]);
            $this->failure('Trop de tentatives de connexion. Patientez 15 minutes avant de réessayer.', '/connexion');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            back_with_errors(['email' => 'Saisissez votre e-mail et votre mot de passe.'], '/connexion');
        }

        $user = Database::first('SELECT * FROM users WHERE email = :e', ['e' => $email]);
        // password_verify est appelé même si le compte n'existe pas (temps de réponse homogène).
        $hash = $user['password_hash'] ?? password_hash(random_bytes(8), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            Throttle::hit($emailKey);
            Throttle::hit($ipKey);
            Notifier::log('auth.failed', 'user', $user ? (int) $user['id'] : null, $email, null);
            Session::flash('_old', ['email' => $email]);
            $this->failure('E-mail ou mot de passe incorrect.', '/connexion');
        }
        if ($user['status'] === 'pending') {
            $this->failure('Votre demande de boutique est en cours de validation. Vous recevrez un e-mail dès son approbation.', '/connexion');
        }
        if ($user['status'] !== 'active') {
            $this->failure('Ce compte est suspendu. Contactez l\'administration via la page Contact.', '/connexion');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::run('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int) $user['id']]);
        }
        Throttle::clear($emailKey);
        Auth::login($user);
        if ($user['role'] === 'client') {
            CartService::mergeSessionInto((int) $user['id']);
        }
        Notifier::log('auth.login', 'user', (int) $user['id'], null, (int) $user['id']);

        $intended = (string) Session::pull('intended', '');
        $home = Auth::homeFor($user['role']);
        // Redirection uniquement vers un chemin interne cohérent avec le rôle.
        $safe = $intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//')
            && (!preg_match('#^/(admin|vendeur|compte)#', $intended) || str_starts_with($intended, $home));
        flash('success', 'Bienvenue, ' . $user['name'] . '.');
        redirect($safe ? $intended : $home);
    }

    public function registerForm(): string
    {
        return $this->render('auth/register', ['title' => 'Créer un compte'], 'layouts/auth');
    }

    public function register(): never
    {
        $data = $this->validate([
            'name' => 'required|min:2|max:120',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'password' => 'required|password|confirmed',
        ], '/inscription');
        if (!isset($_POST['accept_terms'])) {
            back_with_errors(['accept_terms' => 'Vous devez accepter les conditions d\'utilisation.'], '/inscription');
        }
        $email = strtolower($data['email']);
        if (Database::value('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
            back_with_errors(['email' => 'Un compte existe déjà avec cet e-mail. Connectez-vous ou réinitialisez votre mot de passe.'], '/inscription');
        }
        $id = Database::insert('users', [
            'role' => 'client', 'status' => 'active', 'name' => $data['name'], 'email' => $email,
            'phone' => Validator::normalizePhone($data['phone']),
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        $user = Database::first('SELECT * FROM users WHERE id = :id', ['id' => $id]);
        Auth::login($user);
        CartService::mergeSessionInto($id);
        Notifier::log('auth.register', 'user', $id, null, $id);
        $intended = (string) Session::pull('intended', '');
        flash('success', 'Votre compte est créé. Bienvenue sur Souq Arwahil.');
        redirect($intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//') && !preg_match('#^/(admin|vendeur)#', $intended) ? $intended : '/compte');
    }

    public function vendorForm(): string
    {
        return $this->render('auth/vendor-apply', [
            'title' => 'Ouvrir une boutique',
            'categories' => \App\Models\Category::active(),
        ], 'layouts/auth');
    }

    /** Candidature vendeur : le compte est créé « en attente » et validé par un administrateur. */
    public function vendorApply(): never
    {
        $data = $this->validate([
            'name' => 'required|min:2|max:120',
            'shop_name' => 'required|min:2|max:150',
            'email' => 'required|email',
            'phone' => 'required|phone',
            'nni' => 'required|nni',
            'city' => 'required|max:80',
            'description' => 'required|min:30|max:2000',
            'password' => 'required|password|confirmed',
        ], '/devenir-vendeur');
        if (!isset($_POST['accept_terms'])) {
            back_with_errors(['accept_terms' => 'Vous devez accepter les conditions d\'utilisation.'], '/devenir-vendeur');
        }
        $email = strtolower($data['email']);
        if (Database::value('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
            back_with_errors(['email' => 'Un compte existe déjà avec cet e-mail.'], '/devenir-vendeur');
        }
        if (Database::value('SELECT user_id FROM vendor_profiles WHERE nni = :n', ['n' => $data['nni']])) {
            back_with_errors(['nni' => 'Ce NNI est déjà associé à une boutique.'], '/devenir-vendeur');
        }
        $avatar = null;
        if ($file = Request::file('avatar')) {
            try {
                $avatar = Uploader::image($file, 'vendors', 800);
            } catch (\RuntimeException $e) {
                back_with_errors(['avatar' => $e->getMessage()], '/devenir-vendeur');
            }
        }
        $id = Database::transaction(static function () use ($data, $email, $avatar) {
            $id = Database::insert('users', [
                'role' => 'vendor', 'status' => 'pending', 'name' => $data['name'], 'email' => $email,
                'phone' => Validator::normalizePhone($data['phone']),
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            Database::insert('vendor_profiles', [
                'user_id' => $id, 'shop_name' => $data['shop_name'], 'nni' => $data['nni'], 'city' => $data['city'],
                'description' => $data['description'], 'avatar_path' => $avatar,
            ]);
            return $id;
        });
        Notifier::notifyAdmins('vendor.applied', 'Nouvelle demande de boutique : ' . $data['shop_name'], $data['name'] . ' — ' . $data['city'], '/admin/vendeurs?statut=pending');
        Notifier::log('vendor.applied', 'user', $id, $data['shop_name'], $id);
        $this->success('Votre demande est envoyée. Notre équipe la vérifie et vous préviendra par e-mail.', '/connexion');
    }

    public function logout(): never
    {
        $id = Auth::id();
        Notifier::log('auth.logout', 'user', $id, null, $id);
        Session::destroy();
        Session::start();
        flash('success', 'Vous êtes déconnecté.');
        redirect('/');
    }

    public function forgotForm(): string
    {
        return $this->render('auth/forgot', ['title' => 'Mot de passe oublié'], 'layouts/auth');
    }

    /** Réponse identique que le compte existe ou non (pas d'énumération des e-mails). */
    public function forgot(): never
    {
        $email = strtolower(Request::str('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            back_with_errors(['email' => 'Saisissez une adresse e-mail valide.'], '/mot-de-passe-oublie');
        }
        $key = 'reset|' . Request::ip();
        if (!Throttle::tooMany($key, 5, 3600) && !Throttle::tooMany('reset-mail|' . $email, 3, 3600)) {
            Throttle::hit($key);
            Throttle::hit('reset-mail|' . $email);
            $user = Database::first("SELECT id, name, email FROM users WHERE email = :e AND status = 'active'", ['e' => $email]);
            if ($user) {
                $token = bin2hex(random_bytes(32));
                Database::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = :u AND used_at IS NULL', ['u' => (int) $user['id']]);
                Database::insert('password_resets', [
                    'user_id' => (int) $user['id'], 'token_hash' => hash('sha256', $token),
                    'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                ]);
                $scheme = Request::isHttps() ? 'https' : 'http';
                $link = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('/reinitialiser/' . $token);
                Mailer::send($user['email'], 'Réinitialisation de votre mot de passe', "Bonjour {$user['name']},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n$link\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.\n\nSouq Arwahil");
                Notifier::log('auth.reset_requested', 'user', (int) $user['id'], null, (int) $user['id']);
            }
        }
        $this->success('Si un compte existe avec cette adresse, un lien de réinitialisation vient d\'y être envoyé. Il est valable 1 heure.', '/connexion');
    }

    private function findReset(string $token): ?array
    {
        return Database::first(
            'SELECT * FROM password_resets WHERE token_hash = :h AND used_at IS NULL AND expires_at > NOW()',
            ['h' => hash('sha256', $token)]
        );
    }

    public function resetForm(string $token): string
    {
        if (!$this->findReset($token)) {
            $this->failure('Ce lien de réinitialisation est invalide ou expiré. Demandez-en un nouveau.', '/mot-de-passe-oublie');
        }
        return $this->render('auth/reset', ['title' => 'Nouveau mot de passe', 'token' => $token], 'layouts/auth');
    }

    public function reset(string $token): never
    {
        $reset = $this->findReset($token);
        if (!$reset) {
            $this->failure('Ce lien de réinitialisation est invalide ou expiré. Demandez-en un nouveau.', '/mot-de-passe-oublie');
        }
        $data = $this->validate(['password' => 'required|password|confirmed'], '/reinitialiser/' . $token);
        Database::transaction(static function () use ($reset, $data) {
            Database::run('UPDATE users SET password_hash = :h, password_changed_at = NOW() WHERE id = :id', ['h' => password_hash($data['password'], PASSWORD_DEFAULT), 'id' => (int) $reset['user_id']]);
            Database::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = :u AND used_at IS NULL', ['u' => (int) $reset['user_id']]);
        });
        Notifier::log('auth.reset_done', 'user', (int) $reset['user_id'], null, (int) $reset['user_id']);
        $this->success('Votre mot de passe est modifié. Vous pouvez vous connecter.', '/connexion');
    }

    /** Changement de mot de passe depuis un espace connecté (tous rôles). */
    public function changePassword(): never
    {
        $user = Database::first('SELECT * FROM users WHERE id = :id', ['id' => Auth::id()]);
        $fallback = Auth::homeFor($user['role']);
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
            back_with_errors(['current_password' => 'Le mot de passe actuel est incorrect.'], $fallback);
        }
        $data = $this->validate(['password' => 'required|password|confirmed'], $fallback);
        Database::run('UPDATE users SET password_hash = :h, password_changed_at = NOW() WHERE id = :id', ['h' => password_hash($data['password'], PASSWORD_DEFAULT), 'id' => (int) $user['id']]);
        // Les autres sessions sont invalidées ; la session courante est renouvelée.
        Auth::login(Database::first('SELECT * FROM users WHERE id = :id', ['id' => (int) $user['id']]));
        Notifier::log('auth.password_changed', 'user', (int) $user['id']);
        flash('success', 'Votre mot de passe est modifié.');
        back($fallback);
    }
}
