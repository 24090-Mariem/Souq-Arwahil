<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Upload d'images sécurisé :
 *  - contrôle de l'erreur PHP, de is_uploaded_file et de la taille ;
 *  - type MIME réel via finfo (jpeg, png, webp uniquement) — le nom et l'extension fournis sont ignorés ;
 *  - dimensions vérifiées via getimagesize ;
 *  - ré-encodage complet avec GD (supprime tout contenu caché / métadonnées), redimensionnement ;
 *  - nom aléatoire généré côté serveur, extension imposée.
 */
final class Uploader
{
    private const MIMES = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @return string chemin relatif à public/uploads (ou à storage/private si $private)
     */
    public static function image(array $file, string $folder, int $maxWidth = 1600, bool $private = false, int $minSide = 200): string
    {
        $maxBytes = (int) config('app.upload_max_bytes', 5 * 1024 * 1024);

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ((int) $file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'L\'image est trop lourde (5 Mo maximum).',
                UPLOAD_ERR_NO_FILE => 'Aucune image n\'a été envoyée.',
                default => 'L\'envoi de l\'image a échoué. Réessayez.',
            });
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Fichier non valide.');
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            throw new RuntimeException('L\'image est trop lourde (5 Mo maximum).');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!isset(self::MIMES[$mime])) {
            throw new RuntimeException('Format refusé. Formats acceptés : JPEG, PNG ou WebP.');
        }
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !isset(self::MIMES[$info['mime'] ?? ''])) {
            throw new RuntimeException('Le fichier n\'est pas une image valide.');
        }
        [$w, $h] = $info;
        if ($w < $minSide || $h < $minSide) {
            throw new RuntimeException("L'image est trop petite ({$minSide}×{$minSide} pixels minimum).");
        }
        if ($w > 8000 || $h > 8000 || $w * $h > 40_000_000) {
            throw new RuntimeException('L\'image est trop grande (8000 pixels maximum par côté).');
        }

        $src = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$src) {
            throw new RuntimeException('L\'image est illisible ou corrompue.');
        }

        $scale = min(1, $maxWidth / $w);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        $root = $private ? BASE_PATH . '/storage/private' : BASE_PATH . '/public/uploads';
        $relDir = trim($folder, '/') . '/' . date('Y/m');
        $absDir = $root . '/' . $relDir;
        if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            throw new RuntimeException('Le dossier de destination est indisponible.');
        }

        $useWebp = function_exists('imagewebp');
        $name = bin2hex(random_bytes(16)) . ($useWebp ? '.webp' : '.jpg');
        $ok = $useWebp ? imagewebp($dst, $absDir . '/' . $name, 82) : imagejpeg($dst, $absDir . '/' . $name, 85);
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('L\'enregistrement de l\'image a échoué.');
        }
        @chmod($absDir . '/' . $name, 0644);
        return $relDir . '/' . $name;
    }

    /** Supprime un fichier uploadé, uniquement s'il se trouve bien dans le dossier attendu. */
    public static function delete(?string $relative, bool $private = false): void
    {
        if (!$relative || str_contains($relative, '..') || str_starts_with($relative, 'legacy/')) {
            return; // les images historiques sont conservées
        }
        $root = realpath($private ? BASE_PATH . '/storage/private' : BASE_PATH . '/public/uploads');
        $path = realpath(($private ? BASE_PATH . '/storage/private/' : BASE_PATH . '/public/uploads/') . $relative);
        if ($root && $path && str_starts_with($path, $root . DIRECTORY_SEPARATOR) && is_file($path)) {
            @unlink($path);
        }
    }
}
