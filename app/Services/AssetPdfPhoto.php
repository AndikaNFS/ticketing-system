<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

final class AssetPdfPhoto
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    public function thumbnail(string $path, bool $force = false): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($path === '' || in_array('..', explode('/', $path), true) || str_contains($path, '://')) {
            throw new RuntimeException('Invalid local image_path.');
        }

        $root = realpath(Storage::disk('public')->path(''));
        if (!$root) {
            throw new RuntimeException('Local public disk unavailable.');
        }

        $source = null;
        $relative = preg_replace('~^(?:public/storage/|storage/app/public/|storage/|public/)~', '', $path);
        foreach (array_unique([$path, $relative]) as $candidate) {
            $file = realpath($root.DIRECTORY_SEPARATOR.$candidate);
            if ($file && str_starts_with($file, $root.DIRECTORY_SEPARATOR)
                && is_file($file) && is_readable($file)) {
                $source = $file;
                break;
            }
        }
        if (!$source) {
            throw new RuntimeException('Source missing or unreadable on public disk.');
        }

        $directory = storage_path('app/pdf-cache/assets');
        $key = hash('sha256', $source.'|'.filemtime($source).'|'.filesize($source).'|400-q65-v2');
        $target = $directory.'/'.$key.'.jpg';
        if (!$force && is_readable($target) && is_file($target)) {
            $data = file_get_contents($target);
            if (is_string($data) && str_starts_with($data, "\xff\xd8") && str_ends_with($data, "\xff\xd9")) {
                return $data;
            }
        }

        $info = @getimagesize($source);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Invalid JPEG, PNG or WebP.');
        }
        $jpeg = (string) $this->manager->read($source)
            ->scaleDown(width: 400, height: 400)->toJpeg(quality: 65);
        if ($jpeg === '') {
            throw new RuntimeException('Empty JPEG.');
        }

        // A cache write failure should not hide a successfully converted photo.
        try {
            File::ensureDirectoryExists($directory);
            File::replace($target, $jpeg, 0640);
        } catch (\Throwable $e) {
            logger()->warning('asset_pdf_cache_write_failed', ['reason' => $e->getMessage()]);
            if (app()->runningInConsole()) {
                throw $e;
            }
        }
        return $jpeg;
    }

    public function columns($asset): array
    {
        $photos = ['physical' => null, 'serial_number' => null];
        foreach ($asset->images as $row) {
            $type = strtolower(trim((string) $row->image_type));
            $type = str_replace([' ', '-'], '_', $type);
            if (!array_key_exists($type, $photos)) {
                logger()->warning('asset_pdf_unknown_type', [
                    'asset_id' => $asset->id, 'image_id' => $row->id, 'type' => $type,
                ]);
                continue;
            }
            if ($photos[$type] !== null) {
                continue;
            }
            try {
                $photos[$type] = 'data:image/jpeg;base64,'.base64_encode(
                    $this->thumbnail((string) $row->image_path)
                );
            } catch (\Throwable $e) {
                logger()->warning('asset_pdf_image_failed', [
                    'asset_id' => $asset->id, 'image_id' => $row->id, 'reason' => $e->getMessage(),
                ]);
            }
            if ($photos['physical'] && $photos['serial_number']) {
                break;
            }
        }
        return $photos;
    }
}
