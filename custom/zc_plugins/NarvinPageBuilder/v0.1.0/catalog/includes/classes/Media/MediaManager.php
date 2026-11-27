<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Media;

use finfo;
use RuntimeException;

class MediaManager
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private string $baseDir;
    private string $webPrefix;

    public function __construct(?string $baseDir = null, string $webPrefix = 'images/pagebuilder/')
    {
        $fsImages = $baseDir ?? (rtrim(DIR_FS_CATALOG_IMAGES, '/\\') . '/pagebuilder/');
        $this->baseDir = rtrim($fsImages, '/\\') . DIRECTORY_SEPARATOR;
        $this->webPrefix = trim($webPrefix, '/') . '/';
    }

    public function ensureDirectoryReady(): void
    {
        if (!is_dir($this->baseDir)) {
            if (!mkdir($this->baseDir, 0755, true) && !is_dir($this->baseDir)) {
                throw new RuntimeException('Unable to create pagebuilder images directory.');
            }
        }

        $htaccess = $this->baseDir . '.htaccess';
        if (!is_file($htaccess)) {
            $rules = <<<'HTACCESS'
<FilesMatch "\.(php|phtml|php3|php4|php5|phar|pl|py|cgi|sh|exe)$">
  <IfModule mod_authz_core.c>
    Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
    Order Allow,Deny
    Deny from all
  </IfModule>
</FilesMatch>
HTACCESS;
            file_put_contents($htaccess, $rules . "\n");
        }

        $indexHtml = $this->baseDir . 'index.html';
        if (!is_file($indexHtml)) {
            file_put_contents($indexHtml, '');
        }
    }

    public function listImages(): array
    {
        $this->ensureDirectoryReady();
        $resolvedBase = realpath($this->baseDir);
        if ($resolvedBase === false) {
            return [];
        }
        $resolvedPrefix = rtrim($resolvedBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $items = [];
        $entries = scandir($resolvedBase);
        if (!is_array($entries)) {
            return [];
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }
            $fullPath = realpath($resolvedPrefix . $entry);
            if ($fullPath === false || !is_file($fullPath) || !str_starts_with($fullPath, $resolvedPrefix)) {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                continue;
            }
            $items[] = [
                'filename' => $entry,
                'url' => $this->webPrefix . $entry,
                'size' => (int)filesize($fullPath),
                'modified' => (int)filemtime($fullPath),
            ];
        }

        usort($items, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);
        return $items;
    }

    public function handleUpload(array $file): array
    {
        $this->ensureDirectoryReady();

        if (!isset($file['tmp_name'], $file['name'], $file['error'], $file['size'])) {
            throw new RuntimeException('Malformed upload payload.');
        }

        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed with code ' . (int)$file['error']);
        }

        $maxMb = function_exists('zen_config') ? (int)zen_config('NARVIN_PB_MAX_UPLOAD_MB', '5') : 5;
        $maxMb = max(1, min(20, $maxMb));
        $maxBytes = $maxMb * 1024 * 1024;
        $size = (int)$file['size'];
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('File size exceeds allowed limit (' . $maxMb . ' MB).');
        }

        $tmpPath = (string)$file['tmp_name'];
        $ext = strtolower(pathinfo(basename((string)$file['name']), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException('Unsupported file extension.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        if (!isset(self::MIME_TO_EXT[$mime])) {
            throw new RuntimeException('Invalid image MIME type.');
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw new RuntimeException('Uploaded file is not a valid raster image.');
        }

        $canonicalExt = self::MIME_TO_EXT[$mime];
        $safeFilename = bin2hex(random_bytes(12)) . '.' . $canonicalExt;

        $resolvedBase = realpath($this->baseDir);
        if ($resolvedBase === false) {
            throw new RuntimeException('Target directory unavailable.');
        }
        $resolvedPrefix = rtrim($resolvedBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $targetPath = $resolvedPrefix . $safeFilename;

        if (!str_starts_with($targetPath, $resolvedPrefix)) {
            throw new RuntimeException('Invalid destination path.');
        }

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $targetPath)
            : rename($tmpPath, $targetPath);
        if (!$moved) {
            throw new RuntimeException('Failed to store uploaded image.');
        }

        @chmod($targetPath, 0644);

        return [
            'filename' => $safeFilename,
            'url' => $this->webPrefix . $safeFilename,
            'width' => (int)$imageInfo[0],
            'height' => (int)$imageInfo[1],
            'size' => (int)filesize($targetPath),
        ];
    }
}
