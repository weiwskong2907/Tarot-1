<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Tarot\TarotService;

function assert_true($cond, $message) {
    if (!$cond) {
        throw new Exception($message);
    }
}

$service = new TarotService();

$spreads = $service->getSpreads();
assert_true(is_array($spreads) && count($spreads) >= 3, 'Spreads count invalid');

$resultEn = $service->performReading(1, $spreads[0]['id'], 'Test question', 'en');
assert_true(isset($resultEn['cards']) && count($resultEn['cards']) === $spreads[0]['card_count'], 'Reading EN card count mismatch');
assert_true(isset($resultEn['cards'][0]['card']['name']), 'EN name missing');

$reading = $service->getReading($resultEn['reading_id'], 'cn');
assert_true(isset($reading['cards']) && count($reading['cards']) === $spreads[0]['card_count'], 'Reading CN retrieval mismatch');
assert_true(isset($reading['cards'][0]['name']), 'CN name missing');

echo "TarotService unit tests: PASS\n";
