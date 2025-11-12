 <?php
/**
 * App bootstrap: environment, config load, logger, PDO, Plates views, session config.
 * Returns $app (lightweight container array).
 */

use Dotenv\Dotenv;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use League\Plates\Engine as ViewEngine;

// Base constants ensured by index.php
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/vendor/autoload.php';

// 1) Load .env
$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad(); // .env missing ho to crash nahi, example values use kar sakte

// 2) Timezone
date_default_timezone_set($_ENV['TIMEZONE'] ?? 'Asia/Kolkata');

// 3) Load configs (simple PHP arrays)
$config = [
    'app' => [
        'name'   => $_ENV['APP_NAME']   ?? 'Ecommerce',
        'env'    => $_ENV['APP_ENV']    ?? 'local',
        'debug'  => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'url'    => $_ENV['APP_URL']    ?? 'http://localhost',
    ],
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int)($_ENV['DB_PORT'] ?? 3306),
        'name' => $_ENV['DB_DATABASE'] ?? 'ecommerce',
        'user' => $_ENV['DB_USERNAME'] ?? 'root',
        'pass' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => $_ENV['SESSION_NAME'] ?? 'ECOMSESSID',
        'lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 120),
        'secure'   => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN),
    ],
    'log' => [
        'channel' => $_ENV['LOG_CHANNEL'] ?? 'single',
        'level'   => $_ENV['LOG_LEVEL']   ?? 'info',
        'path'    => BASE_PATH . '/storage/logs/app.log'
    ],
];

// 4) Logger (Monolog)
$logger = new Logger($config['app']['name']);
$level  = Level::fromName(strtoupper($config['log']['level']));
$handler = new StreamHandler($config['log']['path'], $level, true, 0640);
$logger->pushHandler($handler);

// 5) PDO (strict modes)
$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $config['db']['host'], $config['db']['port'], $config['db']['name'], $config['db']['charset']
);

try {
    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Early fail: dev me message, prod me generic
    if ($config['app']['debug']) {
        die('DB connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
    die('Service unavailable');
}

// 6) View engine (Plates)
$views = new ViewEngine(BASE_PATH . '/resources/views');

// 7) Secure session settings (cookie flags)
if (session_status() === PHP_SESSION_NONE) {
    session_name($config['session']['name']);
    session_set_cookie_params([
        'lifetime' => $config['session']['lifetime'] * 60,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $config['session']['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 8) Tiny container
$app = [
    'config' => $config,
    'logger' => $logger,
    'db'     => $pdo,
    'views'  => $views,
];
$cacheConf = $config['cache'] ?? ['path'=>BASE_PATH.'/storage/cache','ttl'=>300];
$cache = new \App\Services\Cache($cacheConf['path'], $cacheConf['ttl']);

$app = [
    'config' => $config,
    'logger' => $logger,
    'db'     => $pdo,
    'views'  => $views,
    'cache'  => $cache,
];


// 9) Helper closure for quick access (optional)
if (!function_exists('app')) {
    function app(?string $key = null) {
        /** @var array $GLOBALS */
        $container = $GLOBALS['app'] ?? null;
        if ($key === null) return $container;
        return $container[$key] ?? null;
    }
}

return $app;

