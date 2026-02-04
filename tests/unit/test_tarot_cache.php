<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Tarot\TarotService;

$svc = new TarotService();
$a = $svc->getSpreads();
$b = $svc->getSpreads();
if ($a !== $b) {
    throw new Exception('Spreads cache failed');
}
$c1 = $svc->getAllCards();
$c2 = $svc->getAllCards();
if ($c1 !== $c2) {
    throw new Exception('Cards cache failed');
}
echo "TarotService cache tests: PASS\n";
