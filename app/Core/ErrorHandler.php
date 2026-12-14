<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Les erreurs sont journalisées dans storage/logs/app.log.
 * En production, le visiteur ne voit qu'une page générique (jamais d'erreur SQL).
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');

        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }
            throw new \ErrorException($message, 0, $level, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);
    }

    public static function log(string $message): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents($dir . '/app.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public static function handle(Throwable $e): void
    {
        self::log(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL . $e->getTraceAsString());

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $e->getMessage() . PHP_EOL . (self::$debug ? $e->getTraceAsString() . PHP_EOL : ''));
            exit(1);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        if (self::$debug) {
            echo '<pre style="padding:1rem;white-space:pre-wrap">' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
            return;
        }
        try {
            echo View::render('errors/500', ['title' => 'Erreur interne'], 'layouts/minimal');
        } catch (Throwable) {
            echo '<!doctype html><meta charset="utf-8"><title>Erreur</title><p>Une erreur interne est survenue. Réessayez dans quelques instants.</p>';
        }
    }
}
