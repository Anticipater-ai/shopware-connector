<?php declare(strict_types=1);

namespace Anticipater\AiMaintenance\Service;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

class ProjectFileArchive
{
    private const EXCLUDED_PATH_PATTERNS = [
        '#(^|/)public/media(/|$)#',
        '#(^|/)public/thumbnail(/|$)#',
        '#(^|/)files/media(/|$)#',
        '#(^|/)media(/|$)#',
        '#(^|/)var/cache(/|$)#',
        '#(^|/)var/log(/|$)#',
        '#(^|/)\.git(/|$)#',
        '#(^|/)node_modules(/|$)#',
        '#(^|/)vendor(/|$)#',
        '#(^|/)\.env(?:\.local|\.prod|\.dev|\.test)?$#',
        '#(^|/)config/jwt(/|$)#',
        '#(^|/)public/bundles(/|$)#',
    ];

    public function __construct(private readonly string $projectDir)
    {
    }

    public function create(string $targetDirectory): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required for the Shopware file archive.');
        }

        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0770, true) && !is_dir($targetDirectory)) {
            throw new RuntimeException(sprintf('Archive directory "%s" could not be created.', $targetDirectory));
        }

        $archivePath = $targetDirectory . '/project-without-media.zip';
        $zip = new ZipArchive();

        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException(sprintf('Archive "%s" could not be opened.', $archivePath));
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->projectDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile()) {
                continue;
            }

            $relativePath = $this->relativePath($file->getPathname());

            if ($this->isExcluded($relativePath)) {
                continue;
            }

            $zip->addFile($file->getPathname(), $relativePath);
        }

        $zip->addFromString('anticipater-manifest.json', json_encode([
            'type' => 'anticipater-shopware-project-archive',
            'mediaExcluded' => true,
            'secretsExcluded' => true,
            'createdAt' => gmdate(DATE_ATOM),
        ], JSON_THROW_ON_ERROR));

        $zip->close();

        return $archivePath;
    }

    private function relativePath(string $path): string
    {
        $normalizedProjectDir = rtrim(str_replace('\\', '/', $this->projectDir), '/');
        $normalizedPath = str_replace('\\', '/', $path);

        return ltrim(substr($normalizedPath, strlen($normalizedProjectDir)), '/');
    }

    private function isExcluded(string $relativePath): bool
    {
        foreach (self::EXCLUDED_PATH_PATTERNS as $pattern) {
            if (preg_match($pattern, $relativePath) === 1) {
                return true;
            }
        }

        return false;
    }
}
