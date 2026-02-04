<?php

namespace Modules\Tarot;

use Core\Response;
use Core\Middleware;
use Core\Logger;
use Modules\Settings\SettingService;
use Modules\Tarot\TarotService;

class TarotController
{
    private $service;

    public function __construct()
    {
        $this->service = new TarotService();
    }

    public function getSpreads()
    {
        try {
            $spreads = $this->service->getSpreads();
            Response::success($spreads);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    public function getSpread()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            Response::error("Missing spread id");
        }
        if (!\Core\Validator::int($id)) {
            Response::error("Invalid spread id", 422);
        }

        try {
            $spread = $this->service->getSpread($id);
            if (!$spread) {
                Response::error("Spread not found", 404);
            }
            Response::success($spread);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    public function performReading()
    {
        // Authenticate user
        $user = Middleware::auth();

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['spread_id'])) {
            Response::error("Missing spread_id");
        }
        if (!\Core\Validator::int($input['spread_id'])) {
            Response::error("Invalid spread_id", 422);
        }
        
        $question = $input['question'] ?? null;
        if ($question !== null && !\Core\Validator::string($question)) {
            Response::error("Invalid question", 422);
        }

        try {
            // Precompute intended variant for logging (align with service logic)
            $strategy = SettingService::get('tarot_ab_split_strategy', 'sticky');
            $abEnabled = SettingService::getFlag('tarot_ab_enabled', false);
            $variant = 'A';
            if ($abEnabled) {
                if ($strategy === 'random') {
                    $ratio = SettingService::get('exp_tarot_rev_ratio', 0.5);
                    $bucket = (mt_rand(0, 1000) / 1000);
                    $variant = $bucket < $ratio ? 'A' : 'B';
                } else {
                    $variant = SettingService::variant('tarot_rev', $user['id']);
                }
            } else {
                $variant = SettingService::get('tarot_reading_variant', 'A');
            }
            $result = $this->service->performReading($user['id'], $input['spread_id'], $question);
            $duration = defined('REQUEST_START') ? round((microtime(true) - REQUEST_START) * 1000) : null;
            Logger::log('info', 'tarot_response', [
                'variant' => $variant,
                'duration_ms' => $duration,
                'status' => 'success',
                'req_id' => defined('REQUEST_ID') ? REQUEST_ID : null
            ]);
            Response::success($result, "Reading completed successfully", 201);
        } catch (\Exception $e) {
            $duration = defined('REQUEST_START') ? round((microtime(true) - REQUEST_START) * 1000) : null;
            Logger::log('error', 'tarot_response', [
                'duration_ms' => $duration,
                'status' => 'error',
                'message' => $e->getMessage(),
                'req_id' => defined('REQUEST_ID') ? REQUEST_ID : null
            ]);
            Response::error($e->getMessage(), 400);
        }
    }

    public function getReading()
    {
        // Authenticate user
        $user = Middleware::auth();
        
        $id = $_GET['id'] ?? null;
        if (!$id) {
            Response::error("Missing reading id");
        }

        try {
            $result = $this->service->getReading($id);
            
            if (!$result) {
                Response::error("Reading not found", 404);
            }

            // Check if user owns reading
            if ($result['reading']['user_id'] != $user['id']) {
                Response::error("Unauthorized access to reading", 403);
            }

            Response::success($result);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }
}
