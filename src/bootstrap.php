<?php
/** Bootstrap: autoload + load config + factory. Tanpa framework (PHP native). */
declare(strict_types=1);

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/' . $rel . '.php';
    if (is_file($file)) require $file;
});

$ROOT = dirname(__DIR__);

$config    = require $ROOT . '/config/app.php';
$whitelist = require $ROOT . '/config/whitelist.php';

$connFile = $ROOT . '/config/connection.local.php';
$conn = is_file($connFile) ? require $connFile : (require $ROOT . '/config/connection.example.php');

/** Factory datasource sesuai config (mock = 4A, mysqli = 4B). */
function dbx_datasource(array $config, array $whitelist, array $conn): App\Datasource\DataSource
{
    if (($config['datasource'] ?? 'mock') === 'mysqli') {
        return new App\Datasource\MysqliReadOnlyDataSource(
            $conn['reader'], $whitelist, (int)($config['limits']['query_timeout_seconds'] ?? 5)
        );
    }
    $schema = require dirname(__DIR__) . '/data/dummy/schema.php';
    return new App\Datasource\MockDataSource($schema, $whitelist);
}

return [$config, $whitelist, $conn, $ROOT];
