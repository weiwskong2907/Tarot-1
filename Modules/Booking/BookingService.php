<?php

namespace Modules\Booking;

use Core\Database;
use Modules\Notification\NotificationService;
use PDO;
use Exception;

class BookingService
{
    private $pdo;
    private $notifier;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        $this->notifier = new NotificationService();
    }

    /**
     * Get available slots for a specific service or reader
     */
    public function getAvailableSlots($readerId = null)
    {
        $sql = "SELECT ss.*, s.name as service_name, s.price, s.duration_minutes 
                FROM service_slots ss
                JOIN services s ON ss.service_id = s.id
                WHERE ss.status = 'AVAILABLE' AND ss.start_time > CURRENT_TIMESTAMP";
        
        $params = [];
        if ($readerId) {
            $sql .= " AND ss.reader_id = ?";
            $params[] = $readerId;
        }
        
        $sql .= " ORDER BY ss.start_time ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Create a new booking
     * 
     * 1. Lock the slot
     * 2. Create booking record
     * 3. Log status
     */
    public function createBooking($userId, $slotId)
    {
        try {
            $this->pdo->beginTransaction();

            // 1. Atomically lock the slot if currently AVAILABLE (SQLite/MySQL compatible)
            $lockStmt = $this->pdo->prepare("UPDATE service_slots SET status = 'LOCKED' WHERE id = ? AND status = 'AVAILABLE'");
            $lockStmt->execute([$slotId]);
            if ($lockStmt->rowCount() === 0) {
                throw new Exception("Slot is not available.");
            }
            $stmt = $this->pdo->prepare("SELECT * FROM service_slots WHERE id = ?");
            $stmt->execute([$slotId]);
            $slot = $stmt->fetch();

            // Get service details for price
            $stmtService = $this->pdo->prepare("SELECT price FROM services WHERE id = ?");
            $stmtService->execute([$slot['service_id']]);
            $service = $stmtService->fetch();

            if (!$service) {
                throw new Exception("Service not found.");
            }

            // Slot already locked above

            // 2. Create booking
            $stmtBooking = $this->pdo->prepare("INSERT INTO bookings (user_id, slot_id, status, total_amount) VALUES (?, ?, 'DRAFT', ?)");
            $stmtBooking->execute([$userId, $slotId, $service['price']]);
            $bookingId = $this->pdo->lastInsertId();

            // 3. Log initial status
            $this->logStatus($bookingId, null, 'DRAFT', $userId);
            
            // Notification
            $this->notifier->create($userId, 'BOOKING_CREATED', 'Booking Created', "Your booking #$bookingId has been created. Please complete payment.");

            $this->pdo->commit();

            return [
                'booking_id' => $bookingId,
                'status' => 'DRAFT',
                'amount' => $service['price']
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update booking status
     */
    public function updateStatus($bookingId, $newStatus, $changedBy = null)
    {
        try {
            $this->pdo->beginTransaction();

            // Get current status
            $stmt = $this->pdo->prepare("SELECT status FROM bookings WHERE id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();

            if (!$booking) {
                throw new Exception("Booking not found.");
            }

            $oldStatus = $booking['status'];

            // Update status
            $updateStmt = $this->pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $bookingId]);

            // Log change
            $this->logStatus($bookingId, $oldStatus, $newStatus, $changedBy);

            // If cancelled/refunded, release slot? 
            // Simplified logic: if cancelled, release slot to available? 
            // Ideally we might want to check if it's in the future.
            if ($newStatus === 'CANCELLED' || $newStatus === 'REFUNDED') {
                 // Get slot id
                 $stmtSlot = $this->pdo->prepare("SELECT slot_id FROM bookings WHERE id = ?");
                 $stmtSlot->execute([$bookingId]);
                 $slotId = $stmtSlot->fetchColumn();
                 
                 // Release slot
                 $this->pdo->prepare("UPDATE service_slots SET status = 'AVAILABLE' WHERE id = ?")->execute([$slotId]);
            }
            
            // If Confirmed/Paid, mark slot as BOOKED
            if ($newStatus === 'CONFIRMED' || $newStatus === 'PAID') {
                 $stmtSlot = $this->pdo->prepare("SELECT slot_id FROM bookings WHERE id = ?");
                 $stmtSlot->execute([$bookingId]);
                 $slotId = $stmtSlot->fetchColumn();
                 
                 $this->pdo->prepare("UPDATE service_slots SET status = 'BOOKED' WHERE id = ?")->execute([$slotId]);
            }

            $this->pdo->commit();
            return true;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function logStatus($bookingId, $oldStatus, $newStatus, $changedBy)
    {
        $stmt = $this->pdo->prepare("INSERT INTO booking_status_logs (booking_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$bookingId, $oldStatus, $newStatus, $changedBy]);
    }
    
    public function getBooking($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
