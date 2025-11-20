<?php

namespace app\Controllers;

abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        require __DIR__ . '/../../public/views/' . $view . '.html';
    }

    protected function json(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        
        exit;
    }

    protected function redirect(string $url): void
    {
        header("Location: $url");

        exit;
    }
}