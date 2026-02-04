<?php

namespace Modules\Booking;

use Core\Response;
use Modules\Payment\PaymentService;
use Core\Validator;

class BookingController
{
    private $bookingService;
    private $paymentService;

    public function __construct()
    {
        $this->bookingService = new BookingService();
        $this->paymentService = new PaymentService();
    }

    public function getSlots()
    {
        $readerId = $_GET['reader_id'] ?? null;
        if ($readerId !== null && !Validator::int($readerId)) {
            Response::error("Invalid reader_id", 422);
        }
        $slots = $this->bookingService->getAvailableSlots($readerId);
        Response::success($slots);
    }


    public function create()
    {
        // Simple JSON input parsing
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['slot_id']) || !isset($input['user_id'])) {
            Response::error("Missing slot_id or user_id");
        }
        if (!\Core\Validator::int($input['slot_id']) || !\Core\Validator::int($input['user_id'])) {
            Response::error("Invalid slot_id or user_id", 422);
        }

        try {
            $result = $this->bookingService->createBooking($input['user_id'], $input['slot_id']);
            Response::success($result, "Booking created successfully", 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
    
    public function pay()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['booking_id']) || !isset($input['user_id'])) {
             Response::error("Missing booking_id or user_id");
        }
        if (!\Core\Validator::int($input['booking_id']) || !\Core\Validator::int($input['user_id'])) {
            Response::error("Invalid booking_id or user_id", 422);
        }
        
        try {
            $result = $this->paymentService->initiatePayment($input['booking_id'], $input['user_id']);
            Response::success($result);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    // Mock callback endpoint
    public function mockPaymentCallback()
    {
        $ref = $_GET['ref'] ?? null;
        $status = $_GET['status'] ?? 'success'; // default to success for easy testing
        
        if (!$ref) {
            Response::error("Missing payment reference");
        }

        try {
            $result = $this->paymentService->handlePaymentCallback($ref, $status);
            Response::success($result);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}
