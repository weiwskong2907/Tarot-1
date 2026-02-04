<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Settings\SettingService;
use Core\RateLimiter;
use Core\Database;

SettingService::set('rate_limit_per_minute', 2);
$route = '/ab_' . time();
$ip = '127.0.0.1';

$pdo = Database::getInstance()->getConnection();
$pdo->exec("DELETE FROM request_logs WHERE route = '$route' AND ip = '$ip'");

$allowed = [];
for ($i = 0; $i < 3; $i++) {
    $allowed[] = RateLimiter::isAllowed($route, $ip, 2);
}

if ($allowed !== [true, true, false]) {
    throw new Exception('RateLimiter configurable setting failed');
}

echo "RateLimiter settings tests: PASS\n";
