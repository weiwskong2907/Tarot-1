<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Core\RateLimiter;

$route = '/test';
$ip = '127.0.0.1';

$allowed = true;
for ($i = 0; $i < 5; $i++) {
    if (!RateLimiter::isAllowed($route, $ip, 3)) {
        $allowed = false;
        break;
    }
}

if ($allowed) {
    throw new Exception('RateLimiter did not block as expected');
}

echo "RateLimiter unit tests: PASS\n";
