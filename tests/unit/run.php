<?php
declare(strict_types=1);

/* Tests unitaires sans base de données :  php tests/unit/run.php */

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Uploader;
use App\Core\Validator;

$pass = 0;
$fail = 0;
function t(string $label, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS ' : '  FAIL ') . $label . PHP_EOL;
}
$errs = static fn (array $data, array $rules): array => Validator::make($data, $rules);

echo "== Validator\n";
t('required refuse une chaîne vide', isset($errs(['a' => ''], ['a' => 'required'])['a']));
t('required refuse des espaces seuls', isset($errs(['a' => '   '], ['a' => 'required'])['a']));
t('email valide accepté', $errs(['e' => 'aicha@example.test'], ['e' => 'email']) === []);
t('email invalide refusé', isset($errs(['e' => 'aicha@'], ['e' => 'email'])['e']));
foreach (['22123456', '36123456', '46123456', '+22222123456', '22 12 34 56'] as $p) {
    t("téléphone mauritanien accepté : $p", $errs(['p' => $p], ['p' => 'phone']) === []);
}
foreach (['12345678', '5612345', '2212345678', 'abc'] as $p) {
    t("téléphone invalide refusé : $p", isset($errs(['p' => $p], ['p' => 'phone'])['p']));
}
t('normalisation du téléphone (+222, espaces)', Validator::normalizePhone('+222 22 12 34 56') === '22123456');
t('mot de passe trop faible refusé (lettres seules)', isset($errs(['p' => 'abcdefghij'], ['p' => 'password'])['p']));
t('mot de passe trop court refusé', isset($errs(['p' => 'ab1'], ['p' => 'password'])['p']));
t('mot de passe conforme accepté', $errs(['p' => 'Melhfa2026'], ['p' => 'password']) === []);
t('confirmation différente refusée', isset($errs(['password' => 'Melhfa2026', 'password_confirmation' => 'Autre2026'], ['password' => 'confirmed'])['password']));
t('NNI à 10 chiffres accepté', $errs(['n' => '1234567890'], ['n' => 'nni']) === []);
t('NNI à 9 chiffres refusé', isset($errs(['n' => '123456789'], ['n' => 'nni'])['n']));
t('numeric refuse « 12abc »', isset($errs(['x' => '12abc'], ['x' => 'numeric'])['x']));
t('integer refuse « 1.5 »', isset($errs(['x' => '1.5'], ['x' => 'integer'])['x']));
t('in refuse une valeur hors liste', isset($errs(['s' => 'paid'], ['s' => 'in:active,draft'])['s']));
t('url_path accepte /categorie/bijoux', $errs(['u' => '/categorie/bijoux'], ['u' => 'url_path']) === []);
foreach (['https://evil.test', '//evil.test', 'javascript:alert(1)'] as $u) {
    t("url_path refuse un lien externe : $u", isset($errs(['u' => $u], ['u' => 'url_path'])['u']));
}
t('règle facultative ignorée si vide', $errs(['e' => ''], ['e' => 'email']) === []);

echo "== Aides d'affichage\n";
t('e() échappe < > " \' &', in_array(e('<a href="x">\'&'), ['&lt;a href=&quot;x&quot;&gt;&#039;&amp;', '&lt;a href=&quot;x&quot;&gt;&apos;&amp;'], true));
t('money() formate en MRU', money(1500) === "1\u{202F}500\u{00A0}MRU");
t('slugify() translittère et nettoie', slugify('Bijoux en argent — Adrar !') === 'bijoux-en-argent-adrar');
t('slugify() gère l\'arabe', slugify('ملحفة') !== '' && preg_match('/^[a-z0-9-]+$/', slugify('ملحفة')) === 1);

echo "== Uploader\n";
$tmp = tempnam(sys_get_temp_dir(), 'up');
imagejpeg(imagecreatetruecolor(400, 400), $tmp);
try {
    Uploader::image(['name' => 'x.jpg', 'type' => 'image/jpeg', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)], 'tests');
    t('fichier non issu d\'un envoi HTTP refusé', false);
} catch (RuntimeException) {
    t('fichier non issu d\'un envoi HTTP refusé', true);
}
try {
    Uploader::image(['name' => 'x.jpg', 'type' => 'image/jpeg', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0], 'tests');
    t('erreur d\'envoi (taille) refusée', false);
} catch (RuntimeException) {
    t('erreur d\'envoi (taille) refusée', true);
}
unlink($tmp);
$before = is_file(BASE_PATH . '/public/uploads/legacy/logo.jpg');
Uploader::delete('legacy/logo.jpg');
t('Uploader::delete ne supprime jamais un fichier importé (legacy/)', !$before || is_file(BASE_PATH . '/public/uploads/legacy/logo.jpg'));
Uploader::delete('../../app/bootstrap.php');
t('Uploader::delete refuse de sortir du dossier uploads', is_file(BASE_PATH . '/app/bootstrap.php'));

echo PHP_EOL, "Total : ", $pass + $fail, " — $pass réussis, $fail en échec.", PHP_EOL;
exit($fail === 0 ? 0 : 1);
