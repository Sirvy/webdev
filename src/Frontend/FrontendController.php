<?php
namespace App\Frontend;

use App\Core\Request;
use App\Core\Response;

class FrontendController
{
    public function index(Request $request, Response $response): void
    {
        ob_start();
        require __DIR__ . '/../views/layout.php';
        $final = ob_get_clean();

        $response->setHeader('Content-Type', 'text/html; charset=utf-8');
        $response->setBody($final);
        $response->send();
    }
}