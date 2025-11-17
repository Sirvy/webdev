<?php

declare(strict_types=1);

error_reporting(0);

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\FileManager\FileManagerController;
use App\Frontend\FrontendController;

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/config/config.php';

$request  = new Request();
$response = new Response();
$router   = new Router();

/**
 * ROUTES
 */

$router->get('/', function (Request $req, Response $res) {
    (new FrontendController())->index($req, $res);
});

/* FileManager API routes */

$router->get('/api/filemanager/list', function (Request $req, Response $res) {
    (new FileManagerController())->listDirectory($req, $res);
});

$router->get('/api/filemanager/download', function (Request $req, Response $res) {
    (new FileManagerController())->download($req, $res);
});

$router->post('/api/filemanager/create-file', function (Request $req, Response $res) {
    (new FileManagerController())->createFile($req, $res);
});

$router->post('/api/filemanager/delete-file', function (Request $req, Response $res) {
    (new FileManagerController())->deleteFile($req, $res);
});

$router->post('/api/filemanager/rename-file', function (Request $req, Response $res) {
    (new FileManagerController())->renameFile($req, $res);
});

$router->post('/api/filemanager/create-dir', function (Request $req, Response $res) {
    (new FileManagerController())->createDirectory($req, $res);
});

$router->post('/api/filemanager/delete-dir', function (Request $req, Response $res) {
    (new FileManagerController())->deleteDirectory($req, $res);
});

$router->post('/api/filemanager/rename-dir', function (Request $req, Response $res) {
    (new FileManagerController())->renameDirectory($req, $res);
});

$router->post('/api/filemanager/upload', function (Request $req, Response $res) {
    (new FileManagerController())->upload($req, $res);
});

$router->get('/api/filemanager/read-file', function (Request $req, Response $res) {
    (new FileManagerController())->readFile($req, $res);
});

$router->post('/api/filemanager/save-file', function (Request $req, Response $res) {
    (new FileManagerController())->saveFile($req, $res);
});


$router->dispatch($request, $response);
