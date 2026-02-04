<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/core/Database.php';

use Core\Database;

try {
    $pdo = Database::getInstance()->getConnection();
    echo "Connected to database.\n";

    // 1. Drop old table if exists (since we are changing structure drastically)
    // In production we would migrate data, but here we can re-seed
    $pdo->exec("DROP TABLE IF EXISTS tarot_reading_cards"); // Depends on cards
    $pdo->exec("DROP TABLE IF EXISTS tarot_cards");

    // 2. Create New Schema
    $commands = [
        // Tarot Cards
        "CREATE TABLE tarot_cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            number INTEGER,
            suit TEXT, 
            name_en TEXT NOT NULL,
            name_cn TEXT,
            meaning_upright_en TEXT,
            meaning_upright_cn TEXT,
            meaning_reversed_en TEXT,
            meaning_reversed_cn TEXT,
            keywords_en TEXT,
            keywords_cn TEXT,
            description_en TEXT,
            description_cn TEXT,
            image_path TEXT
        )",
        
        // Re-create reading cards table
         "CREATE TABLE IF NOT EXISTS tarot_reading_cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reading_id INTEGER NOT NULL,
            card_id INTEGER NOT NULL,
            position_index INTEGER NOT NULL,
            orientation TEXT NOT NULL, 
            FOREIGN KEY (reading_id) REFERENCES tarot_readings(id),
            FOREIGN KEY (card_id) REFERENCES tarot_cards(id)
        )"
    ];

    foreach ($commands as $sql) {
        $pdo->exec($sql);
    }
    echo "Tarot schema recreated.\n";

    // Run Seeder
    require_once __DIR__ . '/Modules/Tarot/TarotSeeder.php';
    $seeder = new \Modules\Tarot\TarotSeeder();
    $seeder->seed();

    echo "Tarot update complete.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
