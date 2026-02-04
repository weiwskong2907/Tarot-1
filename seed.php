<?php

require_once __DIR__ . '/core/Autoloader.php';
require_once __DIR__ . '/config.php';

use Core\Database;

try {
    $pdo = Database::getInstance()->getConnection();
    echo "Connected to database.\n";

    // 1. Clear existing data (Optional - handle with care)
    // $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    // $pdo->exec("TRUNCATE TABLE users");
    // $pdo->exec("TRUNCATE TABLE services");
    // $pdo->exec("TRUNCATE TABLE service_slots");
    // $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 2. Create Users (Admin, Reader, User)
    $password = password_hash('password', PASSWORD_DEFAULT);
    
    // Check if users exist first
    $stmt = $pdo->query("SELECT count(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)")
            ->execute(['Admin User', 'admin@tarot.com', $password, 'SUPER_ADMIN']);
            
        $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)")
            ->execute(['Master Tarot', 'reader@tarot.com', $password, 'READER']);
            
        $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)")
            ->execute(['Test Client', 'client@tarot.com', $password, 'USER']);
            
        echo "Users seeded.\n";
    }

    // 3. Create Services
    $stmt = $pdo->query("SELECT count(*) FROM services");
    if ($stmt->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO services (name, description, price, duration_minutes) VALUES (?, ?, ?, ?)")
            ->execute(['General Reading', 'A general 3-card spread reading', 50.00, 30]);
            
        $pdo->prepare("INSERT INTO services (name, description, price, duration_minutes) VALUES (?, ?, ?, ?)")
            ->execute(['Full Life Path', 'In-depth Celtic Cross reading', 120.00, 60]);
            
        echo "Services seeded.\n";
    }

    // 4. Create Slots (Next 7 days)
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'READER' LIMIT 1");
    $readerId = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT id FROM services LIMIT 1");
    $serviceId = $stmt->fetchColumn();

    if ($readerId && $serviceId) {
        $count = 0;
        for ($i = 0; $i < 7; $i++) {
            // 2 slots per day
            $date = date('Y-m-d', strtotime("+$i days"));
            
            $start1 = "$date 10:00:00";
            $end1 = "$date 10:30:00";
            
            $start2 = "$date 14:00:00";
            $end2 = "$date 14:30:00";
            
            // Use INSERT OR IGNORE for SQLite (compatible with MySQL as INSERT IGNORE usually, but syntax differs)
            // For SQLite it is INSERT OR IGNORE. For MySQL it is INSERT IGNORE.
            // Let's use standard try/catch or check if exists.
            
            // Simple check to avoid complexity
            $check = $pdo->prepare("SELECT count(*) FROM service_slots WHERE reader_id = ? AND start_time = ?");
            $check->execute([$readerId, $start1]);
            if ($check->fetchColumn() == 0) {
                 $stmt = $pdo->prepare("INSERT INTO service_slots (service_id, reader_id, start_time, end_time, status) VALUES (?, ?, ?, ?, 'AVAILABLE')");
                 $stmt->execute([$serviceId, $readerId, $start1, $end1]);
                 $count++;
            }
            
            $check->execute([$readerId, $start2]);
            if ($check->fetchColumn() == 0) {
                 $stmt = $pdo->prepare("INSERT INTO service_slots (service_id, reader_id, start_time, end_time, status) VALUES (?, ?, ?, ?, 'AVAILABLE')");
                 $stmt->execute([$serviceId, $readerId, $start2, $end2]);
                 $count++;
            }
        }
        echo "Slots seeded: $count created.\n";
    }

    // 5. Seed Tarot Data
    require_once __DIR__ . '/Modules/Tarot/TarotSeeder.php';
    $tarotSeeder = new \Modules\Tarot\TarotSeeder();
    $tarotSeeder->seed();

    echo "Seeding complete.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
