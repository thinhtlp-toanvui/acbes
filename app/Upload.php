<?php

namespace App;

use RuntimeException;

final class Upload
{
    private const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_SIDE = 2400;

    /** Largest file the server and this class both accept, in MB, for help texts. */
    public static function limit(): int
    {
        $bytes = static fn(string $v): float => (float) $v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr(trim($v), -1))] ?? 1);
        $limits = array_filter([self::MAX_BYTES, $bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))]);
        return max(1, (int) floor(min($limits) / 1048576));
    }

    /** Turns PHP's column-wise array for a multiple file input into one entry per chosen file. */
    public static function each(string $input): array
    {
        $files = [];
        foreach ((array) ($_FILES[$input]['name'] ?? []) as $i => $name) {
            if ($name !== '') {
                $files[] = ['name' => $name] + array_map(static fn($column) => ((array) $column)[$i] ?? null, $_FILES[$input]);
            }
        }
        return $files;
    }

    /** Stores one uploaded file and returns its path relative to public/. */
    public static function store(array $file, bool $imagesOnly = true): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (is_array($error)) {
            throw new RuntimeException('Mỗi lần chỉ tải lên một tệp.');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new RuntimeException('Tệp quá lớn. Máy chủ này nhận tệp tối đa ' . self::limit() . ' MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Không tải được tệp lên. Hãy thử lại.');
        }

        // The type comes from the content, never from the name or the browser.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extension = self::IMAGES[$mime] ?? ($mime === 'application/pdf' && !$imagesOnly ? 'pdf' : null);
        if (!$extension) {
            throw new RuntimeException($imagesOnly
                ? 'Chỉ nhận ảnh JPG, PNG, WebP hoặc GIF.'
                : 'Chỉ nhận ảnh JPG, PNG, WebP, GIF hoặc tệp PDF.');
        }

        $folder = 'uploads/' . date('Y/m');
        if (!is_dir(PUBLIC_DIR . "/$folder") && !mkdir(PUBLIC_DIR . "/$folder", 0755, true)) {
            throw new RuntimeException('Không ghi được vào thư mục public/uploads. Hãy kiểm tra quyền ghi trên máy chủ.');
        }
        $name = mb_substr(slugify(pathinfo($file['name'], PATHINFO_FILENAME)), 0, 60) ?: 'tep';
        $path = "$folder/$name-" . bin2hex(random_bytes(4)) . ".$extension";
        $target = PUBLIC_DIR . "/$path";

        if (in_array($extension, ['pdf', 'gif'], true)) {
            $done = ($extension === 'pdf' || getimagesize($file['tmp_name'])) && move_uploaded_file($file['tmp_name'], $target);
        } else {
            $done = self::reencode($file['tmp_name'], $target, $extension);
        }
        if (!$done) {
            throw new RuntimeException('Không lưu được tệp. Tệp có thể bị hỏng.');
        }
        @chmod($target, 0644);

        DB::insert('media', [
            'path' => $path,
            'original_name' => mb_substr(basename($file['name']), 0, 255),
            'mime' => $mime,
            'size' => filesize($target),
            'uploaded_by' => Auth::id(),
        ]);
        return $path;
    }

    /** Re-encoding drops metadata and anything hidden in the file, and caps the dimensions. */
    private static function reencode(string $source, string $target, string $extension): bool
    {
        $size = @getimagesize($source);
        if (!$size || $size[0] * $size[1] > 40_000_000) {
            throw new RuntimeException('Ảnh bị hỏng hoặc có kích thước quá lớn (tối đa 40 megapixel).');
        }
        $image = match ($extension) {
            'jpg' => @imagecreatefromjpeg($source),
            'png' => @imagecreatefrompng($source),
            'webp' => @imagecreatefromwebp($source),
        };
        if (!$image) {
            return false;
        }
        if ($extension === 'jpg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($source)['Orientation'] ?? 0] ?? 0;
            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }
        $longest = max(imagesx($image), imagesy($image));
        if ($longest > self::MAX_SIDE) {
            $image = imagescale($image, (int) round(imagesx($image) * self::MAX_SIDE / $longest));
        }
        if ($extension !== 'jpg') {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }
        return match ($extension) {
            'jpg' => imagejpeg($image, $target, 88),
            'png' => imagepng($image, $target),
            'webp' => imagewebp($image, $target, 88),
        };
    }

    /**
     * Small copy of a photo for galleries, made once and then reused.
     * Falls back to the original when a copy cannot be made.
     */
    public static function thumb(string $path): string
    {
        static $made = 0;
        $thumb = self::thumbPath($path);
        $target = PUBLIC_DIR . "/$thumb";
        if (is_file($target)) {
            return $thumb;
        }
        $source = PUBLIC_DIR . "/$path";
        // Keeps one page view from timing out if many copies are missing at once.
        if ($made >= 12 || !is_file($source) || !($image = @imagecreatefromstring((string) file_get_contents($source)))) {
            return $path;
        }
        $made++;
        $scale = min(1, 900 / imagesx($image), 900 / imagesy($image));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));
        $copy = imagecreatetruecolor($width, $height);
        imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        @mkdir(dirname($target), 0755, true);
        return is_writable(dirname($target)) && imagejpeg($copy, $target, 82) ? $thumb : $path;
    }

    private static function thumbPath(string $path): string
    {
        return 'uploads/thumbs/' . md5($path) . '.jpg';
    }

    public static function delete(string $path): void
    {
        @unlink(PUBLIC_DIR . '/' . self::thumbPath($path));
        $file = realpath(PUBLIC_DIR . '/' . $path);
        $root = realpath(PUBLIC_DIR . '/uploads');
        if ($file && $root && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            @unlink($file);
        }
    }
}
