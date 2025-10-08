<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AuthService;

class AuthController extends Controller
{
     private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(): void
    {
        $input = $this->getJsonInput();

        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        $result = $this->authService->register($name, $email, $password);

        if ($result['success']) {
            $this->jsonResponse($result['data'], 201);
        } else {
            $this->jsonResponse(['errors' => $result['errors']], 422);
        }
    }

    public function login(): void
    {
        $input = $this->getJsonInput();

        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        $result = $this->authService->login($email, $password);

        if ($result['success']) {
            $this->jsonResponse($result['data'], 200);
        } else {
            $this->jsonResponse(['errors' => $result['errors']], 401);
        }
    }

    public function forgotPassword(): void
    {
        $input = $this->getJsonInput();
        $email = $input['email'] ?? '';

        $result = $this->authService->forgotPassword($email);

        if ($result['success']) {
            $response = ['message' => $result['message']];

            // Include token only for development
            if (isset($result['token'])) {
                $response['reset_token'] = $result['token'];
            }

            $this->jsonResponse($response, 200);
        } else {
            $this->jsonResponse(['errors' => $result['errors']], 422);
        }
    }

    public function resetPassword(): void
    {
        $input = $this->getJsonInput();

        $token = $input['token'] ?? '';
        $newPassword = $input['password'] ?? '';

        $result = $this->authService->resetPassword($token, $newPassword);

        if ($result['success']) {
            $this->jsonResponse(['message' => $result['message']], 200);
        } else {
            $this->jsonResponse(['errors' => $result['errors']], 422);
        }
    }

    private function getJsonInput(): array
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}
