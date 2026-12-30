<?php

namespace App\Support;

/**
 * The front controller loads this before Composer. Never serve a directory,
 * an arbitrary public-disk file, or a filename supplied by the index itself.
 */
final class PublicImageCache
{
    public const INDEX = '/framework/cache/public-image-index.json';
    public const TTL = 1800;

    private const PATH = '~\A(?:media|posts/featured|unions/(?:logos|covers)|chamber-members|galleries/(?:covers|images)|settings/(?:site|header))/20\d{2}/(?:0[1-9]|1[0-2])/[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}(?:-(?:400|800)w)?\.(?:jpe?g|png|webp|gif|avif)\z~D';

    public static function eligible(string $path): bool
    {
        return preg_match(self::PATH, $path) === 1;
    }

    public static function serve(): bool
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        if (! in_array($method, ['GET', 'HEAD'], true) || isset($_SERVER['HTTP_RANGE']) || headers_sent()) {
            return false;
        }

        $uri = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
        $image = self::resolve($uri, dirname(__DIR__, 2).'/storage');
        if ($image === null) {
            return false;
        }

        [$file, $type, $size, $etag] = $image;
        header('Content-Type: '.$type);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=300, must-revalidate');
        header('ETag: '.$etag);

        if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
        } else {
            header('Content-Length: '.$size);
            if ($method === 'GET') {
                fpassthru($file);
            }
        }
        fclose($file);

        return true;
    }

    /** @return array{resource, string, int, string}|null */
    public static function resolve(string $uri, string $storage): ?array
    {
        $path = substr($uri, 9);
        if (! str_starts_with($uri, '/storage/') || ! self::eligible($path)) {
            return null;
        }

        $index = $storage.self::INDEX;
        if (@filemtime($index) < time() - self::TTL) {
            return null;
        }
        $allowed = json_decode((string) @file_get_contents($index), true);
        if (($allowed[$path] ?? null) !== true) {
            return null;
        }

        $root = realpath($storage.'/app/public');
        $name = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (! $root || realpath($name) !== $name || ! is_file($name)) {
            return null;
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $type = 'image/'.($extension === 'jpg' ? 'jpeg' : $extension);
        if ((@getimagesize($name)['mime'] ?? null) !== $type || ! ($file = @fopen($name, 'rb'))) {
            return null;
        }
        $stat = fstat($file);
        if (! $stat || $stat['size'] < 1) {
            fclose($file);

            return null;
        }

        return [$file, $type, $stat['size'], sprintf('W/"%x-%x-%x"', $stat['ino'], $stat['mtime'], $stat['size'])];
    }
}
