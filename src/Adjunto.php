<?php
declare(strict_types=1);

/**
 * Subida de documentos e imágenes para solicitudes de ascenso.
 *
 * El límite propio es de 10 MB por archivo, pero nunca se promete más de lo
 * que el servidor acepta: limiteEfectivo() combina upload_max_filesize y
 * post_max_size. Si el hosting solo permite 2 MB, la app lo muestra en vez de
 * fallar con un error opaco.
 */
final class Adjunto
{
    public const MAX_BYTES   = 10 * 1024 * 1024; // 10 MB
    public const MAX_ARCHIVOS = 5;

    /** extension => mime aceptado */
    private const TIPOS = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    public static function limiteEfectivo(): int
    {
        $limite = self::MAX_BYTES;
        $subida = self::aBytes((string) ini_get('upload_max_filesize'));
        if ($subida > 0) {
            $limite = min($limite, $subida);
        }
        $post = self::aBytes((string) ini_get('post_max_size'));
        if ($post > 0) {
            $limite = min($limite, $post);
        }
        return $limite;
    }

    public static function limiteTexto(): string
    {
        return number_format(self::limiteEfectivo() / 1048576, 0) . ' MB';
    }

    public static function tiposTexto(): string
    {
        return 'PDF, JPG, PNG o WebP';
    }

    /**
     * Guarda un archivo subido y devuelve sus datos, o null si no se envió.
     *
     * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int} $archivo
     * @return array{nombre:string,ruta:string,mime:string,tamano:int}|null
     */
    public static function guardar(array $archivo, string $carpeta): ?array
    {
        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('El archivo supera el límite del servidor (' . self::limiteTexto() . ').');
        }
        if ($error === UPLOAD_ERR_PARTIAL) {
            throw new RuntimeException('La subida se interrumpió. Intenta de nuevo.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir el archivo.');
        }

        $tmp  = (string) ($archivo['tmp_name'] ?? '');
        $size = (int) ($archivo['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Archivo no válido.');
        }
        if ($size <= 0) {
            throw new RuntimeException('El archivo está vacío.');
        }
        if ($size > self::limiteEfectivo()) {
            throw new RuntimeException('Cada archivo debe pesar como máximo ' . self::limiteTexto() . '.');
        }

        $mime = self::detectarMime($tmp);
        $extension = array_search($mime, self::TIPOS, true);
        if ($extension === false) {
            throw new RuntimeException('Formato no permitido. Usa ' . self::tiposTexto() . '.');
        }

        $nombreOriginal = self::limpiarNombre((string) ($archivo['name'] ?? 'archivo.' . $extension));

        $carpeta = preg_replace('/[^a-z0-9_-]+/i', '', $carpeta) ?: 'ascensos';
        $dir = dirname(__DIR__) . '/uploads/' . $carpeta;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta de subidas.');
        }
        if (!is_writable($dir)) {
            throw new RuntimeException('La carpeta de subidas no tiene permisos de escritura.');
        }

        $destino = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return [
            'nombre' => $nombreOriginal,
            'ruta'   => 'uploads/' . $carpeta . '/' . basename($destino),
            'mime'   => $mime,
            'tamano' => $size,
        ];
    }

    /** Valida y guarda varios archivos del mismo input (name="archivos[]"). */
    public static function guardarVarios(string $campo, string $carpeta): array
    {
        if (!isset($_FILES[$campo]) || !is_array($_FILES[$campo]['name'] ?? null)) {
            return [];
        }

        $archivos = [];
        $total = count($_FILES[$campo]['name']);
        if ($total > self::MAX_ARCHIVOS) {
            throw new RuntimeException('Puedes adjuntar como máximo ' . self::MAX_ARCHIVOS . ' archivos.');
        }

        try {
            for ($i = 0; $i < $total; $i++) {
                $uno = [
                    'name'     => $_FILES[$campo]['name'][$i] ?? '',
                    'type'     => $_FILES[$campo]['type'][$i] ?? '',
                    'tmp_name' => $_FILES[$campo]['tmp_name'][$i] ?? '',
                    'error'    => $_FILES[$campo]['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES[$campo]['size'][$i] ?? 0,
                ];
                $guardado = self::guardar($uno, $carpeta);
                if ($guardado !== null) {
                    $archivos[] = $guardado;
                }
            }
        } catch (RuntimeException $e) {
            // Si un archivo falla, no dejamos los anteriores huérfanos en disco.
            foreach ($archivos as $g) {
                @unlink(dirname(__DIR__) . '/' . $g['ruta']);
            }
            throw $e;
        }

        return $archivos;
    }

    public static function formatearTamano(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    private static function detectarMime(string $tmp): string
    {
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) finfo_file($finfo, $tmp);
                finfo_close($finfo);
            }
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = (string) mime_content_type($tmp);
        }
        if ($mime === '' && @getimagesize($tmp) !== false) {
            $mime = (string) (getimagesize($tmp)['mime'] ?? '');
        }
        // Algunos servidores devuelven "application/octet-stream" para PDF válidos.
        if ($mime === 'application/octet-stream' || $mime === '') {
            $cabecera = (string) @file_get_contents($tmp, false, null, 0, 5);
            if ($cabecera === '%PDF-') {
                $mime = 'application/pdf';
            }
        }
        return strtolower($mime);
    }

    private static function limpiarNombre(string $nombre): string
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre) ?? '';
        $nombre = trim($nombre);
        return $nombre === '' ? 'archivo' : mb_substr($nombre, 0, 160);
    }

    private static function aBytes(string $valor): int
    {
        $valor = trim($valor);
        if ($valor === '' || $valor === '-1') {
            return 0;
        }
        $numero = (float) $valor;
        return match (strtoupper(substr($valor, -1))) {
            'G' => (int) ($numero * 1024 * 1024 * 1024),
            'M' => (int) ($numero * 1024 * 1024),
            'K' => (int) ($numero * 1024),
            default => (int) $numero,
        };
    }
}
