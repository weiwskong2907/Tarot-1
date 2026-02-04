<?php

namespace Modules\Admin;

use Core\Response;
use Modules\Settings\SettingService;
use Modules\Booking\BookingService;
use Core\Database;
use PDO;
use Core\Validator;

class AdminController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Update System Settings
     */
    public function updateSettings()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['settings']) || !is_array($input['settings'])) {
            Response::error("Invalid settings data");
        }

        $results = [];
        foreach ($input['settings'] as $key => $value) {
            if (!Validator::string($key)) {
                $results[$key] = 'failed';
                continue;
            }
            $success = SettingService::set($key, $value);
            $results[$key] = $success ? 'updated' : 'failed';
        }

        Response::success($results, "Settings updated");
    }

    /**
     * Get all bookings (Admin View)
     */
    public function getAllBookings()
    {
        $stmt = $this->pdo->query("
            SELECT b.*, u.username as user_name, s.name as service_name, ss.start_time
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN service_slots ss ON b.slot_id = ss.id
            JOIN services s ON ss.service_id = s.id
            ORDER BY b.created_at DESC
        ");
        $bookings = $stmt->fetchAll();
        Response::success($bookings);
    }
}
