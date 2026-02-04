<?php
$argv = ['script', 'json'];
ob_start();
include __DIR__ . '/../../public/health.php';
$output = ob_get_clean();
$data = json_decode($output, true);
if (!$data) {
    throw new Exception('Health output not JSON');
}
$checks = $data['checks']['Metrics'] ?? [];
if (count($checks) === 0) {
    throw new Exception('Metrics missing');
}
echo "Health metrics tests: PASS\n";
