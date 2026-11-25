<?php
// app/core/Router.php

class Router {
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    public function get(string $ruta, callable $handler): void {
        $this->routes['GET'][$ruta] = $handler;
    }

    public function post(string $ruta, callable $handler): void {
        $this->routes['POST'][$ruta] = $handler;
    }

    public function dispatch(string $ruta, string $metodo, ?callable $notFound = null): void {
        $metodo = strtoupper($metodo);
        $ruta   = trim($ruta);

        $handler = $this->routes[$metodo][$ruta] ?? null;

        if ($handler) {
            $handler();
            return;
        }

        if ($notFound) {
            $notFound($ruta);
            return;
        }

        http_response_code(404);
        echo "Ruta no encontrada: " . htmlspecialchars($ruta, ENT_QUOTES, 'UTF-8');
    }
}