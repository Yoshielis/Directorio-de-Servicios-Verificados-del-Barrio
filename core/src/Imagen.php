<?php
declare(strict_types=1);

/**
 * Validación y almacenamiento seguro de imágenes opcionales.
 */
final class Imagen
{
    private const TIPOS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public const MAX_BYTES = 5_242_880; // 5 MB

    /** Devuelve una URL http(s) o una ruta relativa local; nunca javascript/data. */
    public static function normalizar(?string $src): ?string
    {
        $src = trim((string) $src);
        if ($src === '') {
            return null;
        }

        // Bloquea esquemas peligrosos y CR/LF. No admite data: por defecto.
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $src)
            && !preg_match('#^https?://#i', $src)) {
            return null;
        }
        if (str_contains($src, "\r") || str_contains($src, "\n")) {
            return null;
        }
        if (str_starts_with($src, '//')) {
            return null;
        }

        return $src;
    }

    public static function url(?string $src): string
    {
        $src = self::normalizar($src);
        if ($src === null) {
            return '';
        }
        if (preg_match('#^https?://#i', $src) || str_starts_with($src, '/')) {
            return $src;
        }
        $rel = ltrim($src, '/');
        // En la BD se guarda uploads/...; el archivo físico vive en storage/.
        if (str_starts_with($rel, 'uploads/')) {
            $rel = 'storage/' . $rel;
        }
        return Auth::baseUrl() . '/' . $rel;
    }

    /**
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $archivo
     */
    public static function guardar(array $archivo, string $carpeta): ?string
    {
        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir la imagen.');
        }

        $tmp = (string) ($archivo['tmp_name'] ?? '');
        $size = (int) ($archivo['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Archivo de imagen no válido.');
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
        }

        $info = @getimagesize($tmp);
        if ($info === false) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }
        $mime = (string) ($info['mime'] ?? '');
        if (!isset(self::TIPOS[$mime])) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WebP o GIF.');
        }

        $carpeta = preg_replace('/[^a-z0-9_-]+/i', '', $carpeta) ?: 'imagenes';
        $dir = dirname(__DIR__, 2) . '/storage/uploads/' . $carpeta;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta uploads.');
        }
        if (!is_writable($dir)) {
            throw new RuntimeException('La carpeta uploads no tiene permisos de escritura.');
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . self::TIPOS[$mime];
        $destino = $dir . '/' . $nombre;
        if (!move_uploaded_file($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }

        return 'uploads/' . $carpeta . '/' . $nombre;
    }
}
