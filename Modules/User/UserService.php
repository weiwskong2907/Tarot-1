<?php

namespace Modules\User;

use Core\Database;
use Exception;
use PDO;

class UserService
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function register($username, $email, $password, $role = 'USER')
    {
        // Validate inputs
        if (empty($username) || empty($email) || empty($password)) {
            throw new Exception("All fields are required");
        }

        // Check existing email
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists");
        }

        // Hash password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert user (use default created_at for DB compatibility)
        $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $hash, $role]);

        return $this->pdo->lastInsertId();
    }

    public function login($email, $password)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new Exception("Invalid credentials");
        }

        // Generate Token
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        // Store Token
        $stmt = $this->pdo->prepare("INSERT INTO user_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expiresAt]);

        // Remove sensitive data
        unset($user['password_hash']);
        
        return [
            'user' => $user,
            'token' => $token,
            'expires_at' => $expiresAt
        ];
    }
    
    public function validateToken($token)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM user_tokens WHERE token = ?");
        $stmt->execute([$token]);
        $tokenData = $stmt->fetch();
        
        if (!$tokenData) {
            return null;
        }
        
        if (strtotime($tokenData['expires_at']) < time()) {
            return null;
        }
        
        return $this->getUser($tokenData['user_id']);
    }
    
    public function getUser($id)
    {
        $stmt = $this->pdo->prepare("SELECT id, username, email, role, membership_level FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
