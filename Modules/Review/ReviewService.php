<?php

namespace Modules\Review;

use Core\Database;
use Exception;
use PDO;

class ReviewService
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function createReview($bookingId, $userId, $rating, $comment)
    {
        // 1. Validate Booking
        $stmt = $this->pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new Exception("Booking not found");
        }

        if ($booking['user_id'] != $userId) {
            throw new Exception("Unauthorized");
        }

        if ($booking['status'] !== 'COMPLETED') {
            throw new Exception("Only completed bookings can be reviewed");
        }

        // 2. Validate Rating
        if ($rating < 1 || $rating > 5) {
            throw new Exception("Rating must be between 1 and 5");
        }

        // 3. Create Review Table if not exists (Lazy migration for this demo)
        $this->ensureTableExists();

        // 4. Insert Review
        $stmt = $this->pdo->prepare("INSERT INTO reviews (booking_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$bookingId, $userId, $rating, $comment]);

        return $this->pdo->lastInsertId();
    }

    public function getReviews($limit = 10)
    {
        $this->ensureTableExists();
        $stmt = $this->pdo->prepare("
            SELECT r.*, u.username 
            FROM reviews r
            JOIN users u ON r.user_id = u.id
            ORDER BY r.created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function ensureTableExists()
    {
        $sql = "CREATE TABLE IF NOT EXISTS reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            user_id INT NOT NULL,
            rating INT NOT NULL,
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )";
        $this->pdo->exec($sql);
    }
}
