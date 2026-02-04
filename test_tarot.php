<?php

require_once __DIR__ . '/core/Autoloader.php';
require_once __DIR__ . '/config.php';

use Modules\Tarot\TarotService;
use Core\Database;

// Setup
$pdo = Database::getInstance()->getConnection();
$service = new TarotService();
$userId = 1; // Admin user

echo "--- Testing Tarot Service ---\n";

try {
    // 1. Get Spreads
    echo "\n1. Fetching Spreads...\n";
    $spreads = $service->getSpreads();
    echo "Found " . count($spreads) . " spreads.\n";
    foreach ($spreads as $s) {
        echo "- {$s['name']} ({$s['card_count']} cards)\n";
    }

    if (empty($spreads)) {
        die("Error: No spreads found. Did seeder run?\n");
    }
    
    $spreadId = $spreads[1]['id']; // Three Card Spread usually
    echo "Selected Spread ID: $spreadId\n";

    // 2. Perform Reading
    echo "\n2. Performing Reading...\n";
    $question = "What does the future hold for this project?";
    $result = $service->performReading($userId, $spreadId, $question);
    
    echo "Reading ID: " . $result['reading_id'] . "\n";
    echo "Question: " . $result['question'] . "\n";
    echo "Cards Drawn:\n";
    foreach ($result['cards'] as $card) {
        echo "  [{$card['position']}] {$card['card']['name']} ({$card['orientation']})\n";
        echo "   Meaning: " . substr($card['meaning'], 0, 50) . "...\n";
    }

    // 3. Retrieve Reading
    echo "\n3. Retrieving Reading History...\n";
    $history = $service->getReading($result['reading_id']);
    if ($history['reading']['id'] == $result['reading_id']) {
        echo "Successfully retrieved reading history.\n";
    } else {
        echo "Error: Failed to retrieve reading.\n";
    }

    echo "\n--- Test Complete: SUCCESS ---\n";

} catch (Exception $e) {
    echo "\n--- Test Failed ---\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
