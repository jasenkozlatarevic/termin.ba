<?php

// ==========================================
// CORS CONFIGURATION
// ==========================================

$allowedOrigins = [
    'http://localhost:8001',
    'http://127.0.0.1:5500',
    'http://localhost:5500'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Vary: Origin");
}

header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ==========================================
// LOAD DEPENDENCIES
// ==========================================

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/Database.php';

// ==========================================
// LOAD CONFIGURATION
// ==========================================

$appConfig = require __DIR__ . '/config/config.php';

// ==========================================
// LOAD SERVICES
// ==========================================

require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/VenueService.php';
require_once __DIR__ . '/services/GameService.php';
require_once __DIR__ . '/services/ReservationService.php';
require_once __DIR__ . '/services/GameParticipantService.php';
require_once __DIR__ . '/services/ReviewService.php';
require_once __DIR__ . '/services/WeatherService.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/middleware/LoggingMiddleware.php';

// ==========================================
// REGISTER SERVICES
// ==========================================

Flight::register('user_service', 'UserService');
Flight::register('venue_service', 'VenueService');
Flight::register('game_service', 'GameService');
Flight::register('reservation_service', 'ReservationService');
Flight::register('game_participant_service', 'GameParticipantService');
Flight::register('review_service', 'ReviewService');

Flight::register(
    'weather_service',
    'WeatherService',
    [$appConfig['weather']['api_key']]
);
Flight::register(
    'auth_service',
    'AuthService',
    [$appConfig]
);
// ==========================================
// HELPER FUNCTIONS
// ==========================================

// Read JSON request body
function getRequestData(): array
{
    $body = Flight::request()->getBody();
    $data = json_decode($body, true);

    if (!is_array($data)) {
        throw new InvalidArgumentException('Invalid JSON request body.');
    }

    return $data;
}


 // Handle API errors
function handleApiError(Throwable $e): void
{
    if ($e instanceof InvalidArgumentException) {
        $statusCode = 400;
    } elseif ($e instanceof RuntimeException) {
        $statusCode = 404;
    } else {
        $statusCode = 500;
    }

    $logDirectory = __DIR__ . '/logs';

    if (!is_dir($logDirectory)) {
        mkdir($logDirectory, 0775, true);
    }

    $user = Flight::get('user');

    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => Flight::request()->method,
        'route' => Flight::request()->url,
        'user_id' => $user['id'] ?? null,
        'role' => $user['role'] ?? 'guest',
        'status' => $statusCode,
        'message' => $statusCode === 500
            ? 'Internal server or database error.'
            : $e->getMessage()
    ];

    file_put_contents(
        $logDirectory . '/error.log',
        json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );

    Flight::json([
        'status' => 'error',
        'message' => $statusCode === 500
            ? 'Internal server error.'
            : $e->getMessage()
    ], $statusCode);
}

// ==========================================
// BASIC API ROUTES
// ==========================================

// GET /
Flight::route('GET /', function () {
    Flight::json([
        'status' => 'success',
        'message' => 'Termin.ba API is running!'
    ], 200);
});



// ==========================================
// AUTHENTICATION ROUTES
// ==========================================


// POST /auth/register
Flight::route('POST /auth/register', function () {
    $logDirectory = __DIR__ . '/logs';

    if (!is_dir($logDirectory)) {
        mkdir($logDirectory, 0775, true);
    }

    try {
        $data = getRequestData();

        $result = Flight::auth_service()->register($data);

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'POST',
            'route' => '/auth/register',
            'user_id' => $result['user']['id'] ?? null,
            'role' => $result['user']['role'] ?? 'user',
            'status' => 201,
            'message' => 'Registration successful.'
        ];

        file_put_contents(
            $logDirectory . '/info.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'success',
            'message' => 'Registration successful.',
            'data' => $result
        ], 201);

    } catch (InvalidArgumentException $e) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'POST',
            'route' => '/auth/register',
            'user_id' => null,
            'role' => 'guest',
            'status' => 400,
            'message' => $e->getMessage()
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 400);

    } catch (Throwable $e) {
        error_log('Registration error: ' . $e->getMessage());

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'POST',
            'route' => '/auth/register',
            'user_id' => null,
            'role' => 'guest',
            'status' => 500,
            'message' => 'Registration failed.'
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'error',
            'message' => 'Registration failed.'
        ], 500);
    }
});



// POST /auth/login
Flight::route('POST /auth/login', function () {
    try {
        $data = getRequestData();

        $result = Flight::auth_service()->login($data);

        Flight::json([
            'status' => 'success',
            'message' => 'Login successful.',
            'data' => $result
        ], 200);

    } catch (RuntimeException $e) {
        $logDirectory = __DIR__ . '/logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'POST',
            'route' => '/auth/login',
            'user_id' => null,
            'role' => 'guest',
            'status' => 401,
            'message' => 'Invalid email or password.'
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'error',
            'message' => 'Invalid email or password.'
        ], 401);

    } catch (Throwable $e) {
        error_log('Login error: ' . $e->getMessage());

        $logDirectory = __DIR__ . '/logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'POST',
            'route' => '/auth/login',
            'user_id' => null,
            'role' => 'guest',
            'status' => 500,
            'message' => 'Login failed.'
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'error',
            'message' => 'Login failed.'
        ], 500);
    }
});



// GET /test-db
Flight::route('GET /test-db', function () {
    try {
        Database::connect();

        Flight::json([
            'status' => 'success',
            'message' => 'Database connection successful!'
        ], 200);

    } catch (Throwable $e) {
        Flight::json([
            'status' => 'error',
            'message' => 'Database connection failed!'
        ], 500);
    }
});

// ==========================================
// WEATHER API ROUTE
// ==========================================


// GET /weather?city=Sarajevo
Flight::route('GET /weather', function () {
    $city = Flight::request()->query->city;
    $logDirectory = __DIR__ . '/logs';

    if (!is_dir($logDirectory)) {
        mkdir($logDirectory, 0775, true);
    }

    if (empty($city)) {
        Flight::json([
            'status' => 'error',
            'message' => 'City parameter is required.'
        ], 400);
        return;
    }

    try {
        $weather = Flight::weather_service()->getCurrentWeather($city);

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'GET',
            'route' => '/weather',
            'city' => $city,
            'status' => 200,
            'message' => 'External weather API call successful.'
        ];

        file_put_contents(
            $logDirectory . '/info.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Flight::json([
            'status' => 'success',
            'data' => $weather
        ], 200);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 400);

    } catch (Throwable $e) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => 'GET',
            'route' => '/weather',
            'city' => $city,
            'status' => 502,
            'message' => 'External weather API call failed.'
        ];

        file_put_contents(
            $logDirectory . '/error.log',
            json_encode($logData, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        error_log('Weather API error: ' . $e->getMessage());

        Flight::json([
            'status' => 'error',
            'message' => 'Weather service is currently unavailable.'
        ], 502);
    }
});


// ==========================================
// USERS CRUD ROUTES
// ==========================================

// GET /users
Flight::route('GET /users', function () {
    try {
        $users = Flight::user_service()->getAll();
        Flight::json($users, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// GET /users/@id
Flight::route('GET /users/@id', function ($id) {
    try {
        $user = Flight::user_service()->getById((int) $id);
        Flight::json($user, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
});

// POST /users
Flight::route('POST /users', function () {
    try {
        $data = getRequestData();
        $user = Flight::user_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'User created successfully.',
            'data' => $user
        ], 201);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// PUT /users/@id
Flight::route('PUT /users/@id', function ($id) {
    try {
        $data = getRequestData();
        $user = Flight::user_service()->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'User updated successfully.',
            'data' => $user
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// DELETE /users/@id
Flight::route('DELETE /users/@id', function ($id) {
    try {
        Flight::user_service()->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'User deleted successfully.'
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// ==========================================
// VENUES CRUD ROUTES
// ==========================================

// GET /venues
Flight::route('GET /venues', function () {
    try {
        $venues = Flight::venue_service()->getAll();
        Flight::json($venues, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /venues/location/@location
Flight::route('GET /venues/location/@location', function ($location) {
    try {
        $venues = Flight::venue_service()->getByLocation($location);
        Flight::json($venues, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /venues/@id
Flight::route('GET /venues/@id', function ($id) {
    try {
        $venue = Flight::venue_service()->getById((int) $id);
        Flight::json($venue, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// POST /venues
Flight::route('POST /venues', function () {
    try {
        $data = getRequestData();
        $venue = Flight::venue_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'Venue created successfully.',
            'data' => $venue
        ], 201);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// PUT /venues/@id
Flight::route('PUT /venues/@id', function ($id) {
    try {
        $data = getRequestData();
        $venue = Flight::venue_service()->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'Venue updated successfully.',
            'data' => $venue
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// DELETE /venues/@id
Flight::route('DELETE /venues/@id', function ($id) {
    try {
        Flight::venue_service()->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'Venue deleted successfully.'
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// ==========================================
// GAMES CRUD ROUTES
// ==========================================

// GET /games
Flight::route('GET /games', function () {
    try {
        $games = Flight::game_service()->getAll();
        Flight::json($games, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /games/venue/@venue_id
Flight::route('GET /games/venue/@venue_id', function ($venue_id) {
    try {
        $games = Flight::game_service()->getByVenueId((int) $venue_id);
        Flight::json($games, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /games/creator/@creator_id
Flight::route('GET /games/creator/@creator_id', function ($creator_id) {
    try {
        $games = Flight::game_service()->getByCreatorId((int) $creator_id);
        Flight::json($games, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /games/@id
Flight::route('GET /games/@id', function ($id) {
    try {
        $game = Flight::game_service()->getById((int) $id);
        Flight::json($game, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// POST /games
Flight::route('POST /games', function () {
    try {
        $data = getRequestData();
        $game = Flight::game_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'Game created successfully.',
            'data' => $game
        ], 201);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// PUT /games/@id
Flight::route('PUT /games/@id', function ($id) {
    try {
        $data = getRequestData();
        $game = Flight::game_service()->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'Game updated successfully.',
            'data' => $game
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// DELETE /games/@id
Flight::route('DELETE /games/@id', function ($id) {
    try {
        Flight::game_service()->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'Game deleted successfully.'
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

function requireReservationOwnerOrAdmin(array $reservation): void
{
    $user = Flight::get('user');

    if (!$user) {
        Flight::jsonHalt([
            'status' => 'error',
            'message' => 'Authentication required.'
        ], 401);
        return;
    }

    $isAdmin = $user['role'] === 'admin';
    $isOwner = (int) $user['id'] === (int) $reservation['user_id'];

    if (!$isAdmin && !$isOwner) {
        Flight::jsonHalt([
            'status' => 'error',
            'message' => 'You do not have permission to access this reservation.'
        ], 403);
        return;
    }
}

// ==========================================
// RESERVATIONS CRUD ROUTES
// ==========================================

// GET /reservations
Flight::route('GET /reservations', function () {
    try {
        $reservations = Flight::reservation_service()->getAll();
        Flight::json($reservations, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// GET /reservations/user/@user_id
Flight::route('GET /reservations/user/@user_id', function ($user_id) {
    try {
        $currentUser = Flight::get('user');
        $requestedUserId = (int) $user_id;

        if (
            $currentUser['role'] !== 'admin' &&
            (int) $currentUser['id'] !== $requestedUserId
        ) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You can only view your own reservations.'
            ]));
            return;
        }

        $reservations = Flight::reservation_service()->getByUserId($requestedUserId);
        Flight::json($reservations, 200);

    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /reservations/venue/@venue_id
Flight::route('GET /reservations/venue/@venue_id', function ($venue_id) {
    try {
        $reservations = Flight::reservation_service()->getByVenueId((int) $venue_id);
        Flight::json($reservations, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));

// GET /reservations/@id
Flight::route('GET /reservations/@id', function ($id) {
    try {
        $reservation = Flight::reservation_service()->getById((int) $id);

        requireReservationOwnerOrAdmin($reservation);

        Flight::json($reservation, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);
// POST /reservations
Flight::route('POST /reservations', function () {
    try {
        $data = getRequestData();
        $currentUser = Flight::get('user');

        // Force regular users to create reservations for themselves
        if ($currentUser['role'] !== 'admin') {
            $data['user_id'] = (int) $currentUser['id'];
        }

        $reservation = Flight::reservation_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'Reservation created successfully.',
            'data' => $reservation
        ], 201);

    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// PUT /reservations/@id
Flight::route('PUT /reservations/@id', function ($id) {
    try {
        $service = Flight::reservation_service();
        $currentUser = Flight::get('user');

        $existing = $service->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $existing['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to update this reservation.'
            ]));
            return;
        }

        $data = getRequestData();

        if (!$isAdmin) {
            unset($data['user_id']);
        }

        $reservation = $service->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'Reservation updated successfully.',
            'data' => $reservation
        ], 200);

    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// DELETE /reservations/@id
Flight::route('DELETE /reservations/@id', function ($id) {
    try {
        $service = Flight::reservation_service();
        $currentUser = Flight::get('user');

        $existing = $service->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $existing['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to delete this reservation.'
            ]));
            return;
        }

        $service->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'Reservation deleted successfully.'
        ], 200);

    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// ==========================================
// REVIEWS CRUD ROUTES
// ==========================================

// GET /reviews - authenticated users can view reviews
Flight::route('GET /reviews', function () {
    try {
        $reviews = Flight::review_service()->getAll();
        Flight::json($reviews, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /reviews/venue/@venue_id
Flight::route('GET /reviews/venue/@venue_id', function ($venue_id) {
    try {
        $reviews = Flight::review_service()->getByVenueId((int) $venue_id);
        Flight::json($reviews, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /reviews/user/@user_id
Flight::route('GET /reviews/user/@user_id', function ($user_id) {
    try {
        $currentUser = Flight::get('user');
        $requestedUserId = (int) $user_id;

        if (
            $currentUser['role'] !== 'admin' &&
            (int) $currentUser['id'] !== $requestedUserId
        ) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You can only view your own reviews.'
            ]));
            return;
        }

        $reviews = Flight::review_service()->getByUserId($requestedUserId);
        Flight::json($reviews, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// GET /reviews/@id
Flight::route('GET /reviews/@id', function ($id) {
    try {
        $currentUser = Flight::get('user');
        $review = Flight::review_service()->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $review['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to access this review.'
            ]));
            return;
        }

        Flight::json($review, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// POST /reviews
Flight::route('POST /reviews', function () {
    try {
        $data = getRequestData();
        $currentUser = Flight::get('user');

        if ($currentUser['role'] !== 'admin') {
            $data['user_id'] = (int) $currentUser['id'];
        }

        $review = Flight::review_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'Review created successfully.',
            'data' => $review
        ], 201);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// PUT /reviews/@id
Flight::route('PUT /reviews/@id', function ($id) {
    try {
        $service = Flight::review_service();
        $currentUser = Flight::get('user');
        $existing = $service->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $existing['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to update this review.'
            ]));
            return;
        }

        $data = getRequestData();

        if (!$isAdmin) {
            unset($data['user_id']);
        }

        $review = $service->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'Review updated successfully.',
            'data' => $review
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

// DELETE /reviews/@id
Flight::route('DELETE /reviews/@id', function ($id) {
    try {
        $service = Flight::review_service();
        $currentUser = Flight::get('user');
        $existing = $service->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $existing['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to delete this review.'
            ]));
            return;
        }

        $service->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'Review deleted successfully.'
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// ==========================================
// GAME PARTICIPANTS CRUD ROUTES
// ==========================================

// GET /game-participants
Flight::route('GET /game-participants', function () {
    try {
        $participants = Flight::game_participant_service()->getAll();
        Flight::json($participants, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// GET /game-participants/game/@game_id
Flight::route('GET /game-participants/game/@game_id', function ($game_id) {
    try {
        $participants = Flight::game_participant_service()
            ->getByGameId((int) $game_id);

        Flight::json($participants, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// GET /game-participants/user/@user_id
Flight::route('GET /game-participants/user/@user_id', function ($user_id) {
    try {
        $currentUser = Flight::get('user');
        $requestedUserId = (int) $user_id;

        if (
            $currentUser['role'] !== 'admin' &&
            (int) $currentUser['id'] !== $requestedUserId
        ) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You can only view your own participations.'
            ]));
            return;
        }

        $participants = Flight::game_participant_service()
            ->getByUserId($requestedUserId);

        Flight::json($participants, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// GET /game-participants/@id
Flight::route('GET /game-participants/@id', function ($id) {
    try {
        $currentUser = Flight::get('user');

        $participant = Flight::game_participant_service()
            ->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $participant['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to access this participation.'
            ]));
            return;
        }

        Flight::json($participant, 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// POST /game-participants
Flight::route('POST /game-participants', function () {
    try {
        $data = getRequestData();
        $currentUser = Flight::get('user');

        if ($currentUser['role'] !== 'admin') {
            $data['user_id'] = (int) $currentUser['id'];
        }

        $participant = Flight::game_participant_service()->create($data);

        Flight::json([
            'status' => 'success',
            'message' => 'User joined the game successfully.',
            'data' => $participant
        ], 201);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);


// PUT /game-participants/@id
Flight::route('PUT /game-participants/@id', function ($id) {
    try {
        $data = getRequestData();

        $participant = Flight::game_participant_service()
            ->update((int) $id, $data);

        Flight::json([
            'status' => 'success',
            'message' => 'Participation updated successfully.',
            'data' => $participant
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class)
  ->addMiddleware(new RoleMiddleware(['admin']));


// DELETE /game-participants/@id
Flight::route('DELETE /game-participants/@id', function ($id) {
    try {
        $currentUser = Flight::get('user');

        $service = Flight::game_participant_service();
        $participant = $service->getById((int) $id);

        $isAdmin = $currentUser['role'] === 'admin';
        $isOwner = (int) $currentUser['id'] === (int) $participant['user_id'];

        if (!$isAdmin && !$isOwner) {
            Flight::halt(403, json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to remove this participation.'
            ]));
            return;
        }

        $service->delete((int) $id);

        Flight::json([
            'status' => 'success',
            'message' => 'Participation deleted successfully.'
        ], 200);
    } catch (Throwable $e) {
        handleApiError($e);
    }
})->addMiddleware(AuthMiddleware::class);

$loggingMiddleware = new LoggingMiddleware();

Flight::set('logging_middleware', $loggingMiddleware);

Flight::before('start', function () use ($loggingMiddleware) {
    $loggingMiddleware->before([]);
});

Flight::after('start', function () use ($loggingMiddleware) {
    $loggingMiddleware->after([]);
});

Flight::map('error', function (Throwable $e) use ($loggingMiddleware) {
    $request = Flight::request();

    $loggingMiddleware->logError(
        'Unhandled application exception.',
        [
            'method' => $request->method,
            'route' => $request->url,
            'exception' => get_class($e)
        ]
    );

    Flight::json([
        'status' => 'error',
        'message' => 'Internal server error.'
    ], 500);

    Flight::response()->send();
});
// START FLIGHTPHP
// ==========================================

Flight::start();

