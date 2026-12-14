<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Session;
use App\Core\View;

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/** Échappement HTML contextuel (contenu texte et attributs entre guillemets). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/**
 * Préfixe d'URL de l'application ("" en hébergement à la racine, "/PI-master" sous WAMP).
 * Fonctionne que l'on passe par la racine du projet (réécriture .htaccess) ou par public/.
 */
function url_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = (string) config('app.url', '');
    if ($configured !== '') {
        return $base = rtrim((string) parse_url($configured, PHP_URL_PATH), '/');
    }
    if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_URI'])) {
        return $base = '';
    }
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($scriptDir !== '' && str_ends_with($scriptDir, '/public') && !str_starts_with($uri, $scriptDir . '/') && $uri !== $scriptDir) {
        $scriptDir = substr($scriptDir, 0, -7);
    }
    return $base = $scriptDir;
}

function url(string $path = '/', array $query = []): string
{
    $q = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return url_base_path() . '/' . ltrim($path, '/') . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** URL d'un fichier uploadé public (chemin relatif à public/uploads). */
function upload_url(?string $path, string $fallback = 'img/placeholder.svg'): string
{
    if (!$path) {
        return asset($fallback);
    }
    return url('uploads/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/')))));
}

function redirect(string $path, int $status = 303): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

/** Redirection vers la page précédente si elle appartient au site, sinon vers $fallback. */
function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        $path = (string) parse_url($ref, PHP_URL_PATH);
        $base = url_base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $query = parse_url($ref, PHP_URL_QUERY);
        redirect(($path ?: '/') . ($query ? '?' . $query : ''));
    }
    redirect($fallback);
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function flash(string $key, mixed $value): void
{
    Session::flash($key, $value);
}

/** Valeur précédemment saisie (après une erreur de validation). */
function old(string $key, mixed $default = ''): string
{
    $old = Session::getFlash('_old', []);
    $value = $old[$key] ?? $default;
    return is_scalar($value) ? (string) $value : (string) $default;
}

/** Ancienne saisie d'un champ multiple (cases à cocher name="x[]"), ou null si aucune saisie renvoyée. */
function old_array(string $key): ?array
{
    $old = Session::getFlash('_old', []);
    if (!$old) {
        return null;
    }
    return array_map('intval', (array) ($old[$key] ?? []));
}

function errors(): array
{
    return Session::getFlash('_errors', []);
}

function error_for(string $field): string
{
    $err = errors()[$field] ?? null;
    return $err ? '<p class="field-error" id="err-' . e($field) . '">' . e($err) . '</p>' : '';
}

/** Attributs ARIA pour un champ potentiellement en erreur. */
function aria_for(string $field): string
{
    return isset(errors()[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
}

/** Renvoie à la page précédente avec erreurs et saisie (hors mots de passe). */
function back_with_errors(array $errors, string $fallback = '/'): never
{
    $input = $_POST;
    foreach (array_keys($input) as $k) {
        if (str_contains((string) $k, 'password') || $k === '_token') {
            unset($input[$k]);
        }
    }
    Session::flash('_errors', $errors);
    Session::flash('_old', $input);
    Session::flash('error', 'Certains champs doivent être corrigés.');
    back($fallback);
}

function auth(): ?array
{
    return Auth::user();
}

function view(string $view, array $data = [], ?string $layout = 'layouts/public'): string
{
    return View::render($view, $data, $layout);
}

function partial(string $name, array $data = []): string
{
    return View::capture('partials/' . $name, $data);
}

function money(float|int|string|null $amount): string
{
    return number_format((float) $amount, 0, ',', "\u{202F}") . "\u{00A0}MRU";
}

function date_fr(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withTime ? $out . ' à ' . date('H:i', $ts) : $out;
}

function slugify(string $text): string
{
    $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) ?: strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-') ?: 'n-a';
}

function excerpt(?string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)) . '…' : $text;
}

function is_active_path(string $prefix): bool
{
    $path = \App\Core\Request::path();
    return $prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, $prefix . '/'));
}

function setting(string $key, string $default = ''): string
{
    return \App\Models\Setting::get($key, $default);
}

/** Icône SVG (jeu de tracés inspiré de Lucide, licence ISC), décorative par défaut. */
function icon(string $name, string $class = 'icon', ?string $label = null): string
{
    $paths = \App\Core\Icons::get($name);
    $a11y = $label ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true" focusable="false"';
    return '<svg class="' . e($class) . '" ' . $a11y . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
}

function status_label(string $status): string
{
    return \App\Services\OrderService::STATUS_LABELS[$status] ?? \App\Services\OrderService::PAYMENT_LABELS[$status] ?? ucfirst($status);
}
