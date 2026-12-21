<?php

class RoleMiddleware
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles = ['admin'])
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function before(array $params): void
    {
        $user = Flight::get('user');

        if (!$user) {
            $this->writeErrorLog(401, 'Authentication required.', null, 'guest');

            Flight::jsonHalt([
                'status' => 'error',
                'message' => 'Authentication required.'
            ], 401);
            return;
        }

        if (!in_array($user['role'], $this->allowedRoles, true)) {
            $this->writeErrorLog(
                403,
                'You do not have permission to perform this action.',
                $user['id'],
                $user['role']
            );

            Flight::jsonHalt([
                'status' => 'error',
                'message' => 'You do not have permission to perform this action.'
            ], 403);
            return;
        }
    }

    private function writeErrorLog(
        int $status,
        string $message,
        ?int $userId,
        string $role
    ): void {
        $logDirectory = __DIR__ . '/../logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => Flight::request()->method,
            'route' => Flight::request()->url,
            'user_id' => $userId,
            'role' => $role,
            'status' => $status,
            'message' => $message
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
