<?php
declare(strict_types=1);

/*
 * Point d'entrée commun : autoload PSR-4 (App\ => app/), environnement,
 * configuration, gestion des erreurs. Utilisé par public/index.php et bin/*.
 */

define('BASE_PATH', dirname(__DIR__));

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (strncmp($class, 'App\\', 4) !== 0) {
            return;
        }
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');
App\Core\Config::load(BASE_PATH . '/config');

date_default_timezone_set((string) config('app.timezone', 'Africa/Nouakchott'));
mb_internal_encoding('UTF-8');

App\Core\ErrorHandler::register((bool) config('app.debug', false));
