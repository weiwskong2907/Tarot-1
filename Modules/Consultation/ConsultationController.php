<?php

namespace Modules\Consultation;

use Core\Response;
use Modules\Consultation\ConsultationService;

class ConsultationController
{
    private $service;

    public function __construct()
    {
        $this->service = new ConsultationService();
    }

    public function start()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['booking_id']) || !isset($input['user_id'])) {
            Response::error("Missing booking_id or user_id");
        }
        if (!\Core\Validator::int($input['booking_id']) || !\Core\Validator::int($input['user_id'])) {
            Response::error("Invalid booking_id or user_id", 422);
        }

        try {
            $result = $this->service->startConsultation($input['booking_id'], $input['user_id']);
            Response::success($result, "Consultation started");
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    public function sendMessage()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['consultation_id']) || !isset($input['sender_id']) || !isset($input['content'])) {
            Response::error("Missing required fields");
        }
        if (!\Core\Validator::int($input['consultation_id']) || !\Core\Validator::int($input['sender_id'])) {
            Response::error("Invalid consultation_id or sender_id", 422);
        }
        if (!\Core\Validator::string($input['content'])) {
            Response::error("Invalid content", 422);
        }

        try {
            $result = $this->service->sendMessage(
                $input['consultation_id'], 
                $input['sender_id'], 
                $input['content'],
                $input['type'] ?? 'TEXT'
            );
            Response::success($result, "Message sent");
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    public function getHistory()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            Response::error("Missing consultation id");
        }
        if (!\Core\Validator::int($id)) {
            Response::error("Invalid consultation id", 422);
        }

        try {
            $messages = $this->service->getMessages($id);
            Response::success($messages);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
    
    public function end()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['consultation_id']) || !isset($input['user_id'])) {
            Response::error("Missing consultation_id or user_id");
        }
        if (!\Core\Validator::int($input['consultation_id']) || !\Core\Validator::int($input['user_id'])) {
            Response::error("Invalid consultation_id or user_id", 422);
        }
        
        try {
            $this->service->endConsultation($input['consultation_id'], $input['user_id']);
            Response::success(null, "Consultation ended");
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}
