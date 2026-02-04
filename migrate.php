<?php

require_once __DIR__ . '/core/Autoloader.php';
require_once __DIR__ . '/config.php';

use Core\Database;

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Execute migration
    $sql = file_get_contents(__DIR__ . '/migrations_enhancement.sql');
    $pdo->exec($sql);
    
    echo "Enhanced migrations applied successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
