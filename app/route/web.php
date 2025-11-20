<?php

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\TaskController;
use app\controllers\HomeController;

return function (\app\Core\Router $router) {

    $router->get('', [HomeController::class, 'index']);
    $router->get('admin', [AdminController::class, 'index']);
    $router->get('client', [TaskController::class, 'index']);

    $router->post('api/task', [TaskController::class, 'handle']);
    $router->post('api/auth/login', [AuthController::class, 'login']);
    $router->post('api/auth/register', [AuthController::class, 'register']);
    $router->get('logout', [AuthController::class, 'logout']);

    $router->get('auth/login',    [AuthController::class, 'showLogin']);
    $router->get('auth/register', [AuthController::class, 'showRegister']);


    $router->post('api/tasks',                  [TaskController::class, 'store']);        
    $router->get('api/tasks/taskClient',        [TaskController::class, 'taskClient']);       
    $router->get('api/tasks',                   [TaskController::class, 'taskAll']);          
    $router->post('api/tasks/update',           [TaskController::class, 'update']);     
    $router->post('api/tasks/tag/add',          [TaskController::class, 'addTag']);      
    $router->post('api/tasks/tag/remove',       [TaskController::class, 'removeTag']);   
    $router->get('api/tags',                    [TaskController::class, 'tags']);
};