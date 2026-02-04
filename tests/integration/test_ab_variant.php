<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Settings\SettingService;
use Modules\Tarot\TarotService;

SettingService::set('tarot_reading_variant', 'B');
SettingService::set('tarot_reversed_probability', 0.1);

$service = new TarotService();
$spreads = $service->getSpreads();
$spreadId = $spreads[0]['id'];

$totalCards = 0;
$reversed = 0;
$reads = 40;
for ($i = 0; $i < $reads; $i++) {
    $res = $service->performReading(1, $spreadId, 'AB test');
    foreach ($res['cards'] as $c) {
        $totalCards++;
        if ($c['orientation'] === 'REVERSED') $reversed++;
    }
}

$ratio = $reversed / $totalCards;
if ($ratio > 0.25) {
    throw new Exception('Reversed ratio too high for p=0.1: ' . $ratio);
}
echo "AB Variant test: PASS, reversed ratio=$ratio\n";
