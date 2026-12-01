<?php
declare(strict_types=1);

namespace Blog\Core;

use UnexpectedValueException;

final class Upload
{
    private const MAX_BYTES = 5242880;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function storeCover(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !isset($file['tmp_name'])) {
            throw new UnexpectedValueException('Le téléversement de l’image a échoué.');
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new UnexpectedValueException('L’image ne doit pas dépasser 5 Mo.');
        }

        $temporaryFile = (string) $file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryFile);
        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime]) || @getimagesize($temporaryFile) === false) {
            throw new UnexpectedValueException('Formats acceptés : JPEG, PNG et WebP.');
        }

        $directory = dirname(__DIR__, 2) . '/public/assets/uploads';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new UnexpectedValueException('Le dossier de téléversement est indisponible.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        if (!move_uploaded_file($temporaryFile, $directory . '/' . $filename)) {
            throw new UnexpectedValueException('Impossible d’enregistrer l’image.');
        }
        return 'uploads/' . $filename;
    }

    public static function remove(?string $relativePath): void
    {
        if ($relativePath === null || !preg_match('/^uploads\/[a-f0-9]{32}\.(?:jpg|png|webp)$/', $relativePath)) {
            return;
        }
        $file = dirname(__DIR__, 2) . '/public/assets/' . $relativePath;
        if (is_file($file)) {
            unlink($file);
        }
    }
}
