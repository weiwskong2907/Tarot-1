<?php

namespace Core;

use Core\Logger;

class Response
{
    public static function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        if (defined('REQUEST_ID')) {
            header('X-Request-ID: ' . REQUEST_ID);
        }
        echo json_encode($data);
        exit;
    }

    public static function error($message, $statusCode = 400)
    {
        $duration = defined('REQUEST_START') ? round((microtime(true) - REQUEST_START) * 1000) : null;
        Logger::log('error', 'response', ['code' => $statusCode, 'message' => $message, 'duration_ms' => $duration, 'path' => $_SERVER['REQUEST_URI'] ?? null, 'req_id' => defined('REQUEST_ID') ? REQUEST_ID : null]);
        self::json(['status' => 'error', 'message' => $message], $statusCode);
    }

    public static function success($data = [], $message = 'Success', $statusCode = 200)
    {
        $duration = defined('REQUEST_START') ? round((microtime(true) - REQUEST_START) * 1000) : null;
        Logger::log('info', 'response', ['code' => $statusCode, 'message' => $message, 'duration_ms' => $duration, 'path' => $_SERVER['REQUEST_URI'] ?? null, 'req_id' => defined('REQUEST_ID') ? REQUEST_ID : null]);
        self::json(['status' => 'success', 'message' => $message, 'data' => $data], $statusCode);
    }
}
