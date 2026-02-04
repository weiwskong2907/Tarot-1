<?php

// Basic Entry Point

define('REQUEST_START', microtime(true));
define('REQUEST_ID', bin2hex(random_bytes(8)));
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../core/Response.php';

use Core\Router;
use Core\Response;
use Modules\Booking\BookingController;
use Modules\Consultation\ConsultationController;
use Modules\User\UserController;
use Modules\Admin\AdminController;
use Modules\Review\ReviewController;
use Modules\Settings\SettingService;
use Modules\Tarot\TarotController;

$router = new Router();

// Test Route
$router->get('/api/test', function() {
    Response::success(['message' => 'Tarot API is running!']);
});

// User Routes
$router->post('/api/register', [UserController::class, 'register']);
$router->post('/api/login', [UserController::class, 'login']);

// Admin Routes
$router->post('/api/admin/settings', [AdminController::class, 'updateSettings']);
$router->get('/api/admin/bookings', [AdminController::class, 'getAllBookings']);

// Settings
$router->get('/api/settings', function() {
    // Expose only public settings? For now expose all for admin testing
    // In real app, filter sensitive data
    // Here we just demo getting a specific one
    $paymentEnabled = SettingService::get('payment_enable');
    Response::success([
        'payment_enable' => $paymentEnabled,
        'platform_name' => SettingService::get('platform_name')
    ]);
});

// Booking Routes
$router->get('/api/slots', [BookingController::class, 'getSlots']);
$router->post('/api/bookings', [BookingController::class, 'create']);
$router->post('/api/bookings/pay', [BookingController::class, 'pay']);

// Payment Webhook (Mock)
$router->get('/api/payment/callback', [BookingController::class, 'mockPaymentCallback']);

// Consultation Routes
$router->post('/api/consultations', [ConsultationController::class, 'start']);
$router->post('/api/consultations/messages', [ConsultationController::class, 'sendMessage']);
$router->get('/api/consultations/messages', [ConsultationController::class, 'getHistory']);
$router->post('/api/consultations/end', [ConsultationController::class, 'end']);

// Review Routes
$router->post('/api/reviews', [ReviewController::class, 'create']);
$router->get('/api/reviews', [ReviewController::class, 'index']);

// Tarot Routes
$router->get('/api/tarot/spreads', [TarotController::class, 'getSpreads']);
$router->get('/api/tarot/spread', [TarotController::class, 'getSpread']);
$router->post('/api/tarot/reading', [TarotController::class, 'performReading']);
$router->get('/api/tarot/reading', [TarotController::class, 'getReading']);

// Dispatch
$router->dispatch();
