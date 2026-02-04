<?php

require_once __DIR__ . '/core/Autoloader.php';

use Modules\Settings\SettingService;

// Initialize settings from database
SettingService::load();

// Example usage:
// $paymentEnabled = SettingService::get('payment_enable');
