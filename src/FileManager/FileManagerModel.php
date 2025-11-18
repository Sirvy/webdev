<?php

declare(strict_types=1);

namespace App\FileManager;

use RuntimeException;

class FileManagerModel
{
    protected string $root;

    public function __construct(string $rootPath)
    {
        $real = realpath($rootPath);
        if ($real === false || !is_dir($real)) {
            throw new RuntimeException("Invalid root path: $rootPath");
        }
        $this->root = rtrim($real, DIRECTORY_SEPARATOR);
    }

    protected function resolvePath(string $relativePath): string
    {
        $relativePath = trim($relativePath);
        if ($relativePath === '' || $relativePath === '.' || $relativePath === '/') {
            return $this->root;
        }

        // Normalize slashes
        $relativePath = str_replace(['\\', '//'], '/', $relativePath);
        $relativePath = ltrim($relativePath, '/');

        $full = $this->root . DIRECTORY_SEPARATOR . $relativePath;
        $real = realpath($full);

        if ($real === false) {
            $real = $full;
        }

        $real = rtrim($real, DIRECTORY_SEPARATOR);

        if (!empty(WHITE_LISTED_PATHS) && !$this->isPathInWhiteList($real)) {
            throw new RuntimeException("Directory not allowed");
        }

        if (!empty(BLACK_LISTED_PATHS) && $this->isPathInBlackList($real)) {
            throw new RuntimeException("Directory not allowed");
        }

        if (strpos($real, $this->root) !== 0) {
            throw new RuntimeException("Path traversal attempt blocked");
        }

        return $real;
    }

    /**
     * Lazy tree: only one level deep.
     */
    public function listDirectory(string $relativePath = ''): array
    {
        $dir = $this->resolvePath($relativePath);

        if (!is_dir($dir)) {
            throw new RuntimeException("Not a directory");
        }

        $items = scandir($dir);
        if ($items === false) {
            throw new RuntimeException("Cannot read directory");
        }

        $directories = [];
        $files = [];

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $item;

            if (!empty(WHITE_LISTED_PATHS) && !$this->isPathInWhiteList($fullPath)) {
                continue;
            }
            if (!empty(BLACK_LISTED_PATHS) && $this->isPathInBlackList($fullPath)) {
                continue;
            }

            $rel = trim($relativePath === '' ? $item : $relativePath . '/' . $item, '/');

            if (is_dir($fullPath)) {
                $directories[] = [
                    'name' => $item,
                    'path' => $rel,
                    'type' => 'dir',
                    'hasChildren' => $this->dirHasChildren($fullPath),
                ];
            } else {
                $files[] = [
                    'name' => $item,
                    'path' => $rel,
                    'type' => 'file',
                    'size' => filesize($fullPath),
                    'mtime' => filemtime($fullPath),
                ];
            }
        }

        return [
            'path' => trim($relativePath, '/'),
            'directories' => $directories,
            'files' => $files,
        ];
    }

    // treats relative paths under root
    protected function normalizePath(string $path): string
    {
        $path = $this->root . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);

        // Normalize slashes
        $path = str_replace(['\\', '//'], DIRECTORY_SEPARATOR, $path);

        // Treat relative whitelist entries as under $this->root
        if ($path[0] !== DIRECTORY_SEPARATOR && strpos($path, $this->root) !== 0) {
            $entry = rtrim($this->root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
        }

        $pathReal = realpath($path) ?: $path;
        return rtrim($pathReal, DIRECTORY_SEPARATOR);
    }

    protected function isPathInWhiteList(string $path): bool
    {
        $pathReal = realpath($path) ?: $path;
        $pathReal = rtrim($pathReal, DIRECTORY_SEPARATOR);

        foreach (WHITE_LISTED_PATHS as $entry) {
            if ($entry === '' || $entry === null) {
                continue;
            }

            $entryReal = $this->normalizePath($entry);

            // Direct match or path is inside the entry
            if ($pathReal === $entryReal || strpos($pathReal, $entryReal . DIRECTORY_SEPARATOR) === 0) {
                return true;
            }

            // Also allow if the entry is inside the path
            if (strpos($entryReal . DIRECTORY_SEPARATOR, $pathReal) === 0) {
                return true;
            }
        }

        return false;
    }

    protected function isPathInBlackList(string $path): bool
    {
        $pathReal = realpath($path) ?: $path;
        $pathReal = rtrim($pathReal, DIRECTORY_SEPARATOR);

        foreach (BLACK_LISTED_PATHS as $entry) {
            if ($entry === '' || $entry === null) {
                continue;
            }

            $entryReal = $this->normalizePath($entry);

            // Direct match or path is inside the entry
            if ($pathReal === $entryReal || strpos($pathReal, $entryReal . DIRECTORY_SEPARATOR) === 0) {
                return true;
            }
        }

        return false;
    }

    protected function dirHasChildren(string $absolutePath): bool
    {
        $items = scandir($absolutePath);
        if ($items === false) return false;

        foreach ($items as $item) {
            if ($item !== '.' && $item !== '..') {
                return true;
            }
        }
        return false;
    }

    public function createFile(string $relativePath, string $contents = ''): array
    {
        $path = $this->resolvePath($relativePath);

        if (file_exists($path)) {
            throw new RuntimeException("File already exists");
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0775, true)) {
                throw new RuntimeException("Failed to create directory structure");
            }
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException("Failed to create file");
        }

        return [
            'path' => $relativePath,
            'size' => strlen($contents),
        ];
    }

    public function deleteFile(string $relativePath): bool
    {
        $path = $this->resolvePath($relativePath);

        if (!is_file($path)) {
            throw new RuntimeException("Not a file");
        }

        if (!unlink($path)) {
            throw new RuntimeException("Failed to delete file");
        }

        return true;
    }

    public function renameFile(string $oldRelativePath, string $newRelativePath): array
    {
        $old = $this->resolvePath($oldRelativePath);
        $new = $this->resolvePath($newRelativePath);

        if (!is_file($old)) {
            throw new RuntimeException("Source is not a file");
        }

        $newDir = dirname($new);
        if (!is_dir($newDir)) {
            if (!mkdir($newDir, 0775, true)) {
                throw new RuntimeException("Failed to create target directory");
            }
        }

        if (!rename($old, $new)) {
            throw new RuntimeException("Failed to rename file");
        }

        return [
            'oldPath' => $oldRelativePath,
            'newPath' => $newRelativePath,
        ];
    }

    public function createDirectory(string $relativePath): array
    {
        $path = $this->resolvePath($relativePath);

        if (file_exists($path)) {
            throw new RuntimeException("Directory already exists");
        }

        if (!mkdir($path, 0775, true)) {
            throw new RuntimeException("Failed to create directory");
        }

        return [
            'path' => $relativePath,
        ];
    }

    public function deleteDirectory(string $relativePath): bool
    {
        $path = $this->resolvePath($relativePath);

        if (!is_dir($path)) {
            throw new RuntimeException("Not a directory");
        }

        $this->rrmdir($path);

        return true;
    }

    protected function rrmdir(string $dir): void
    {
        $items = scandir($dir);
        if ($items === false) return;

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $full = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full)) {
                $this->rrmdir($full);
            } else {
                unlink($full);
            }
        }
        rmdir($dir);
    }

    public function renameDirectory(string $oldRelativePath, string $newRelativePath): array
    {
        $old = $this->resolvePath($oldRelativePath);
        $new = $this->resolvePath($newRelativePath);

        if (!is_dir($old)) {
            throw new RuntimeException("Source is not a directory");
        }

        $newParent = dirname($new);
        if (!is_dir($newParent)) {
            if (!mkdir($newParent, 0775, true)) {
                throw new RuntimeException("Failed to create target parent directory");
            }
        }

        if (!rename($old, $new)) {
            throw new RuntimeException("Failed to rename directory");
        }

        return [
            'oldPath' => $oldRelativePath,
            'newPath' => $newRelativePath,
        ];
    }

    public function getFileContents(string $relativePath): array
    {
        $path = $this->resolvePath($relativePath);

        if (!is_file($path)) {
            throw new RuntimeException("Not a file");
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Failed to read file");
        }

        return [
            'path' => trim($relativePath, '/'),
            'contents' => $contents,
            'size' => filesize($path),
            'mtime' => filemtime($path),
        ];
    }

    public function saveFile(string $relativePath, string $contents = ''): array
    {
        $path = $this->resolvePath($relativePath);

        $dir = dirname($path);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0775, true)) {
                throw new RuntimeException("Failed to create directory structure");
            }
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException("Failed to write file");
        }

        return [
            'path' => trim($relativePath, '/'),
            'size' => strlen($contents),
            'mtime' => filemtime($path),
        ];
    }

    // --- UPLOAD ---

    public function handleUpload(array $files, string $targetRelativeDir = ''): array
    {
        return [];
        //  TODO: Implement

//        $saved = [];
//
//        $isMulti = is_array($files['name']);
//
//        if (!$isMulti) {
//            $files = [
//                'name' => [$files['name']],
//                'type' => [$files['type']],
//                'tmp_name' => [$files['tmp_name']],
//                'error' => [$files['error']],
//                'size' => [$files['size']],
//            ];
//        }
//
//        $baseDir = $this->resolvePath($targetRelativeDir);
//
//        if (!is_dir($baseDir)) {
//            if (!mkdir($baseDir, 0775, true)) {
//                throw new RuntimeException("Failed to create base upload directory");
//            }
//        }
//
//        $count = count($files['name']);
//
//        for ($i = 0; $i < $count; $i++) {
//            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
//                continue;
//            }
//
//            $originalName = $files['name'][$i];
//
//            $originalName = str_replace('\\', '/', $originalName);
//            $relPathInsideTarget = ltrim($originalName, '/');
//
//            $targetPath = $baseDir . DIRECTORY_SEPARATOR . $relPathInsideTarget;
//            $targetDir = dirname($targetPath);
//
//            if (!is_dir($targetDir)) {
//                if (!mkdir($targetDir, 0775, true)) {
//                    throw new RuntimeException("Failed to create upload directory structure");
//                }
//            }
//
//            if (!move_uploaded_file($files['tmp_name'][$i], $targetPath)) {
//                throw new RuntimeException("Failed to move uploaded file");
//            }
//
//            $savedRelative = trim(
//                str_replace($this->root, '', $targetPath),
//                DIRECTORY_SEPARATOR
//            );
//
//            $saved[] = [
//                'originalName' => $originalName,
//                'path' => str_replace(DIRECTORY_SEPARATOR, '/', $savedRelative),
//                'size' => filesize($targetPath),
//            ];
//        }
//
//        return $saved;
    }

    // --- DOWNLOAD ---

    public function prepareDownload(string $relativePath): array
    {
        return [];
        //  TODO: Implement
//        $path = $this->resolvePath($relativePath);
//
//        if (is_file($path)) {
//            return [
//                'type' => 'file',
//                'path' => $path,
//                'downloadName' => basename($path),
//            ];
//        }
//
//        if (is_dir($path)) {
//            // Create ZIP
//            if (!class_exists('ZipArchive')) {
//                throw new RuntimeException("ZipArchive not available");
//            }
//
//            $zip = new ZipArchive();
//            $tmpZipName = tempnam(sys_get_temp_dir(), 'fm_zip_');
//            $zipFilePath = $tmpZipName . '.zip';
//            rename($tmpZipName, $zipFilePath);
//
//            if ($zip->open($zipFilePath, ZipArchive::CREATE) !== true) {
//                throw new RuntimeException("Failed to create zip");
//            }
//
//            $this->addDirToZip($path, $zip, '');
//
//            $zip->close();
//
//            return [
//                'type' => 'zip',
//                'path' => $zipFilePath,
//                'downloadName' => basename($path) . '.zip',
//            ];
//        }
//
//        throw new RuntimeException("Path not found");
    }

    protected function addDirToZip(string $dir, ZipArchive $zip, string $baseInsideZip): void
    {
        $items = scandir($dir);
        if ($items === false) return;

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;

            $full = $dir . DIRECTORY_SEPARATOR . $item;
            $localName = ltrim($baseInsideZip . '/' . $item, '/');

            if (is_dir($full)) {
                $this->addDirToZip($full, $zip, $localName);
            } else {
                $zip->addFile($full, $localName);
            }
        }
    }
}
