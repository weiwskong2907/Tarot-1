<?php

namespace Modules\User;

use Core\Response;
use Modules\User\UserService;
use Core\Validator;

class UserController
{
    private $service;

    public function __construct()
    {
        $this->service = new UserService();
    }

    public function register()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!Validator::string($input['username'] ?? '') || !Validator::string($input['password'] ?? '')) {
            Response::error("Invalid username or password", 422);
        }
        $email = $input['email'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error("Invalid email", 422);
        }
        $role = $input['role'] ?? 'USER';
        if (!Validator::enum($role, ['USER','READER','ADMIN','SUPER_ADMIN'])) {
            Response::error("Invalid role", 422);
        }
        try {
            $userId = $this->service->register(
                $input['username'] ?? '',
                $input['email'] ?? '',
                $input['password'] ?? '',
                $input['role'] ?? 'USER'
            );
            Response::success(['user_id' => $userId], "User registered successfully", 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    public function login()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!filter_var(($input['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            Response::error("Invalid email", 422);
        }
        try {
            $user = $this->service->login(
                $input['email'] ?? '',
                $input['password'] ?? ''
            );
            Response::success($user, "Login successful");
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }
}
