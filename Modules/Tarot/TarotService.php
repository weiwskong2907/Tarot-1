<?php

namespace Modules\Tarot;

use Core\Database;
use Modules\Settings\SettingService;
use Core\Logger;
use Exception;

class TarotService
{
    private $pdo;
    private static $cache = [
        'spreads' => null,
        'cards' => null
    ];
    private static $cacheTs = [
        'spreads' => 0,
        'cards' => 0
    ];

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getSpreads()
    {
        $ttl = \Modules\Settings\SettingService::get('tarot_cache_ttl_seconds', 60);
        $now = time();
        if (self::$cache['spreads'] !== null && ($now - self::$cacheTs['spreads'] < $ttl)) {
            return self::$cache['spreads'];
        }
        $stmt = $this->pdo->query("SELECT * FROM tarot_spreads");
        $rows = $stmt->fetchAll();
        self::$cache['spreads'] = $rows;
        self::$cacheTs['spreads'] = $now;
        return $rows;
    }

    public function getSpread($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM tarot_spreads WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function performReading($userId, $spreadId, $question = null, $language = 'en')
    {
        $spread = $this->getSpread($spreadId);
        if (!$spread) {
            throw new Exception("Spread not found");
        }

        $allCards = $this->getAllCards();
        
        if (count($allCards) < $spread['card_count']) {
            throw new Exception("Not enough cards in deck");
        }

        shuffle($allCards);

        $drawnCards = array_slice($allCards, 0, $spread['card_count']);
        
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO tarot_readings (user_id, spread_id, question) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $spreadId, $question]);
            $readingId = $this->pdo->lastInsertId();

            $readingCards = [];
            $layout = json_decode($spread['layout_json'], true);

            $strategy = SettingService::get('tarot_ab_split_strategy', 'sticky');
            $abEnabled = SettingService::getFlag('tarot_ab_enabled', false);
            $variant = 'A';
            if ($abEnabled) {
                if ($strategy === 'random') {
                    $ratio = SettingService::get('exp_tarot_rev_ratio', 0.5);
                    $bucket = (mt_rand(0, 1000) / 1000);
                    $variant = $bucket < $ratio ? 'A' : 'B';
                } else {
                    $variant = SettingService::variant('tarot_rev', $userId);
                }
            } else {
                $variant = SettingService::get('tarot_reading_variant', 'A');
            }
            $revProb = $variant === 'B' ? SettingService::get('tarot_reversed_probability', 0.3) : 0.5;
            if (!is_numeric($revProb) || $revProb < 0 || $revProb > 1) {
                $revProb = 0.3;
            }
            foreach ($drawnCards as $index => $card) {
                $orientation = (mt_rand() / mt_getrandmax()) < (1 - $revProb) ? 'UPRIGHT' : 'REVERSED';
                
                $positionName = isset($layout[$index]) ? $layout[$index]['name'] : "Position " . ($index + 1);
                
                $stmt = $this->pdo->prepare("INSERT INTO tarot_reading_cards (reading_id, card_id, position_index, orientation) VALUES (?, ?, ?, ?)");
                $stmt->execute([$readingId, $card['id'], $index, $orientation]);

                $name = $language === 'cn' ? ($card['name_cn'] ?? $card['name_en']) : ($card['name_en'] ?? $card['name_cn']);
                $meaningUpr = $language === 'cn' ? ($card['meaning_upright_cn'] ?? $card['meaning_upright_en']) : ($card['meaning_upright_en'] ?? $card['meaning_upright_cn']);
                $meaningRev = $language === 'cn' ? ($card['meaning_reversed_cn'] ?? $card['meaning_reversed_en']) : ($card['meaning_reversed_en'] ?? $card['meaning_reversed_cn']);

                $readingCards[] = [
                    'card' => [
                        'id' => $card['id'],
                        'number' => $card['number'],
                        'suit' => $card['suit'],
                        'name' => $name,
                        'image' => $card['image_path'] ?? null
                    ],
                    'orientation' => $orientation,
                    'position' => $positionName,
                    'meaning' => $orientation === 'UPRIGHT' ? $meaningUpr : $meaningRev
                ];
            }

            $this->pdo->commit();
            $revCount = 0;
            foreach ($readingCards as $c) {
                if ($c['orientation'] === 'REVERSED') $revCount++;
            }
            $revRatio = count($readingCards) > 0 ? $revCount / count($readingCards) : 0;
            Logger::log('info', 'tarot_reading', [
                'reading_id' => $readingId,
                'user_id' => $userId,
                'spread_id' => $spreadId,
                'variant' => $variant,
                'reversed_probability' => $revProb,
                'reversed_ratio' => $revRatio
            ]);

            return [
                'reading_id' => $readingId,
                'spread' => $spread,
                'question' => $question,
                'date' => date('Y-m-d H:i:s'),
                'cards' => $readingCards,
                'variant' => $variant,
                'reversed_probability' => $revProb
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getReading($readingId, $language = 'en')
    {
        $stmt = $this->pdo->prepare("SELECT * FROM tarot_readings WHERE id = ?");
        $stmt->execute([$readingId]);
        $reading = $stmt->fetch();

        if (!$reading) return null;

        $spread = $this->getSpread($reading['spread_id']);

        $stmt = $this->pdo->prepare("
            SELECT tc.*, trc.orientation, trc.position_index 
            FROM tarot_reading_cards trc
            JOIN tarot_cards tc ON trc.card_id = tc.id
            WHERE trc.reading_id = ?
            ORDER BY trc.position_index ASC
        ");
        $stmt->execute([$readingId]);
        $cardsRaw = $stmt->fetchAll();

        $layout = json_decode($spread['layout_json'], true);
        $cards = [];

        foreach ($cardsRaw as $card) {
            $index = $card['position_index'];
            $positionName = isset($layout[$index]) ? $layout[$index]['name'] : "Position " . ($index + 1);
            $name = $language === 'cn' ? ($card['name_cn'] ?? $card['name_en']) : ($card['name_en'] ?? $card['name_cn']);
            $meaningUpr = $language === 'cn' ? ($card['meaning_upright_cn'] ?? $card['meaning_upright_en']) : ($card['meaning_upright_en'] ?? $card['meaning_upright_cn']);
            $meaningRev = $language === 'cn' ? ($card['meaning_reversed_cn'] ?? $card['meaning_reversed_en']) : ($card['meaning_reversed_en'] ?? $card['meaning_reversed_cn']);
            
            $cards[] = [
                'name' => $name,
                'suit' => $card['suit'],
                'number' => $card['number'],
                'image' => $card['image_path'],
                'orientation' => $card['orientation'],
                'position' => $positionName,
                'meaning' => $card['orientation'] === 'UPRIGHT' ? $meaningUpr : $meaningRev
            ];
        }

        return [
            'reading' => $reading,
            'spread' => $spread,
            'cards' => $cards
        ];
    }

    public function getAllCards()
    {
        $ttl = \Modules\Settings\SettingService::get('tarot_cache_ttl_seconds', 60);
        $now = time();
        if (self::$cache['cards'] !== null && ($now - self::$cacheTs['cards'] < $ttl)) {
            return self::$cache['cards'];
        }
        $stmt = $this->pdo->query("SELECT * FROM tarot_cards");
        $rows = $stmt->fetchAll();
        self::$cache['cards'] = $rows;
        self::$cacheTs['cards'] = $now;
        return $rows;
    }
}
