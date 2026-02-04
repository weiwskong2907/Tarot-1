<?php

namespace Core;

use Modules\User\UserService;

class Middleware
{
    public static function auth()
    {
        $headers = apache_request_headers();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            Response::error("Unauthorized: Missing Token", 401);
        }

        $token = $matches[1];
        $userService = new UserService();
        $user = $userService->validateToken($token);

        if (!$user) {
            Response::error("Unauthorized: Invalid Token", 401);
        }

        // Make user available globally or return it
        // For simplicity, we can set a global or return it
        return $user;
    }
}

if (!function_exists('apache_request_headers')) {
    function apache_request_headers() {
        $headers = [];
        foreach($_SERVER as $key => $val) {
            if (substr($key, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))))] = $val;
            }
        }
        return $headers;
    }
}
