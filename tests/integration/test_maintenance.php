<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Settings\SettingService;

SettingService::set('maintenance_mode', true);
SettingService::set('maintenance_whitelist', json_encode(['/api/test']));

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/test';
ob_start();
include __DIR__ . '/../../public/index.php';
$output1 = ob_get_clean();
if (strpos($output1, '"status":"success"') === false) {
    throw new Exception('Whitelist maintenance pass failed');
}

SettingService::set('maintenance_whitelist', json_encode([]));
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/test';
ob_start();
include __DIR__ . '/../../public/index.php';
$output2 = ob_get_clean();
if (strpos($output2, '"status":"error"') === false || strpos($output2, 'maintenance mode') === false) {
    throw new Exception('Maintenance block failed');
}

echo "Maintenance tests: PASS\n";
