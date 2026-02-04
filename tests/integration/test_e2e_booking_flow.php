<?php
require_once __DIR__ . '/../../core/Autoloader.php';

use Modules\Booking\BookingService;
use Modules\Payment\PaymentService;
use Modules\Consultation\ConsultationService;
use Modules\Settings\SettingService;
use Core\Database;

$pdo = Database::getInstance()->getConnection();

// Ensure payments enabled
SettingService::set('payment_enable', true);

// Find an available slot
$stmt = $pdo->query("SELECT id FROM service_slots WHERE status='AVAILABLE' ORDER BY start_time ASC LIMIT 1");
$slotId = $stmt->fetchColumn();
if (!$slotId) {
    throw new Exception('No AVAILABLE slot found');
}

$userId = 1; // assume seeded admin/user exists
$bookingService = new BookingService();
$paymentService = new PaymentService();
$consultService = new ConsultationService();

// Create booking
$booking = $bookingService->createBooking($userId, $slotId);
$bookingId = $booking['booking_id'];

// Initiate payment
$init = $paymentService->initiatePayment($bookingId, $userId);
if ($init['status'] !== 'pending') {
    throw new Exception('Payment initiation did not return pending');
}
$ref = $init['payment_reference'];

// Handle callback success
$cb = $paymentService->handlePaymentCallback($ref, 'success');
if ($cb['new_status'] !== 'SUCCESS') {
    throw new Exception('Payment callback failed to set SUCCESS');
}

// Start consultation
$consult = $consultService->startConsultation($bookingId, $userId);
if ($consult['status'] !== 'ACTIVE') {
    throw new Exception('Consultation not ACTIVE');
}

echo "E2E Booking→Payment→Consultation: PASS\n";
