<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

class DbProfiler
{
    private static int $queryCount = 0;

    public static function increment(): void
    {
        self::$queryCount++;
    }

    public static function getCount(): int
    {
        return self::$queryCount;
    }
}

class TrackedPDOStatement extends PDOStatement
{
    protected function __construct() {}

    public function execute(?array $params = null): bool
    {
        DbProfiler::increment();
        return parent::execute($params);
    }
}

class TrackedPDO extends PDO
{
    public function __construct(string $dsn, string $username, string $password, array $options = [])
    {
        $options[PDO::ATTR_STATEMENT_CLASS] = [TrackedPDOStatement::class];
        parent::__construct($dsn, $username, $password, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        DbProfiler::increment();
        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}

function getDbConnection(): TrackedPDO
{
    $dsn = "pgsql:host=127.0.0.1;port=5432;dbname=practicum4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    try {
        return new TrackedPDO($dsn, 'postgres', 'admin', $options);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error'   => 'Помилка підключення до бази даних'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}