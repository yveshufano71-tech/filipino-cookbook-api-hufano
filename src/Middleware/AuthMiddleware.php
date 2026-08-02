<?php
// src/Middleware/AuthMiddleware.php
// Protects routes by requiring a valid Bearer token.
// Every route EXCEPT /login is wrapped with this middleware.

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware
{
    // Static token as required by the spec. In a real app this would be
    // a signed/expiring JWT, but the assignment calls for a fixed token.
    const VALID_TOKEN = 'dmmmsu-cookbook-token-2026';

    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        // Some HTTP clients accidentally send the Authorization header twice
        // (e.g. once from an "Auth" tab and once from a manually-added header
        // in the Headers tab). getHeaderLine() joins duplicate header values
        // with ", ", so we only look at the FIRST value to stay tolerant of that.
        $rawHeader = $request->getHeaderLine('Authorization');
        $authHeader = trim(explode(',', $rawHeader)[0] ?? '');

        // Header missing entirely
        if (empty($authHeader)) {
            return $this->unauthorized('Authorization header is missing');
        }

        // Must match "Bearer <token>"
        if (!preg_match('/^Bearer\s+(\S+)/i', $authHeader, $matches)) {
            return $this->unauthorized('Authorization header must be in the format: Bearer <token>');
        }

        $token = trim($matches[1]);

        if (!hash_equals(self::VALID_TOKEN, $token)) {
            return $this->unauthorized('Invalid or expired token');
        }

        // Token is valid -> continue to the next middleware/route handler
        return $handler->handle($request);
    }

    private function unauthorized(string $message): Response
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode([
            'status'  => 401,
            'error'   => 'Unauthorized',
            'message' => $message
        ]));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(401);
    }
}