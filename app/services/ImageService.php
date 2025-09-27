<?php
/**
 * CoinSphere – ImageService
 * Ruta: /app/services/ImageService.php
 *
 * Servicio de imágenes (validación, normalización EXIF, resize, WebP opcional y guardado seguro)
 * pensado para Hostinger (PHP 8.2) con soporte GD por defecto y uso opcional de Imagick.
 *
 * Casos cubiertos:
 *  - Avatar de usuario (square cover: 64/128/256)
 *  - Imágenes de post (cover thumb 400x400, contain 1080w/1920w)
 *  - Logo y cover de comunidad (avatar 256x256, cover 1600x400)
 *  - Creatividades de anuncios (contain máx. 1200x1200 + thumb 300)
 *
 * Seguridad:
 *  - Verificación de MIME real (finfo) + límite de tamaño (MB)
 *  - Filtrado de extensiones permitidas (jpg/jpeg/png/webp)
 *  - Nombres aleatorios con whitelist de caracteres
 *  - Corrección de orientación EXIF (si disponible)
 *  - Escritura solo dentro de /public/uploads
 *
 * Helpers esperados (opcionales):
 *  - config('env.uploads.*') para sobreescribir ajustes
 *  - upload_url($path) para devolver URL absoluta si existe; si no, usa "/uploads/..."
 */

class ImageService
{
    // === Config ===
    public static function defaults(): array
    {
        $get = function ($key, $default) {
            if (function_exists('config')) {
                $v = config($key);
                return $v !== null ? $v : $default;
            }
            return $default;
        };
        return [
            'max_mb'         => (int)$get('env.uploads.max_mb', 5),
            'allowed_mime'   => (array)$get('env.uploads.allowed_mime', ['image/jpeg','image/png','image/webp']),
            'allowed_ext'    => (array)$get('env.uploads.allowed_ext', ['jpg','jpeg','png','webp']),
            'convert_webp'   => (bool)$get('env.uploads.convert_to_webp', true),
            'jpeg_quality'   => (int)$get('env.uploads.jpeg_quality', 82),
            'webp_quality'   => (int)$get('env.uploads.webp_quality', 82),
            'base_upload'    => (string)$get('env.uploads.base', 'uploads'), // relativo a /public
        ];
    }

    // === Entradas de alto nivel ===

    /**
     * Procesa y guarda un avatar de usuario (cuadrado, cover) generando 64/128/256.
     * @return array {"original","variants":{"64","128","256"},"meta":{"w","h","mime","size"}}
     */
    public static function processAvatar(array $file, int $userId, array $opts = []): array
    {
        $cfg = self::defaults();
        $dir = self::ensureDir($cfg['base_upload'] . '/avatars');
        $info = self::validateUpload($file, $opts);
        $srcPath = self::moveOriginal($file, $dir, 'u'.$userId);
        $img = self::openImage($srcPath, $info['mime']);
        $img = self::maybeFixOrientation($img, $srcPath, $info['mime']);

        $variants = [];
        foreach ([64,128,256] as $size) {
            $canvas = self::resizeCover($img, $size, $size);
            $variants[(string)$size] = self::saveVariant($canvas, $dir, basename($srcPath), $info['mime'], "avatar-{$userId}-{$size}");
            self::destroy($canvas);
        }
        self::destroy($img);

        $result = [
            'original' => self::toPublicUrl($srcPath),
            'variants' => $variants,
            'meta' => [ 'w' => $info['width'], 'h' => $info['height'], 'mime' => $info['mime'], 'size' => $info['size'] ],
        ];
        return $result;
    }

    /**
     * Procesa imágenes de un post (thumb cover 400x400, medium 1080w contain, large 1920w contain).
     * Devuelve una lista de imágenes con sus variantes.
     * @param array $files Arreglo de entradas $_FILES (puede venir de input multiple)
     */
    public static function processPostImages(array $files, int $userId, ?int $postId = null, array $opts = []): array
    {
        $cfg = self::defaults();
        $dir = self::ensureDir($cfg['base_upload'] . '/posts');
        $items = self::normalizeFilesArray($files);
        $out = [];
        $i = 0;
        foreach ($items as $f) {
            $i++;
            $info = self::validateUpload($f, $opts);
            $prefix = 'p'.($postId ?? ('t'.time())).'-u'.$userId.'-i'.$i;
            $srcPath = self::moveOriginal($f, $dir, $prefix);
            $img = self::openImage($srcPath, $info['mime']);
            $img = self::maybeFixOrientation($img, $srcPath, $info['mime']);

            // Variantes
            $thumb  = self::resizeCover($img, 400, 400);
            $medium = self::resizeContain($img, 1080, 1080);
            $large  = self::resizeContain($img, 1920, 1920);

            $res = [
                'original' => self::toPublicUrl($srcPath),
                'variants' => [
                    'thumb'  => self::saveVariant($thumb,  $dir, basename($srcPath), $info['mime'], $prefix.'-thumb'),
                    'medium' => self::saveVariant($medium, $dir, basename($srcPath), $info['mime'], $prefix.'-medium'),
                    'large'  => self::saveVariant($large,  $dir, basename($srcPath), $info['mime'], $prefix.'-large'),
                ],
                'meta' => [ 'w' => $info['width'], 'h' => $info['height'], 'mime' => $info['mime'], 'size' => $info['size'] ],
            ];
            $out[] = $res;

            self::destroy($thumb); self::destroy($medium); self::destroy($large); self::destroy($img);
        }
        return $out;
    }

    /**
     * Procesa imágenes de comunidad.
     * $kind = 'avatar' (256x256 cover) | 'cover' (1600x400 cover)
     */
    public static function processCommunityImage(array $file, int $communityId, string $kind = 'avatar', array $opts = []): array
    {
        $cfg = self::defaults();
        $dir = self::ensureDir($cfg['base_upload'] . '/communities');
        $info = self::validateUpload($file, $opts);
        $prefix = 'c'.$communityId.'-'.($kind==='cover'?'cover':'avatar');
        $srcPath = self::moveOriginal($file, $dir, $prefix);
        $img = self::openImage($srcPath, $info['mime']);
        $img = self::maybeFixOrientation($img, $srcPath, $info['mime']);

        if ($kind === 'cover') {
            $cover = self::resizeCover($img, 1600, 400);
            $out = [
                'original' => self::toPublicUrl($srcPath),
                'variants' => [ 'cover' => self::saveVariant($cover, $dir, basename($srcPath), $info['mime'], $prefix) ],
                'meta' => [ 'w' => $info['width'], 'h' => $info['height'], 'mime' => $info['mime'], 'size' => $info['size'] ],
            ];
            self::destroy($cover);
        } else {
            $a256 = self::resizeCover($img, 256, 256);
            $out = [
                'original' => self::toPublicUrl($srcPath),
                'variants' => [ 'avatar' => self::saveVariant($a256, $dir, basename($srcPath), $info['mime'], $prefix.'-256') ],
                'meta' => [ 'w' => $info['width'], 'h' => $info['height'], 'mime' => $info['mime'], 'size' => $info['size'] ],
            ];
            self::destroy($a256);
        }
        self::destroy($img);
        return $out;
    }

    /**
     * Procesa imagen de anuncio: contain máx. 1200x1200 + thumb 300.
     */
    public static function processAdImage(array $file, int $ownerId, array $opts = []): array
    {
        $cfg = self::defaults();
        $dir = self::ensureDir($cfg['base_upload'] . '/ads');
        $info = self::validateUpload($file, $opts);
        $prefix = 'ad-o'.$ownerId.'-'.time();
        $srcPath = self::moveOriginal($file, $dir, $prefix);
        $img = self::openImage($srcPath, $info['mime']);
        $img = self::maybeFixOrientation($img, $srcPath, $info['mime']);

        $max = self::resizeContain($img, 1200, 1200);
        $thumb = self::resizeContain($img, 300, 300);
        $out = [
            'original' => self::toPublicUrl($srcPath),
            'variants' => [
                'max'   => self::saveVariant($max,   $dir, basename($srcPath), $info['mime'], $prefix.'-1200'),
                'thumb' => self::saveVariant($thumb, $dir, basename($srcPath), $info['mime'], $prefix.'-300'),
            ],
            'meta' => [ 'w' => $info['width'], 'h' => $info['height'], 'mime' => $info['mime'], 'size' => $info['size'] ],
        ];
        self::destroy($max); self::destroy($thumb); self::destroy($img);
        return $out;
    }

    // === Validación & movimiento ===

    /**
     * Valida un archivo de imagen subido.
     * @return array { width, height, mime, size }
     * @throws RuntimeException
     */
    public static function validateUpload(array $file, array $opts = []): array
    {
        $cfg = self::defaults();
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Archivo inválido.');
        }
        $size = (int)($file['size'] ?? 0);
        $maxBytes = (int)$cfg['max_mb'] * 1024 * 1024;
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Tamaño de archivo no permitido.');
        }
        $mime = self::realMime($file['tmp_name']);
        if (!in_array($mime, $cfg['allowed_mime'], true)) {
            throw new RuntimeException('Tipo de archivo no permitido: '.$mime);
        }
        $ext = strtolower(pathinfo($file['name'] ?? ('f'.time()), PATHINFO_EXTENSION));
        if (!in_array($ext, $cfg['allowed_ext'], true)) {
            throw new RuntimeException('Extensión no permitida: .'.$ext);
        }
        [$w,$h] = @getimagesize($file['tmp_name']) ?: [0,0];
        if ($w <= 0 || $h <= 0) {
            throw new RuntimeException('Imagen corrupta o no soportada.');
        }
        return [ 'width' => $w, 'height' => $h, 'mime' => $mime, 'size' => $size ];
    }

    /**
     * Mueve el original al directorio destino con un nombre seguro y aleatorio.
     * Devuelve la ruta absoluta final dentro de /public.
     */
    protected static function moveOriginal(array $file, string $dir, string $prefix = 'img'): string
    {
        $ext = strtolower(pathinfo($file['name'] ?? 'img', PATHINFO_EXTENSION));
        $safe = self::safeBase($prefix) . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = rtrim(self::publicPath(), '/') . '/' . trim($dir, '/') . '/' . $safe;
        self::ensureDir($dir);
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }
        @chmod($dest, 0644);
        return $dest;
    }

    // === Resize (GD con fallback a Imagick si está disponible) ===

    protected static function openImage(string $path, string $mime)
    {
        if (class_exists('Imagick')) {
            $im = new Imagick();
            $im->readImage($path);
            return $im; // usado como recurso en métodos *Imagick
        }
        switch ($mime) {
            case 'image/jpeg': return imagecreatefromjpeg($path);
            case 'image/png':  return imagecreatefrompng($path);
            case 'image/webp': return function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : imagecreatefrompng($path);
            default: throw new RuntimeException('MIME no soportado: '.$mime);
        }
    }

    protected static function destroy($img): void
    {
        if ($img instanceof Imagick) { $img->clear(); $img->destroy(); return; }
        if (is_resource($img)) { imagedestroy($img); }
    }

    protected static function maybeFixOrientation($img, string $path, string $mime)
    {
        if ($img instanceof Imagick) {
            try {
                $orientation = $img->getImageOrientation();
                switch ($orientation) {
                    case Imagick::ORIENTATION_BOTTOMRIGHT: $img->rotateImage('#000', 180); break;
                    case Imagick::ORIENTATION_RIGHTTOP:    $img->rotateImage('#000', 90);  break;
                    case Imagick::ORIENTATION_LEFTBOTTOM:  $img->rotateImage('#000', -90); break;
                }
                $img->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
            } catch (Throwable $e) { /* ignore */ }
            return $img;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($path);
                if (!empty($exif['Orientation'])) {
                    $or = (int)$exif['Orientation'];
                    if ($or === 3 || $or === 6 || $or === 8) {
                        $angle = ($or === 3 ? 180 : ($or === 6 ? -90 : 90));
                        $rot = imagerotate($img, $angle, 0);
                        if ($rot) { $img = $rot; }
                    }
                }
            } catch (Throwable $e) { /* ignore */ }
        }
        return $img;
    }

    protected static function resizeCover($img, int $w, int $h)
    {
        if ($img instanceof Imagick) {
            $cl = clone $img; $cl->cropThumbnailImage($w, $h); $cl->setImagePage(0,0,0,0); return $cl;
        }
        $srcW = imagesx($img); $srcH = imagesy($img);
        $srcRatio = $srcW / max(1,$srcH); $dstRatio = $w / max(1,$h);
        if ($srcRatio > $dstRatio) { // más ancho → recorta lados
            $newH = $h; $newW = (int)round($h * $srcRatio);
        } else { // más alto → recorta arriba/abajo
            $newW = $w; $newH = (int)round($w / $srcRatio);
        }
        $tmp = imagecreatetruecolor($newW, $newH);
        imagealphablending($tmp, false); imagesavealpha($tmp, true);
        imagecopyresampled($tmp, $img, 0,0, 0,0, $newW, $newH, $srcW, $srcH);
        // recorte central
        $x = (int)max(0, ($newW - $w) / 2); $y = (int)max(0, ($newH - $h) / 2);
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false); imagesavealpha($out, true);
        imagecopy($out, $tmp, 0,0, $x,$y, $w,$h);
        imagedestroy($tmp);
        return $out;
    }

    protected static function resizeContain($img, int $maxW, int $maxH)
    {
        if ($img instanceof Imagick) {
            $cl = clone $img; $cl->thumbnailImage($maxW, $maxH, true, true); $cl->setImagePage(0,0,0,0); return $cl;
        }
        $srcW = imagesx($img); $srcH = imagesy($img);
        $ratio = min($maxW / max(1,$srcW), $maxH / max(1,$srcH), 1.0);
        $w = (int)floor($srcW * $ratio); $h = (int)floor($srcH * $ratio);
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false); imagesavealpha($out, true);
        imagecopyresampled($out, $img, 0,0, 0,0, $w,$h, $srcW,$srcH);
        return $out;
    }

    protected static function saveVariant($img, string $dir, string $baseName, string $srcMime, string $label): string
    {
        $cfg = self::defaults();
        $dirAbs = rtrim(self::publicPath(), '/') . '/' . trim($dir, '/');
        $nameNoExt = pathinfo($baseName, PATHINFO_FILENAME);
        $saveAsWebp = $cfg['convert_webp'] && function_exists('imagewebp');

        if ($img instanceof Imagick) {
            $im = clone $img; $outPath = $dirAbs . '/' . self::safeBase($label) . ($saveAsWebp?'.webp':'.jpg');
            try {
                $im->setImageCompressionQuality($saveAsWebp ? $cfg['webp_quality'] : $cfg['jpeg_quality']);
                $im->stripImage();
                if ($saveAsWebp) { $im->setImageFormat('webp'); }
                else { $im->setImageFormat('jpeg'); $im->setOption('jpeg:extent','0MiB'); }
                $im->writeImage($outPath);
                @chmod($outPath, 0644);
            } finally { $im->clear(); $im->destroy(); }
            return self::toPublicUrl($outPath);
        }

        if ($saveAsWebp) {
            $outPath = $dirAbs . '/' . self::safeBase($label) . '.webp';
            imagewebp($img, $outPath, $cfg['webp_quality']);
            @chmod($outPath, 0644);
            return self::toPublicUrl($outPath);
        }
        // JPEG por defecto
        $outPath = $dirAbs . '/' . self::safeBase($label) . '.jpg';
        imagejpeg($img, $outPath, $cfg['jpeg_quality']);
        @chmod($outPath, 0644);
        return self::toPublicUrl($outPath);
    }

    // === Utilidades ===

    protected static function normalizeFilesArray(array $files): array
    {
        // Soporta tanto input simple como múltiple
        if (isset($files['name']) && is_array($files['name'])) {
            $n = count($files['name']); $out = [];
            for ($i=0; $i<$n; $i++) {
                $out[] = [
                    'name' => $files['name'][$i] ?? null,
                    'type' => $files['type'][$i] ?? null,
                    'tmp_name' => $files['tmp_name'][$i] ?? null,
                    'error' => $files['error'][$i] ?? null,
                    'size' => $files['size'][$i] ?? null,
                ];
            }
            return $out;
        }
        return [$files];
    }

    protected static function safeBase(string $name): string
    {
        $name = strtolower($name);
        $name = preg_replace('~[^a-z0-9\-_.]+~', '-', $name);
        $name = trim($name, '-_.');
        return $name ?: ('img-'.time());
    }

    protected static function ensureDir(string $rel): string
    {
        $abs = rtrim(self::publicPath(), '/') . '/' . trim($rel, '/');
        if (!is_dir($abs)) { @mkdir($abs, 0775, true); }
        if (!is_dir($abs) || !is_writable($abs)) {
            throw new RuntimeException('No se puede escribir en: '.$abs);
        }
        return $rel;
    }

    protected static function publicPath(): string
    {
        if (defined('PUBLIC_PATH')) return (string)PUBLIC_PATH;
        $p = realpath(dirname(__DIR__, 2).'/public');
        return $p ?: getcwd();
    }

    protected static function toPublicUrl(string $absPath): string
    {
        $public = rtrim(self::publicPath(), '/');
        if (strpos($absPath, $public) === 0) {
            $rel = ltrim(substr($absPath, strlen($public)), '/');
            if (function_exists('upload_url')) {
                // Si existe, delega a helper (para dominios/CDN). Si no, forma con /$rel
                try { $u = upload_url($rel); if ($u) return $u; } catch (Throwable $e) { /* ignore */ }
            }
            return '/'.$rel;
        }
        return $absPath; // fallback
    }

    protected static function realMime(string $path): string
    {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $m = finfo_file($f, $path) ?: 'application/octet-stream';
        finfo_close($f);
        return $m;
    }
}
