<?php

namespace Core;

use Core\Database;
use PDO;
use Modules\Settings\SettingService;

class RateLimiter
{
    public static function isAllowed($route, $ip, $limitPerMinute = 60)
    {
        $pdo = Database::getInstance()->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS request_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT, route TEXT, ts INTEGER)");
        $now = time();
        $windowStart = $now - 60;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM request_logs WHERE ip = ? AND route = ? AND ts >= ?");
        $stmt->execute([$ip, $route, $windowStart]);
        $count = (int)$stmt->fetchColumn();
        if ($count >= $limitPerMinute) {
            return false;
        }
        $stmt = $pdo->prepare("INSERT INTO request_logs (ip, route, ts) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $route, $now]);
        return true;
    }

    public static function check($route, $limitPerMinute = 60)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $limit = SettingService::get('rate_limit_per_minute', $limitPerMinute);
        $whitelist = SettingService::get('rate_limit_whitelist', []);
        if (is_string($whitelist)) {
            $w = json_decode($whitelist, true);
            if (is_array($w)) $whitelist = $w;
        }
        if (is_array($whitelist) && in_array($ip, $whitelist, true)) {
            return true;
        }
        if (!self::isAllowed($route, $ip, $limit)) {
            Response::error('Too Many Requests', 429);
        }
    }
}
