<?php

namespace App\Services;

use App\Models\User;
use App\Core\JWTHandler;

class AuthService
{
    private User $userModel;
    private JWTHandler $jwt;

    public function __construct(User $userModel, JWTHandler $jwt)
    {
        $this->userModel = $userModel;
        $this->jwt = $jwt;
    }

    public function register(string $name, string $email, string $password): array
    {
        // Validate input
        $errors = $this->validateRegistration($name, $email, $password);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check if email exists
        if ($this->userModel->emailExists($email)) {
            return ['success' => false, 'errors' => ['email' => 'Email already registered']];
        }

        // Create user
        try {
            $userId = $this->userModel->createUser($name, $email, $password);
            $token = $this->jwt->generate($userId, $email);

            return [
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $userId,
                        'name' => $name,
                        'email' => $email
                    ],
                    'token' => $token
                ]
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'errors' => ['server' => 'Registration failed']];
        }
    }

    public function login(string $email, string $password): array
    {
        // Validate input
        if (empty($email) || empty($password)) {
            return ['success' => false, 'errors' => ['credentials' => 'Email and password required']];
        }

        // Find user
        $user = $this->userModel->findByEmail($email);

        if (!$user || !$this->userModel->verifyPassword($user, $password)) {
            return ['success' => false, 'errors' => ['credentials' => 'Invalid email or password']];
        }

        // Generate token
        $token = $this->jwt->generate((int)$user['id'], $user['email']);

        return [
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email']
                ],
                'token' => $token
            ]
        ];
    }

    public function verifyToken(string $token): ?object
    {
        return $this->jwt->verify($token);
    }

    public function forgotPassword(string $email): array
    {
        if (empty($email)) {
            return ['success' => false, 'errors' => ['email' => 'Email is required']];
        }

        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            // Don't reveal if email exists
            return ['success' => true, 'message' => 'If email exists, reset link sent'];
        }

        // Generate reset token
        $resetToken = bin2hex(random_bytes(32));
        $this->userModel->setResetToken((int)$user['id'], $resetToken);

        // In production, send email with reset link
        // For now, return token (in real app, never return this)
        return [
            'success' => true,
            'message' => 'Reset token generated',
            'token' => $resetToken // Remove this in production
        ];
    }

    public function resetPassword(string $token, string $newPassword): array
    {
        if (empty($token) || empty($newPassword)) {
            return ['success' => false, 'errors' => ['fields' => 'Token and password required']];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'errors' => ['password' => 'Password must be at least 6 characters']];
        }

        $user = $this->userModel->findByResetToken($token);

        if (!$user) {
            return ['success' => false, 'errors' => ['token' => 'Invalid or expired reset token']];
        }

        $this->userModel->resetPassword((int)$user['id'], $newPassword);

        return ['success' => true, 'message' => 'Password reset successful'];
    }

    private function validateRegistration(string $name, string $email, string $password): array
    {
        $errors = [];

        if (empty($name)) {
            $errors['name'] = 'Name is required';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }

        if (empty($password) || strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters';
        }

        return $errors;
    }
}
