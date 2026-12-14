<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

/** Sert les justificatifs de paiement (stockage privé) après contrôle d'autorisation. */
final class MediaController extends Controller
{
    public function proof(int $id): never
    {
        $payment = Database::first(
            'SELECT p.proof_path, o.client_id FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.id = :id',
            ['id' => $id]
        );
        if (!$payment || !$payment['proof_path']) {
            $this->abort(404);
        }
        if (!Auth::is('admin') && (int) $payment['client_id'] !== Auth::id()) {
            $this->abort(403);
        }
        $root = realpath(BASE_PATH . '/storage/private');
        $file = realpath(BASE_PATH . '/storage/private/' . $payment['proof_path']);
        if (!$root || !$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
            $this->abort(404);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, ['image/webp', 'image/jpeg', 'image/png'], true)) {
            $this->abort(404);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="justificatif-' . $id . '"');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }
}
