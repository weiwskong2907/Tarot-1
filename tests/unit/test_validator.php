<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Core\Validator;

if (!Validator::int(123) || !Validator::int('123') || Validator::int('x')) {
    throw new Exception('Validator int failed');
}

if (!Validator::string('a') || Validator::string('')) {
    throw new Exception('Validator string failed');
}

if (!Validator::enum('A', ['A','B']) || Validator::enum('C', ['A','B'])) {
    throw new Exception('Validator enum failed');
}

echo "Validator tests: PASS\n";
