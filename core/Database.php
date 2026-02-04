<?php

namespace Core;

use PDO;
use PDOException;

class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $config = require __DIR__ . '/../config/database.php';

        try {
            if (isset($config['driver']) && $config['driver'] === 'sqlite') {
                $dsn = "sqlite:" . $config['database_file'];
                $this->pdo = new PDO($dsn, null, null, $config['options']);
                
                // Enable foreign keys for SQLite
                $this->pdo->exec("PRAGMA foreign_keys = ON;");
            } else {
                // Fallback to MySQL
                $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
                $this->pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
            }
        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->pdo;
    }

    // Helper method to prevent cloning
    private function __clone() {}
    
    // Helper method to prevent unserializing
    public function __wakeup() {}
}
