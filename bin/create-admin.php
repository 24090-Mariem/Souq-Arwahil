<?php
declare(strict_types=1);

/*
 * Création sécurisée d'un administrateur (ligne de commande uniquement —
 * aucune inscription publique d'administrateur n'existe dans l'application).
 *
 *   php bin/create-admin.php
 *   php bin/create-admin.php --name="Nom" --email=admin@example.com
 * Le mot de passe est toujours demandé de façon interactive (jamais en argument),
 * sauf pour les tests automatisés via la variable d'environnement ADMIN_PASSWORD.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Validator;

if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}

$opts = getopt('', ['name:', 'email:']);
$ask = static function (string $label, bool $hidden = false): string {
    echo $label;
    if ($hidden && DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
        $v = trim((string) fgets(STDIN));
        system('stty echo');
        echo PHP_EOL;
        return $v;
    }
    if ($hidden && DIRECTORY_SEPARATOR === '\\') {
        // Windows : saisie masquée via PowerShell (rien ne s'affiche à l'écran).
        $cmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
             . '[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
        $v = shell_exec($cmd);
        if (is_string($v)) {
            return trim($v);
        }
    }
    return trim((string) fgets(STDIN));
};

$name = $opts['name'] ?? $ask('Nom complet : ');
$email = strtolower($opts['email'] ?? $ask('E-mail : '));
$password = getenv('ADMIN_PASSWORD') ?: $ask('Mot de passe (8 caractères min., lettre + chiffre) : ', true);
$confirm = getenv('ADMIN_PASSWORD') ?: $ask('Confirmez le mot de passe : ', true);

$errors = Validator::make(
    ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
    ['name' => 'required|max:120', 'email' => 'required|email', 'password' => 'required|password|confirmed']
);
if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
if (Database::value('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
    fwrite(STDERR, "Un compte existe déjà avec cet e-mail.\n");
    exit(1);
}

$id = Database::insert('users', [
    'role' => 'admin',
    'status' => 'active',
    'name' => $name,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
]);
Database::insert('activity_logs', ['user_id' => $id, 'action' => 'admin.created_cli', 'entity_type' => 'user', 'entity_id' => $id, 'details' => 'Création en ligne de commande']);

echo "Administrateur #$id créé : $email\n";
