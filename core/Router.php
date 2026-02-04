<?php

namespace Core;

use Core\RateLimiter;
use Modules\Settings\SettingService;

class Router
{
    private $routes = [];

    public function get($path, $callback)
    {
        $this->addRoute('GET', $path, $callback);
    }

    public function post($path, $callback)
    {
        $this->addRoute('POST', $path, $callback);
    }

    private function addRoute($method, $path, $callback)
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'callback' => $callback
        ];
    }

    public function dispatch()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        RateLimiter::check($uri);
        if (SettingService::getFlag('maintenance_mode', false)) {
            $wl = SettingService::get('maintenance_whitelist', []);
            if (is_string($wl)) {
                $t = json_decode($wl, true);
                if (is_array($t)) $wl = $t;
            }
            if (!is_array($wl)) $wl = [];
            if (!in_array($uri, $wl, true)) {
                Response::error('Service Unavailable: maintenance mode', 503);
            }
        }
        
        // Remove trailing slash if not root
        if ($uri !== '/' && substr($uri, -1) === '/') {
            $uri = rtrim($uri, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $route['path'] === $uri) {
                // Handle class@method syntax
                if (is_string($route['callback']) && strpos($route['callback'], '@') !== false) {
                    [$controller, $action] = explode('@', $route['callback']);
                    $controllerInstance = new $controller();
                    return $controllerInstance->$action();
                }
                
                if (is_callable($route['callback'])) {
                    return call_user_func($route['callback']);
                }
            }
        }

        // 404 Not Found
        http_response_code(404);
        echo json_encode(['error' => 'Not Found']);
    }
}
