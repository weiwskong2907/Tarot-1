<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Settings\SettingService;

SettingService::set('maintenance_mode', true);
SettingService::set('maintenance_whitelist', json_encode([]));

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/test';
ob_start();
include __DIR__ . '/../../public/index.php';
$output = ob_get_clean();
if (strpos($output, '"status":"error"') === false || strpos($output, 'maintenance mode') === false) {
    throw new Exception('Maintenance block failed');
}
echo "Maintenance block tests: PASS\n";
