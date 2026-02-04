<?php

namespace Core;

class Logger
{
    public static function log($level, $event, $context = [])
    {
        $dir = __DIR__ . '/../storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $line = json_encode([
            'ts' => date('c'),
            'level' => $level,
            'event' => $event,
            'context' => $context
        ], JSON_UNESCAPED_UNICODE);
        file_put_contents($dir . '/app.log', $line . PHP_EOL, FILE_APPEND);
    }
}
