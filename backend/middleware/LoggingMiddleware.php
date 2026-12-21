<?php

class LoggingMiddleware
{
    private string $infoLog;
    private string $errorLog;

    public function __construct()
    {
        $logDirectory = __DIR__ . '/../logs';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $this->infoLog = $logDirectory . '/info.log';
        $this->errorLog = $logDirectory . '/error.log';
    }

    public function before(array $params): void
    {
        $request = Flight::request();

        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $request->method,
            'route' => $request->url
        ];

        Flight::set('logging_data', $logData);
    }

    public function after(array $params): void
{
    $logData = Flight::get('logging_data') ?? [];

    $user = Flight::get('user');

    $logData['user_id'] = $user['id'] ?? null;
    $logData['role'] = $user['role'] ?? 'guest';

    $logData['status'] = Flight::response()->status();

    $this->writeLog($this->infoLog, $logData);
}

    public function logInfo(string $event, array $data = []): void
    {
        $logData = array_merge([
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event
        ], $data);

        $this->writeLog($this->infoLog, $logData);
    }
    public function logError(string $message, array $data = []): void
    {
        $user = Flight::get('user');
        $logData = array_merge([
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $user['id'] ?? null,
            'role' => $user['role'] ?? 'guest',
            'message' => $message
        ], $data);

        $this->writeLog($this->errorLog, $logData);
    }
    
    private function writeLog(string $file, array $data): void
    {
        file_put_contents(
            $file,
            json_encode($data, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
