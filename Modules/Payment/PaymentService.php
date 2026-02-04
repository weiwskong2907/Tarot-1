<?php

namespace Modules\Payment;

use Core\Database;
use Modules\Settings\SettingService;
use Modules\Booking\BookingService;
use Modules\Notification\NotificationService;
use Exception;

class PaymentService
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
     * Initiate a payment for a booking
     */
    public function initiatePayment($bookingId, $userId)
    {
        // 1. Check if payments are enabled globally
        $paymentEnabled = SettingService::get('payment_enable', true);

        if (!$paymentEnabled) {
            // If online payment is disabled, maybe just confirm booking or mark as pending manual payment?
            // Requirement: "false -> prohibit online payment, show offline payment or prompt"
            return [
                'status' => 'offline',
                'message' => 'Online payment is currently disabled. Please contact admin for offline payment.',
                'booking_id' => $bookingId
            ];
        }

        // 2. Get booking details
        $booking = $this->bookingService->getBooking($bookingId);
        if (!$booking) {
            throw new Exception("Booking not found");
        }
        
        if ($booking['user_id'] != $userId) {
            throw new Exception("Unauthorized access to booking");
        }

        if ($booking['status'] !== 'DRAFT' && $booking['status'] !== 'PENDING_PAYMENT') {
             throw new Exception("Booking is not in a payable state");
        }

        // 3. Mock Payment Gateway Interaction
        // In real life, we would call Stripe/PayPal here.
        // We generate a reference and save a pending payment record.
        
        $paymentRef = 'PAY-' . strtoupper(uniqid()) . '-' . $bookingId;
        
        $stmt = $this->pdo->prepare("INSERT INTO payments (booking_id, payment_reference, amount, status, payment_method) VALUES (?, ?, ?, 'PENDING', 'CREDIT_CARD')");
        
        $stmt->execute([$bookingId, $paymentRef, $booking['total_amount']]);
        
        // Update booking status
        $this->bookingService->updateStatus($bookingId, 'PENDING_PAYMENT', $userId);
        
        return [
            'status' => 'pending',
            'payment_reference' => $paymentRef,
            'amount' => $booking['total_amount'],
            'redirect_url' => "/api/payment/mock-success?ref=$paymentRef" // Mock URL for testing
        ];
    }

    /**
     * Handle Payment Callback (Webhook)
     * Simulated for this environment
     */
    public function handlePaymentCallback($paymentReference, $status)
    {
        try {
            $this->pdo->beginTransaction();
            
            // Find payment
            $stmt = $this->pdo->prepare("SELECT * FROM payments WHERE payment_reference = ?");
            $stmt->execute([$paymentReference]);
            $payment = $stmt->fetch();
            
            if (!$payment) {
                throw new Exception("Payment not found");
            }
            
            if ($payment['status'] === 'SUCCESS') {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                return ['status' => 'already_processed'];
            }

            // Update Payment
            $newStatus = ($status === 'success') ? 'SUCCESS' : 'FAILED';
            $updatePayment = $this->pdo->prepare("UPDATE payments SET status = ? WHERE id = ?");
            $updatePayment->execute([$newStatus, $payment['id']]);
            
            // Log
            $this->logPayment($payment['id'], "Callback received: $status");

            // Commit payment transaction before invoking booking updates (avoid nested transactions)
            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            // Update Booking and notify after commit
            if ($newStatus === 'SUCCESS') {
                $this->bookingService->updateStatus($payment['booking_id'], 'PAID');
                $this->bookingService->updateStatus($payment['booking_id'], 'CONFIRMED'); 

                $booking = $this->bookingService->getBooking($payment['booking_id']);
                $this->notifier->create(
                    $booking['user_id'], 
                    'PAYMENT_RECEIVED', 
                    'Payment Confirmed', 
                    "Your payment of {$payment['amount']} for booking #{$payment['booking_id']} has been received."
                );
            }

            return ['status' => 'processed', 'new_status' => $newStatus];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
    
    private function logPayment($paymentId, $details) {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS payment_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            payment_id INTEGER,
            action TEXT,
            details TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $stmt = $this->pdo->prepare("INSERT INTO payment_logs (payment_id, action, details) VALUES (?, 'CALLBACK', ?)");
        $stmt->execute([$paymentId, $details]);
    }
}
