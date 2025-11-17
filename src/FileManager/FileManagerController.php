<?php

declare(strict_types=1);

namespace App\FileManager;

use App\Core\Request;
use App\Core\Response;
use RuntimeException;
use Throwable;

class FileManagerController
{
    private FileManagerModel $fm;

    public function __construct()
    {
        $this->fm = new FileManagerModel(ROOT_PATH);
    }

    public function listDirectory(Request $req, Response $res): void
    {
        try {
            $path = $req->query('path', '');
            $result = $this->fm->listDirectory($path ?? '');
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function createFile(Request $req, Response $res): void
    {
        try {
            $path = $req->post('path', '') ?? '';
            $contents = $req->post('contents', '') ?? '';
            $result = $this->fm->createFile($path, $contents);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function deleteFile(Request $req, Response $res): void
    {
        try {
            $path = $req->post('path', '') ?? '';
            $this->fm->deleteFile($path);
            $res->json(['success' => true]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function renameFile(Request $req, Response $res): void
    {
        try {
            $old = $req->post('oldPath', '') ?? '';
            $new = $req->post('newPath', '') ?? '';
            $result = $this->fm->renameFile($old, $new);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function readFile(Request $req, Response $res): void
    {
        try {
            $path = $req->query('path', '') ?? '';
            $data = $this->fm->getFileContents($path);
            $res->json(['success' => true, 'data' => $data]);
            $res->send();
        } catch (\Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function saveFile(Request $req, Response $res): void
    {
        try {
            $path = $req->post('path', '') ?? '';
            $contents = $req->post('contents', null);

            if ($contents === null) {
                $json = $req->jsonBody();
                $contents = $json['contents'] ?? '';
            }

            $result = $this->fm->saveFile($path, $contents);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (\Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function createDirectory(Request $req, Response $res): void
    {
        try {
            $path = $req->post('path', '') ?? '';
            $result = $this->fm->createDirectory($path);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function deleteDirectory(Request $req, Response $res): void
    {
        try {
            $path = $req->post('path', '') ?? '';
            $this->fm->deleteDirectory($path);
            $res->json(['success' => true]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function renameDirectory(Request $req, Response $res): void
    {
        try {
            $old = $req->post('oldPath', '') ?? '';
            $new = $req->post('newPath', '') ?? '';
            $result = $this->fm->renameDirectory($old, $new);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function upload(Request $req, Response $res): void
    {
        try {
            if (!isset($_FILES['file'])) {
                throw new RuntimeException('No file uploaded');
            }
            $target = $req->post('target', '') ?? '';
            $result = $this->fm->handleUpload($_FILES['file'], $target);
            $res->json(['success' => true, 'data' => $result]);
            $res->send();
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }

    public function download(Request $req, Response $res): void
    {
        try {
            $path = $req->query('path', '') ?? '';
            $info = $this->fm->prepareDownload($path);

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename((string)$info['downloadName']) . '"');
            header('Content-Length: ' . filesize((string)$info['path']));
            readfile((string)$info['path']);

            if (($info['type'] ?? '') === 'zip') {
                @unlink((string)$info['path']);
            }

            exit;
        } catch (Throwable $e) {
            $res->setStatusCode(500);
            $res->json(['success' => false, 'error' => $e->getMessage()]);
            $res->send();
        }
    }
}
