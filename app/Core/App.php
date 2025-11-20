<?php

namespace app\Core;

session_start();

class App
{
    public static function run(): void
    {
        \app\Core\Database::getInstance();

        $router = new Router();
        
        $defineRoutes = require __DIR__ . '/../route/web.php';

        $defineRoutes($router);

        $router->dispatch();
    }
}