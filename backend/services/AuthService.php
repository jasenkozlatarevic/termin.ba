<?php

require_once __DIR__ . '/../dao/UserDao.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    private UserDao $userDao;
    private string $secret;
    private string $issuer;
    private int $expiration;

    public function __construct(array $config)
    {
        $this->userDao = new UserDao();

        $this->secret = $config['jwt']['secret'];
        $this->issuer = $config['jwt']['issuer'];
        $this->expiration = (int) $config['jwt']['expiration'];

        if (
            empty($this->secret) ||
            $this->secret === 'CHANGE_THIS_TO_A_RANDOM_SECRET'
        ) {
            throw new RuntimeException('JWT secret is not configured.');
        }
    }

    public function register(array $data): array
    {
        $fullName = trim($data['full_name'] ?? $data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if ($fullName === '' || strlen($fullName) > 100) {
            throw new InvalidArgumentException('Invalid full name.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Password must contain at least 8 characters.'
            );
        }

        if ($this->userDao->getByEmail($email)) {
            throw new InvalidArgumentException(
                'Email address is already registered.'
            );
        }

        $userId = $this->userDao->create([
            'full_name' => $fullName,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user'
        ]);

        $user = $this->getSafeUser((int) $userId);

        $this->logAuthEvent('user_registered', $user);

        return $this->createToken($user);
    }

    public function login(array $data): array
    {
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        $user = $this->userDao->getByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            throw new RuntimeException('Invalid email or password.');
        }

        $safeUser = $this->getSafeUser((int) $user['id']);

        $this->logAuthEvent('user_login', $safeUser);

        return $this->createToken($safeUser);
    }

    private function logAuthEvent(string $event, array $user): void
    {
        try {
            $logger = Flight::get('logging_middleware');

            if ($logger instanceof LoggingMiddleware) {
                $logger->logInfo($event, [
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]);
            }
        } catch (Throwable $e) {
            error_log('Authentication event logging failed.');
        }
    }

    public function verifyToken(string $token): array
    {
        $decoded = JWT::decode(
            $token,
            new Key($this->secret, 'HS256')
        );

        if (
            $decoded->iss !== $this->issuer ||
            $decoded->exp < time()
        ) {
            throw new RuntimeException('Invalid or expired token.');
        }

        return [
            'id' => (int) $decoded->sub,
            'email' => $decoded->email,
            'role' => $decoded->role
        ];
    }

    private function createToken(array $user): array
    {
        $now = time();

        $payload = [
            'iss' => $this->issuer,
            'iat' => $now,
            'exp' => $now + $this->expiration,
            'sub' => (string) $user['id'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        return [
            'token' => JWT::encode($payload, $this->secret, 'HS256'),
            'user' => $user
        ];
    }

    private function getSafeUser(int $id): array
    {
        $user = $this->userDao->getById($id);

        if (!$user) {
            throw new RuntimeException('User not found.');
        }

        unset($user['password']);

        return $user;
    }
}
