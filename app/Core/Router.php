<?php

namespace app\Core;

class Router
{
    protected array $routes = [];
    protected string $prefix = '';

    public function get(string $uri, array $action): self
    {
        $this->add('GET', $uri, $action);

        return $this;
    }

    public function post(string $uri, array $action): self
    {
        $this->add('POST', $uri, $action);

        return $this;
    }

    private function add(string $method, string $uri, array $action): void
    {
        $uri = '/' . trim($this->prefix . '/' . $uri, '/');
        $uri = $uri === '/' ? '/' : rtrim($uri, '/');

        $this->routes[$method][$uri] = $action;
    }

    public function group(string $prefix, callable $callback): void
    {
        $previous = $this->prefix;

        $this->prefix = $previous . '/' . trim($prefix, '/');

        $callback($this);

        $this->prefix = $previous;
    }

    public function dispatch(): void
    {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = '/' . trim($uri, '/');
        if ($uri !== '/') $uri = rtrim($uri, '/');
        $method = $_SERVER['REQUEST_METHOD'];

        if (isset($this->routes[$method][$uri])) {
            [$controller, $action] = $this->routes[$method][$uri];
            $this->call($controller, $action);

            return;
        }
    }

    private function call(string $controller, string $method): void
    {
        $instance = new $controller();
        if (!method_exists($instance, $method)) {
            throw new \Exception("Method $method not found in $controller");
        }
        
        $instance->$method();
    }
}