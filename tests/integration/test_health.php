<?php
$argv = ['script', 'json'];
ob_start();
include __DIR__ . '/../../public/health.php';
$output = ob_get_clean();
$data = json_decode($output, true);
if (!$data) {
    throw new Exception('Health output not JSON');
}
if ($data['status'] !== 'HEALTHY') {
    throw new Exception('System not healthy');
}
$dbChecks = $data['checks']['Database'] ?? [];
$foundTarotPass = false;
foreach ($dbChecks as $c) {
    if ($c['check'] === 'Tarot Data' && $c['status'] === 'PASS') {
        $foundTarotPass = true;
        break;
    }
}
if (!$foundTarotPass) {
    throw new Exception('Tarot data check not passing');
}
echo "Health integration tests: PASS\n";
