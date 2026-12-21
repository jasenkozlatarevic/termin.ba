<?php

require_once __DIR__ . '/../services/AuthService.php';

class AuthMiddleware
{
    public function before(array $params): void
    {
        $authHeader = Flight::request()->getHeader('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $this->logAuthenticationError('Authentication required.');

            Flight::halt(401, json_encode([
                'status' => 'error',
                'message' => 'Authentication required.'
            ]));
            return;
        }

        try {
            $config = require __DIR__ . '/../config/config.php';
            $authService = new AuthService($config);
            $user = $authService->verifyToken($matches[1]);

            Flight::set('user', $user);

        } catch (Throwable $e) {
            $this->logAuthenticationError('Invalid or expired authentication token.');

            Flight::halt(401, json_encode([
                'status' => 'error',
                'message' => 'Invalid or expired authentication token.'
            ]));
            return;
        }
    }

    private function logAuthenticationError(string $message): void
    {
        $logDirectory = __DIR__ . '/../logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => Flight::request()->method,
            'route' => Flight::request()->url,
            'status' => 401,
            'role' => 'guest',
            'message' => $message
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
