<?php

namespace Modules\Consultation;

use Core\Database;
use Modules\Booking\BookingService;
use Modules\Notification\NotificationService;
use Exception;
use PDO;

class ConsultationService
{
    private $pdo;
    private $bookingService;
    private $notifier;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        $this->bookingService = new BookingService();
        $this->notifier = new NotificationService();
    }

    /**
     * Start a consultation session from a confirmed booking
     */
    public function startConsultation($bookingId, $userId)
    {
        // 1. Verify Booking
        $booking = $this->bookingService->getBooking($bookingId);
        if (!$booking) {
            throw new Exception("Booking not found");
        }

        // Verify user is either the client or the reader (reader logic needs user role check, simplified here)
        // For now assuming userId is the client.
        if ($booking['user_id'] != $userId) {
            // In a real app, we'd also check if userId is the assigned reader
            // throw new Exception("Unauthorized access to booking");
        }

        if ($booking['status'] !== 'CONFIRMED' && $booking['status'] !== 'PAID') {
            throw new Exception("Booking must be CONFIRMED or PAID to start consultation. Current status: " . $booking['status']);
        }

        // 2. Check if consultation already exists
        $stmt = $this->pdo->prepare("SELECT * FROM consultations WHERE booking_id = ?");
        $stmt->execute([$bookingId]);
        $existing = $stmt->fetch();

        if ($existing) {
            return $existing;
        }

        // 3. Create Consultation
        $stmt = $this->pdo->prepare("INSERT INTO consultations (booking_id, status) VALUES (?, 'ACTIVE')");
        $stmt->execute([$bookingId]);
        
        $id = $this->pdo->lastInsertId();
        
        // Update booking status to IN_PROGRESS
        $this->bookingService->updateStatus($bookingId, 'IN_PROGRESS', $userId);

        // Notify User
        $this->notifier->create(
            $booking['user_id'], 
            'CONSULTATION_STARTED', 
            'Consultation Started', 
            "Your consultation for booking #$bookingId has started. Please join the chat."
        );

        return [
            'id' => $id,
            'booking_id' => $bookingId,
            'status' => 'ACTIVE'
        ];
    }

    /**
     * Send a message in a consultation
     */
    public function sendMessage($consultationId, $senderId, $content, $type = 'TEXT')
    {
        // Check if consultation is active
        $stmt = $this->pdo->prepare("SELECT * FROM consultations WHERE id = ?");
        $stmt->execute([$consultationId]);
        $consultation = $stmt->fetch();

        if (!$consultation || $consultation['status'] !== 'ACTIVE') {
            throw new Exception("Consultation is not active");
        }

        $stmt = $this->pdo->prepare("INSERT INTO consultation_messages (consultation_id, sender_id, message_type, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$consultationId, $senderId, $type, $content]);

        return [
            'id' => $this->pdo->lastInsertId(),
            'consultation_id' => $consultationId,
            'sender_id' => $senderId,
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Get message history
     */
    public function getMessages($consultationId)
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*, u.username as sender_name 
            FROM consultation_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.consultation_id = ?
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$consultationId]);
        return $stmt->fetchAll();
    }

    /**
     * End a consultation
     */
    public function endConsultation($consultationId, $userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM consultations WHERE id = ?");
        $stmt->execute([$consultationId]);
        $consultation = $stmt->fetch();

        if (!$consultation) {
            throw new Exception("Consultation not found");
        }

        $this->pdo->beginTransaction();
        try {
            // Update consultation status
            $stmt = $this->pdo->prepare("UPDATE consultations SET status = 'ARCHIVED' WHERE id = ?");
            $stmt->execute([$consultationId]);

            // Update booking status
            $this->bookingService->updateStatus($consultation['booking_id'], 'COMPLETED', $userId);

            // Notify User
            $booking = $this->bookingService->getBooking($consultation['booking_id']);
            $this->notifier->create(
                $booking['user_id'], 
                'CONSULTATION_ENDED', 
                'Consultation Completed', 
                "Your consultation for booking #{$consultation['booking_id']} has ended. Thank you!"
            );

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
