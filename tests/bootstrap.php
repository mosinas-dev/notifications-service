<?php

declare(strict_types=1);


require __DIR__.'/../vendor/autoload.php';

/**
 * Принудительное тестовое окружение.
 *
 * Контейнер экспортирует DB_DATABASE / RABBITMQ_VHOST и т.п. как РЕАЛЬНЫЕ
 * переменные окружения — они попадают в $_SERVER. Laravel env() читает
 * $_SERVER/$_ENV, но НЕ putenv(), а PHPUnit `<env force="true">` для уже
 * существующих в окружении переменных надёжно перебивает только putenv/$_ENV,
 * оставляя $_SERVER контейнерным. Итог: без этого блока тесты подключаются к
 * РАБОЧЕЙ БД `notifications` и vhost `/` вместо тестовых.
 *
 * Здесь, до загрузки Laravel, мы выставляем тестовые значения сразу в три
 * хранилища ($_SERVER, $_ENV, putenv). Laravel-Dotenv иммутабелен и не
 * перезапишет уже заданные переменные → приложение гарантированно увидит
 * тестовую инфраструктуру.
 *
 * Это единственная точка правды для тестовой инфры: имена БД и vhost выводятся
 * из рабочих (суффикс `_testing` / vhost `testing`), поэтому переименование
 * рабочей БД не ломает тесты. Дублировать эти переменные в phpunit.xml не нужно.
 */
$workingDatabase = getenv('DB_DATABASE') ?: 'notifications';

$forcedEnv = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'pgsql',
    'DB_DATABASE' => $workingDatabase.'_testing',
    'REDIS_DB' => '15',
    'RABBITMQ_VHOST' => 'testing',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
];

foreach ($forcedEnv as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

/**
 * Тестовая БД
 */

$host = getenv('DB_HOST') ?: 'postgres';
$port = getenv('DB_PORT') ?: '5432';
$user = getenv('DB_USERNAME') ?: 'notify';
$password = getenv('DB_PASSWORD') ?: 'secret';
$database = getenv('DB_DATABASE') ?: 'notifications_testing';

try {
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname=postgres",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );

    $exists = $pdo
        ->query('SELECT 1 FROM pg_database WHERE datname = '.$pdo->quote($database))
        ->fetchColumn();

    if ($exists === false) {
        $pdo->exec(sprintf('CREATE DATABASE "%s"', $database));
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[tests/bootstrap] cannot ensure test database: {$e->getMessage()}\n");
}

/**
 * Тестовый vhost RabbitMQ
 * Тесты declare/purge топологию — чтобы не трогать рабочий vhost "/"
 */
$rmqHost = getenv('RABBITMQ_HOST') ?: 'rabbitmq';
$rmqUser = getenv('RABBITMQ_USER') ?: 'guest';
$rmqPassword = getenv('RABBITMQ_PASSWORD') ?: 'guest';
$vhost = getenv('RABBITMQ_VHOST') ?: 'testing';

$rabbitmqApi = static function (string $method, string $path, ?array $body) use ($rmqHost, $rmqUser, $rmqPassword): void {
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => 'Authorization: Basic '.base64_encode("{$rmqUser}:{$rmqPassword}")."\r\n"
                .'Content-Type: application/json'."\r\n",
            'content' => $body !== null ? json_encode($body, JSON_THROW_ON_ERROR) : '',
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);

    @file_get_contents("http://{$rmqHost}:15672{$path}", false, $context);
};

try {
    $rabbitmqApi('PUT', '/api/vhosts/'.rawurlencode($vhost), null);
    $rabbitmqApi('PUT', '/api/permissions/'.rawurlencode($vhost).'/'.rawurlencode($rmqUser), [
        'configure' => '.*',
        'write' => '.*',
        'read' => '.*',
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, "[tests/bootstrap] cannot ensure test vhost: {$e->getMessage()}\n");
}
