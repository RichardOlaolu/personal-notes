<?php

namespace App\Core;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JWTHandler
{
    private string $secret;
    private int $expiry;

    public function __construct(string $secret, int $expiry)
    {
        $this->secret = $secret;
        $this->expiry = $expiry;
    }

    public function generate(int $userId, string $email): string
    {
        $issuedAt = time();
        $expire = $issuedAt + $this->expiry;

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'userId' => $userId,
            'email' => $email
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function verify(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (Exception $e) {
            return null;
        }
    }

    public function extractFromHeaders(): ?string
    {
        $headers = getallheaders();

        if (!isset($headers['Authorization'])) {
            return null;
        }

        $authHeader = $headers['Authorization'];

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
