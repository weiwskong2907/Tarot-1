<?php
/**
 * Tarot Platform Diagnostic & Health Check Tool
 * 
 * Usage:
 * Web: /health.php?key=tarot_secret_key&format=html (or json)
 * CLI: php public/health.php [json|text]
 */

// Configuration
define('ACCESS_KEY', 'tarot_secret_key'); // Change this in production
define('START_TIME', microtime(true));

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable standard output, capture manually

// Load Autoloader
require_once __DIR__ . '/../core/Autoloader.php';

// Helper for formatted output
class DiagnosticReporter {
    private $results = [];
    private $hasErrors = false;

    public function addResult($category, $check, $status, $message = '', $details = null) {
        if ($status === 'FAIL') {
            $this->hasErrors = true;
        }
        $this->results[$category][] = [
            'check' => $check,
            'status' => $status,
            'message' => $message,
            'details' => $details,
            'time' => microtime(true)
        ];
    }

    public function getResults() {
        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'duration' => round(microtime(true) - START_TIME, 4) . 's',
            'status' => $this->hasErrors ? 'UNHEALTHY' : 'HEALTHY',
            'checks' => $this->results
        ];
    }
}

$reporter = new DiagnosticReporter();

// Security Check
$isCli = (php_sapi_name() === 'cli');
$key = $_GET['key'] ?? '';

if (!$isCli && $key !== ACCESS_KEY) {
    http_response_code(403);
    die(json_encode(['error' => 'Unauthorized access.']));
}

// -----------------------------------------------------------------------------
// 1. Server & Environment Checks
// -----------------------------------------------------------------------------
try {
    // PHP Version
    $phpVersion = phpversion();
    if (version_compare($phpVersion, '8.0.0', '>=')) {
        $reporter->addResult('Server', 'PHP Version', 'PASS', "Current: $phpVersion");
    } else {
        $reporter->addResult('Server', 'PHP Version', 'FAIL', "Current: $phpVersion. Recommended: >= 8.0");
    }

    // Extensions
    $requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'curl'];
    foreach ($requiredExtensions as $ext) {
        if (extension_loaded($ext)) {
            $reporter->addResult('Server', "Extension: $ext", 'PASS', "Loaded");
        } else {
            $reporter->addResult('Server', "Extension: $ext", 'FAIL', "Not Loaded");
        }
    }

    // Memory Limit
    $memoryLimit = ini_get('memory_limit');
    $reporter->addResult('Server', 'Memory Limit', 'INFO', $memoryLimit);

    // Disk Space (Check current directory)
    $freeSpace = disk_free_space(__DIR__);
    $totalSpace = disk_total_space(__DIR__);
    $freeSpaceMb = round($freeSpace / 1024 / 1024, 2);
    $reporter->addResult('Server', 'Disk Space', 'PASS', "Free: {$freeSpaceMb} MB");

} catch (Exception $e) {
    $reporter->addResult('Server', 'Environment Check', 'FAIL', $e->getMessage());
}

// -----------------------------------------------------------------------------
// 2. Configuration & Filesystem Checks
// -----------------------------------------------------------------------------
try {
    $requiredFiles = [
        '../config.php',
        '../config/database.php',
        '../core/Database.php',
        '../core/Router.php'
    ];

    foreach ($requiredFiles as $file) {
        $path = __DIR__ . '/' . $file;
        if (file_exists($path)) {
            $reporter->addResult('Filesystem', "File: $file", 'PASS', 'Exists');
            if (!is_readable($path)) {
                $reporter->addResult('Filesystem', "Permissions: $file", 'FAIL', 'Not Readable');
            }
        } else {
            $reporter->addResult('Filesystem', "File: $file", 'FAIL', 'Missing');
        }
    }

    // Check Write Permissions for logs/uploads (Mocking directories)
    // In real app: check storage/logs, public/uploads
    // $reporter->addResult('Filesystem', 'Upload Directory', 'INFO', 'Skipped (Not configured)');

} catch (Exception $e) {
    $reporter->addResult('Filesystem', 'Check', 'FAIL', $e->getMessage());
}

// -----------------------------------------------------------------------------
// 3. Database Connectivity & Integrity
// -----------------------------------------------------------------------------
try {
    // Attempt to load config manually to avoid polluting scope if main config fails
    $dbConfigPath = __DIR__ . '/../config/database.php';
    if (file_exists($dbConfigPath)) {
        $config = require $dbConfigPath;
        
        $dsn = "sqlite:{$config['database_file']}";
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5 // 5 seconds timeout
        ]);
        
        $reporter->addResult('Database', 'Connection', 'PASS', 'Connected successfully');

        // Check Tables
        $requiredTables = [
            'users', 'system_settings', 'bookings', 'services', 
            'consultations', 'payments', 'reviews',
            'tarot_cards', 'tarot_spreads', 'tarot_readings'
        ];
        
        foreach ($requiredTables as $table) {
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                $count = $stmt->fetchColumn();
                $reporter->addResult('Database', "Table: $table", 'PASS', "Rows: $count");
            } catch (PDOException $e) {
                $reporter->addResult('Database', "Table: $table", 'FAIL', "Missing or Error: " . $e->getMessage());
            }
        }

        // Check Critical Data
        $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'payment_enable'");
        $val = $stmt->fetchColumn();
        if ($val !== false) {
            $reporter->addResult('Database', 'Config Data', 'PASS', "payment_enable = $val");
        } else {
            $reporter->addResult('Database', 'Config Data', 'WARN', "payment_enable setting not found");
        }
        
        // Check Tarot Data Integrity
        $stmt = $pdo->query("SELECT COUNT(*) FROM tarot_cards");
        $cardCount = $stmt->fetchColumn();
        if ($cardCount == 78) {
            $reporter->addResult('Database', 'Tarot Data', 'PASS', "78 Cards Loaded");
        } else {
            $reporter->addResult('Database', 'Tarot Data', 'WARN', "Expected 78 cards, found $cardCount. Attempting recovery...");
            try {
                $recoveryEnabled = \Modules\Settings\SettingService::getFlag('tarot_recovery_enabled', true);
                if (!$recoveryEnabled) {
                    $reporter->addResult('Database', 'Tarot Recovery', 'INFO', "Recovery disabled by feature flag");
                } else {
                try {
                    $backupDir = __DIR__ . '/../data/backups';
                    if (!is_dir($backupDir)) {
                        mkdir($backupDir, 0777, true);
                    }
                    $rows = $pdo->query("SELECT * FROM tarot_cards")->fetchAll(PDO::FETCH_ASSOC);
                    $backupFile = $backupDir . '/tarot_cards_backup_' . date('Ymd_His') . '.json';
                    file_put_contents($backupFile, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    $reporter->addResult('Database', 'Tarot Backup', 'PASS', basename($backupFile));
                } catch (Exception $e) {
                    $reporter->addResult('Database', 'Tarot Backup', 'WARN', $e->getMessage());
                }
                    if (class_exists('Modules\Tarot\TarotSeeder')) {
                        ob_start();
                        $seeder = new \Modules\Tarot\TarotSeeder();
                        $seeder->seed(true);
                        ob_end_clean();
                        $stmt = $pdo->query("SELECT COUNT(*) FROM tarot_cards");
                        $newCount = $stmt->fetchColumn();
                        if ($newCount == 78) {
                            $reporter->addResult('Database', 'Tarot Recovery', 'PASS', "Recovered successfully");
                        } else {
                            $reporter->addResult('Database', 'Tarot Recovery', 'FAIL', "Recovery failed. Count: $newCount");
                        }
                    } else {
                        $reporter->addResult('Database', 'Tarot Recovery', 'FAIL', "TarotSeeder class not found");
                    }
                }
            } catch (Exception $e) {
                $reporter->addResult('Database', 'Tarot Recovery', 'FAIL', "Exception: " . $e->getMessage());
            }
        }
        try {
            $missingEn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE name_en IS NULL OR name_en = ''")->fetchColumn();
            $missingCn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE name_cn IS NULL OR name_cn = ''")->fetchColumn();
            $missingUprEn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE meaning_upright_en IS NULL OR meaning_upright_en = ''")->fetchColumn();
            $missingUprCn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE meaning_upright_cn IS NULL OR meaning_upright_cn = ''")->fetchColumn();
            $missingRevEn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE meaning_reversed_en IS NULL OR meaning_reversed_en = ''")->fetchColumn();
            $missingRevCn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE meaning_reversed_cn IS NULL OR meaning_reversed_cn = ''")->fetchColumn();
            $missingDescEn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE description_en IS NULL OR description_en = ''")->fetchColumn();
            $missingDescCn = $pdo->query("SELECT COUNT(*) FROM tarot_cards WHERE description_cn IS NULL OR description_cn = ''")->fetchColumn();
            $reporter->addResult('Database', 'Tarot EN Names', $missingEn == 0 ? 'PASS' : 'WARN', "Missing: $missingEn");
            $reporter->addResult('Database', 'Tarot CN Names', $missingCn == 0 ? 'PASS' : 'WARN', "Missing: $missingCn");
            $reporter->addResult('Database', 'Tarot Upright EN', $missingUprEn == 0 ? 'PASS' : 'WARN', "Missing: $missingUprEn");
            $reporter->addResult('Database', 'Tarot Upright CN', $missingUprCn == 0 ? 'PASS' : 'WARN', "Missing: $missingUprCn");
            $reporter->addResult('Database', 'Tarot Reversed EN', $missingRevEn == 0 ? 'PASS' : 'WARN', "Missing: $missingRevEn");
            $reporter->addResult('Database', 'Tarot Reversed CN', $missingRevCn == 0 ? 'PASS' : 'WARN', "Missing: $missingRevCn");
            $reporter->addResult('Database', 'Tarot Description EN', $missingDescEn == 0 ? 'PASS' : 'WARN', "Missing: $missingDescEn");
            $reporter->addResult('Database', 'Tarot Description CN', $missingDescCn == 0 ? 'PASS' : 'WARN', "Missing: $missingDescCn");
        } catch (Exception $e) {
            $reporter->addResult('Database', 'Tarot Multilingual Check', 'FAIL', $e->getMessage());
        }
        try {
            $jsonPath = __DIR__ . '/../data/tarot_cards.json';
            if (file_exists($jsonPath)) {
                $cardsJson = json_decode(file_get_contents($jsonPath), true);
                if (is_array($cardsJson)) {
                    $jsonCount = count($cardsJson);
                    $reporter->addResult('Database', 'Tarot JSON Count', $jsonCount === 78 ? 'PASS' : 'WARN', "JSON: $jsonCount");
                    $dbNumbers = $pdo->query("SELECT number FROM tarot_cards ORDER BY number")->fetchAll(PDO::FETCH_COLUMN);
                    $jsonNumbers = array_map(function($c){ return $c['number']; }, $cardsJson);
                    sort($jsonNumbers);
                    $diffDbToJson = array_diff($dbNumbers, $jsonNumbers);
                    $diffJsonToDb = array_diff($jsonNumbers, $dbNumbers);
                    if (count($diffDbToJson) === 0 && count($diffJsonToDb) === 0) {
                        $reporter->addResult('Database', 'Tarot DB/JSON Consistency', 'PASS', 'Numbers aligned');
                    } else {
                        $reporter->addResult('Database', 'Tarot DB/JSON Consistency', 'WARN', 'Mismatch in numbers');
                    }
                } else {
                    $reporter->addResult('Database', 'Tarot JSON Parse', 'FAIL', 'Invalid JSON structure');
                }
            } else {
                $reporter->addResult('Database', 'Tarot JSON File', 'WARN', 'Missing');
            }
        } catch (Exception $e) {
            $reporter->addResult('Database', 'Tarot JSON Check', 'FAIL', $e->getMessage());
        }

    } else {
        $reporter->addResult('Database', 'Config', 'FAIL', 'Database config file missing');
    }

} catch (PDOException $e) {
    $reporter->addResult('Database', 'Connection', 'FAIL', $e->getMessage());
} catch (Exception $e) {
    $reporter->addResult('Database', 'General', 'FAIL', $e->getMessage());
}

// -----------------------------------------------------------------------------
// 4. Application Logic & Modules
// -----------------------------------------------------------------------------
try {
    // Check Service Instantiation
    $services = [
        'Modules\Settings\SettingService',
        'Modules\Booking\BookingService',
        'Modules\Payment\PaymentService',
        'Modules\Consultation\ConsultationService',
        'Modules\User\UserService',
        'Modules\Tarot\TarotService'
    ];

    foreach ($services as $service) {
        if (class_exists($service)) {
            try {
                // Some services might require constructor args or DB connection immediately
                // We rely on the fact that we've already checked DB connection above.
                // However, our services instantiate DB in constructor, so this tests DI/DB integration implicitly.
                if ($service === 'Modules\Settings\SettingService') {
                     // Static class, just check loading
                     $service::load();
                     $reporter->addResult('Application', "Module: $service", 'PASS', 'Loaded & Initialized');
                } else {
                    new $service();
                    $reporter->addResult('Application', "Module: $service", 'PASS', 'Instantiated');
                }
            } catch (Exception $e) {
                $reporter->addResult('Application', "Module: $service", 'FAIL', "Instantiation Error: " . $e->getMessage());
            }
        } else {
            $reporter->addResult('Application', "Module: $service", 'FAIL', 'Class not found');
        }
    }

    $logFile = __DIR__ . '/../storage/logs/app.log';
    if (file_exists($logFile)) {
        $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recent = array_slice($lines, -500);
        $durations = [];
        $errors = 0;
        $varDur = ['A' => [], 'B' => []];
        $varErrors = ['A' => 0, 'B' => 0];
        $ab = ['A' => ['count' => 0, 'rev' => 0.0], 'B' => ['count' => 0, 'rev' => 0.0]];
        foreach ($recent as $line) {
            $row = json_decode($line, true);
            if (!$row) continue;
            $d = $row['context']['duration_ms'] ?? null;
            if (is_numeric($d)) $durations[] = (float)$d;
            if (($row['level'] ?? '') === 'error') $errors++;
            if (($row['event'] ?? '') === 'tarot_reading') {
                $v = $row['context']['variant'] ?? null;
                $r = $row['context']['reversed_ratio'] ?? null;
                if (($v === 'A' || $v === 'B') && is_numeric($r)) {
                    $ab[$v]['count'] += 1;
                    $ab[$v]['rev'] += (float)$r;
                }
            }
            if (($row['event'] ?? '') === 'tarot_response') {
                $v = $row['context']['variant'] ?? null;
                $d2 = $row['context']['duration_ms'] ?? null;
                $status = $row['context']['status'] ?? 'success';
                if (($v === 'A' || $v === 'B') && is_numeric($d2)) {
                    $varDur[$v][] = (float)$d2;
                    if ($status === 'error') $varErrors[$v] += 1;
                }
            }
        }
        if (count($durations) > 0) {
            sort($durations);
            $n = count($durations);
            $p95 = $durations[(int)floor(0.95 * ($n - 1))];
            $p99 = $durations[(int)floor(0.99 * ($n - 1))];
            $p50 = $durations[(int)floor(0.50 * ($n - 1))];
            $reporter->addResult('Metrics', 'Latency P50', $p50 <= 200 ? 'PASS' : 'WARN', (string)round($p50, 2) . ' ms');
            $reporter->addResult('Metrics', 'Latency P95', $p95 <= 200 ? 'PASS' : 'WARN', (string)round($p95, 2) . ' ms');
            $reporter->addResult('Metrics', 'Latency P99', $p99 <= 200 ? 'PASS' : 'WARN', (string)round($p99, 2) . ' ms');
            $errorRate = $errors / max($n, 1);
            $status = $errorRate <= 0.001 ? 'PASS' : 'WARN';
            $reporter->addResult('Metrics', 'Error Rate', $status, (string)round($errorRate * 100, 4) . '%');
            $reporter->addResult('Metrics', 'Samples', 'INFO', (string)$n);
            foreach (['A','B'] as $vv) {
                $cnt = $ab[$vv]['count'];
                if ($cnt > 0) {
                    $avgRev = $ab[$vv]['rev'] / $cnt;
                    $reporter->addResult('A/B', "Variant $vv Count", 'INFO', (string)$cnt);
                    $reporter->addResult('A/B', "Variant $vv AvgReversedRatio", 'INFO', (string)round($avgRev, 4));
                }
                $vd = $varDur[$vv];
                if (count($vd) > 0) {
                    sort($vd);
                    $m = count($vd);
                    $vp50 = $vd[(int)floor(0.50 * ($m - 1))];
                    $vp95 = $vd[(int)floor(0.95 * ($m - 1))];
                    $vp99 = $vd[(int)floor(0.99 * ($m - 1))];
                    $reporter->addResult('A/B', "Variant $vv Latency P50", $vp50 <= 200 ? 'PASS' : 'WARN', (string)round($vp50, 2) . ' ms');
                    $reporter->addResult('A/B', "Variant $vv Latency P95", $vp95 <= 200 ? 'PASS' : 'WARN', (string)round($vp95, 2) . ' ms');
                    $reporter->addResult('A/B', "Variant $vv Latency P99", $vp99 <= 200 ? 'PASS' : 'WARN', (string)round($vp99, 2) . ' ms');
                    $er = $varErrors[$vv] / $m;
                    $reporter->addResult('A/B', "Variant $vv Error Rate", $er <= 0.001 ? 'PASS' : 'WARN', (string)round($er * 100, 4) . '%');
                }
            }
        } else {
            $reporter->addResult('Metrics', 'Log Samples', 'WARN', 'No durations in logs');
        }
    } else {
        $reporter->addResult('Metrics', 'Log File', 'WARN', 'Missing');
    }

} catch (Exception $e) {
    $reporter->addResult('Application', 'Autoloader', 'FAIL', $e->getMessage());
}

// -----------------------------------------------------------------------------
// Output Generation
// -----------------------------------------------------------------------------
$finalResults = $reporter->getResults();
$format = $isCli ? ($argv[1] ?? 'text') : ($_GET['format'] ?? 'html');

if ($format === 'json') {
    header('Content-Type: application/json');
    echo json_encode($finalResults, JSON_PRETTY_PRINT);
} else {
    // HTML Output
    if ($isCli) {
        // Text Output for CLI
        echo "========================================\n";
        echo " TAROT PLATFORM DIAGNOSTICS REPORT \n";
        echo "========================================\n";
        echo "Time: " . $finalResults['timestamp'] . "\n";
        echo "Status: " . $finalResults['status'] . "\n";
        echo "Duration: " . $finalResults['duration'] . "\n";
        echo "----------------------------------------\n";
        foreach ($finalResults['checks'] as $category => $checks) {
            echo "\n[$category]\n";
            foreach ($checks as $check) {
                $status = str_pad($check['status'], 5);
                echo "[$status] {$check['check']} - {$check['message']}\n";
            }
        }
        echo "\n========================================\n";
    } else {
        // Web HTML Output
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>System Health Check</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #f3f4f6; padding: 20px; color: #1f2937; }
                .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e5e7eb; padding-bottom: 20px; margin-bottom: 20px; }
                .status-badge { padding: 6px 12px; border-radius: 9999px; font-weight: bold; font-size: 0.875rem; }
                .status-HEALTHY { background-color: #d1fae5; color: #065f46; }
                .status-UNHEALTHY { background-color: #fee2e2; color: #991b1b; }
                
                .section { margin-bottom: 30px; }
                .section-title { font-size: 1.125rem; font-weight: 600; margin-bottom: 15px; color: #374151; border-bottom: 1px solid #f3f4f6; padding-bottom: 5px; }
                
                .check-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f9fafb; }
                .check-item:last-child { border-bottom: none; }
                .check-name { font-weight: 500; }
                .check-message { color: #6b7280; font-size: 0.9rem; margin-right: 10px; }
                .check-status { font-weight: bold; min-width: 50px; text-align: right; }
                
                .pass { color: #10b981; }
                .fail { color: #ef4444; }
                .warn { color: #f59e0b; }
                .info { color: #3b82f6; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <div>
                        <h1 style="margin:0;">System Diagnostics</h1>
                        <small style="color:#6b7280;"><?php echo $finalResults['timestamp']; ?></small>
                    </div>
                    <span class="status-badge status-<?php echo $finalResults['status']; ?>">
                        <?php echo $finalResults['status']; ?>
                    </span>
                </div>

                <?php foreach ($finalResults['checks'] as $category => $checks): ?>
                <div class="section">
                    <div class="section-title"><?php echo $category; ?></div>
                    <?php foreach ($checks as $check): ?>
                        <div class="check-item">
                            <div>
                                <span class="check-name"><?php echo $check['check']; ?></span>
                                <br>
                                <span class="check-message"><?php echo htmlspecialchars($check['message']); ?></span>
                            </div>
                            <div class="check-status <?php echo strtolower($check['status']); ?>">
                                <?php echo $check['status']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div style="margin-top: 20px; text-align: center; color: #9ca3af; font-size: 0.8rem;">
                    Generated in <?php echo $finalResults['duration']; ?>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}
