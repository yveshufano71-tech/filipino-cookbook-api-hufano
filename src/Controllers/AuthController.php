<?php
// src/Controllers/AuthController.php
// Handles POST /login - the only public (unprotected) endpoint.

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    // Hardcoded credentials as required by the spec.
    const VALID_USERNAME = 'admin';
    const VALID_PASSWORD = 'admin123';
    const TOKEN          = 'dmmmsu-cookbook-token-2026';

    public function login(Request $request, Response $response): Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];

        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if ($username === self::VALID_USERNAME && $password === self::VALID_PASSWORD) {
            $response->getBody()->write(json_encode([
                'token' => self::TOKEN
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        }

        $response->getBody()->write(json_encode([
            'status' => 401,
            'error'  => 'Invalid username or password'
        ]));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(401);
    }
}
