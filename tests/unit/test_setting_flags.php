<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Settings\SettingService;

SettingService::set('tarot_recovery_enabled', true);
if (!SettingService::getFlag('tarot_recovery_enabled', false)) {
    throw new Exception('Feature flag get failed');
}

SettingService::set('rate_limit_per_minute', 2);
$val = SettingService::get('rate_limit_per_minute', 0);
if ((int)$val !== 2) {
    throw new Exception('Setting set/get failed');
}

$v = SettingService::variant('exp_test', 12345);
if ($v !== 'A' && $v !== 'B') {
    throw new Exception('Variant resolver failed');
}

echo "SettingService flags tests: PASS\n";
