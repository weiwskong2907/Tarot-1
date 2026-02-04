<?php

namespace Modules\Tarot;

use Core\Database;

class TarotSeeder
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function seed($force = false)
    {
        $this->seedCards($force);
        $this->seedSpreads();
    }

    private function seedCards($force = false)
    {
        // Check if cards exist
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tarot_cards");
        $count = $stmt->fetchColumn();
        
        if (!$force && $count > 0) {
            echo "Tarot cards already seeded.\n";
            return;
        }

        if ($force && $count > 0) {
            echo "Force seeding enabled. Clearing existing cards...\n";
            $this->pdo->exec("DELETE FROM tarot_cards");
            // Reset auto-increment if possible (SQLite specific)
            $this->pdo->exec("DELETE FROM sqlite_sequence WHERE name='tarot_cards'");
        }

        echo "Seeding Tarot cards from JSON...\n";
        
        $jsonPath = __DIR__ . '/../../data/tarot_cards.json';
        if (!file_exists($jsonPath)) {
            echo "Error: JSON file not found at $jsonPath\n";
            return;
        }

        $cards = json_decode(file_get_contents($jsonPath), true);
        if (!$cards) {
            echo "Error: Failed to parse JSON.\n";
            return;
        }

        $sql = "INSERT INTO tarot_cards (
            number, suit, 
            name_en, name_cn, 
            meaning_upright_en, meaning_upright_cn, 
            meaning_reversed_en, meaning_reversed_cn, 
            keywords_en, keywords_cn, 
            description_en, description_cn
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->pdo->prepare($sql);
        
        $this->pdo->beginTransaction();
        try {
            foreach ($cards as $card) {
                $stmt->execute([
                    $card['number'], $card['suit'],
                    $card['name_en'], $card['name_cn'],
                    $card['meaning_upright_en'], $card['meaning_upright_cn'],
                    $card['meaning_reversed_en'], $card['meaning_reversed_cn'],
                    $card['keywords_en'], $card['keywords_cn'],
                    $card['description_en'], $card['description_cn']
                ]);
            }
            $this->pdo->commit();
            echo "Seeded " . count($cards) . " cards from JSON.\n";
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            echo "Error seeding cards: " . $e->getMessage() . "\n";
        }
    }

    private function seedSpreads()
    {
        // Check if spreads exist
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tarot_spreads");
        if ($stmt->fetchColumn() > 0) {
            echo "Tarot spreads already seeded.\n";
            return;
        }

        echo "Seeding Tarot spreads...\n";

        $spreads = [
            [
                'name' => 'Single Card',
                'description' => 'A simple yes/no or daily insight draw.',
                'card_count' => 1,
                'layout' => json_encode([
                    ['index' => 1, 'name' => 'The Answer', 'x' => 0, 'y' => 0]
                ])
            ],
            [
                'name' => 'Three Card Spread',
                'description' => 'Past, Present, and Future.',
                'card_count' => 3,
                'layout' => json_encode([
                    ['index' => 1, 'name' => 'Past', 'x' => -1, 'y' => 0],
                    ['index' => 2, 'name' => 'Present', 'x' => 0, 'y' => 0],
                    ['index' => 3, 'name' => 'Future', 'x' => 1, 'y' => 0]
                ])
            ],
            [
                'name' => 'Celtic Cross',
                'description' => 'Comprehensive analysis of a situation.',
                'card_count' => 10,
                'layout' => json_encode([
                    ['index' => 1, 'name' => 'The Present', 'x' => 0, 'y' => 0],
                    ['index' => 2, 'name' => 'The Challenge', 'x' => 0, 'y' => 0, 'rotation' => 90],
                    ['index' => 3, 'name' => 'The Past', 'x' => -1, 'y' => 0],
                    ['index' => 4, 'name' => 'The Future', 'x' => 1, 'y' => 0],
                    ['index' => 5, 'name' => 'Above (Conscious)', 'x' => 0, 'y' => -1],
                    ['index' => 6, 'name' => 'Below (Unconscious)', 'x' => 0, 'y' => 1],
                    ['index' => 7, 'name' => 'Advice', 'x' => 2, 'y' => 1],
                    ['index' => 8, 'name' => 'External Influences', 'x' => 2, 'y' => 0],
                    ['index' => 9, 'name' => 'Hopes and Fears', 'x' => 2, 'y' => -1],
                    ['index' => 10, 'name' => 'Outcome', 'x' => 2, 'y' => -2]
                ])
            ]
        ];

        $stmt = $this->pdo->prepare("INSERT INTO tarot_spreads (name, description, card_count, layout_json) VALUES (?, ?, ?, ?)");
        
        $this->pdo->beginTransaction();
        foreach ($spreads as $spread) {
            $stmt->execute([
                $spread['name'], $spread['description'], 
                $spread['card_count'], $spread['layout']
            ]);
        }
        $this->pdo->commit();
        echo "Seeded " . count($spreads) . " spreads.\n";
    }
}
