<?php

require_once __DIR__ . '/core/Autoloader.php';
require_once __DIR__ . '/config.php';

use Core\Database;

$dbFile = __DIR__ . '/database.sqlite';
if (file_exists($dbFile)) {
    unlink($dbFile); // Reset DB
}

// Create empty file
touch($dbFile);

try {
    $pdo = Database::getInstance()->getConnection();
    
    $commands = [
        // System Settings
        "CREATE TABLE system_settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            setting_key TEXT NOT NULL UNIQUE,
            setting_value TEXT,
            type TEXT DEFAULT 'STRING',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Users
        "CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT DEFAULT 'USER',
            membership_level TEXT DEFAULT 'BASIC',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Membership Plans
        "CREATE TABLE membership_plans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            price REAL NOT NULL,
            duration_days INTEGER NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Services
        "CREATE TABLE services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            duration_minutes INTEGER NOT NULL,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Service Slots
        "CREATE TABLE service_slots (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            service_id INTEGER NOT NULL,
            reader_id INTEGER NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            status TEXT DEFAULT 'AVAILABLE',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (service_id) REFERENCES services(id),
            FOREIGN KEY (reader_id) REFERENCES users(id)
        )",
        
        // Bookings
        "CREATE TABLE bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            slot_id INTEGER NOT NULL,
            status TEXT DEFAULT 'DRAFT',
            total_amount REAL NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (slot_id) REFERENCES service_slots(id)
        )",
        
        // Booking Status Logs
        "CREATE TABLE booking_status_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            old_status TEXT,
            new_status TEXT NOT NULL,
            changed_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id)
        )",
        
        // Payments
        "CREATE TABLE payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            payment_reference TEXT NOT NULL UNIQUE,
            amount REAL NOT NULL,
            status TEXT DEFAULT 'PENDING',
            payment_method TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id)
        )",
        
        // Consultations
        "CREATE TABLE consultations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL UNIQUE,
            status TEXT DEFAULT 'PENDING',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id)
        )",
        
        // Consultation Messages
        "CREATE TABLE consultation_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            consultation_id INTEGER NOT NULL,
            sender_id INTEGER NOT NULL,
            message_type TEXT DEFAULT 'TEXT',
            content TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (consultation_id) REFERENCES consultations(id),
            FOREIGN KEY (sender_id) REFERENCES users(id)
        )",
        
        // Reviews
        "CREATE TABLE reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            rating INTEGER NOT NULL,
            comment TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )",
        
        // User Tokens (For new Auth)
        "CREATE TABLE user_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token TEXT NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        
        // Notifications
        "CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL,
            title TEXT NOT NULL,
            message TEXT,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",

        // Tarot Cards
        "CREATE TABLE tarot_cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            suit TEXT, -- Major, Wands, Cups, Swords, Pentacles
            rank INTEGER, -- 0-21 for Major, 1-14 for Minor
            image_path TEXT,
            meaning_upright TEXT,
            meaning_reversed TEXT
        )",

        // Tarot Spreads
        "CREATE TABLE tarot_spreads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            card_count INTEGER NOT NULL,
            layout_json TEXT, -- JSON string for positions
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",

        // Tarot Readings (Draws)
        "CREATE TABLE tarot_readings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            spread_id INTEGER,
            question TEXT,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (spread_id) REFERENCES tarot_spreads(id)
        )",

        // Tarot Reading Cards
        "CREATE TABLE tarot_reading_cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reading_id INTEGER NOT NULL,
            card_id INTEGER NOT NULL,
            position_index INTEGER NOT NULL,
            orientation TEXT NOT NULL, -- UPRIGHT, REVERSED
            FOREIGN KEY (reading_id) REFERENCES tarot_readings(id),
            FOREIGN KEY (card_id) REFERENCES tarot_cards(id)
        )"
    ];
    
    foreach ($commands as $sql) {
        $pdo->exec($sql);
    }
    
    echo "SQLite Database initialized successfully.\n";
    
    // Now run the seeder
    require __DIR__ . '/seed.php';

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
