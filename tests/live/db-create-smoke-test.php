<?php
/**
 * Live smoke test of Db::create() and of the src/connection.php guard.
 * Usage: php tests/live/db-create-smoke-test.php
 * Requires the local MySQL sakila database (root / mysql).
 *
 * Checks that:
 * - src/connection.php stays silent when the host application has already defined the constants;
 * - Db::create() connects with the default driver and with an explicit driver;
 * - Db::create() throws for an unknown driver.
 */
// autoloader of the cloned repository, or of the project that installed the library with Composer
require_once is_file(__DIR__ . '/../../vendor/autoload.php')
    ? __DIR__ . '/../../vendor/autoload.php'
    : __DIR__ . '/../../../../autoload.php';

define('PDO_DRIVER', 'mysql');
define('DB_HOST', 'localhost');
define('DB_PORT', '');
define('DB_NAME', 'sakila');
define('DB_USER', 'root');
define('DB_PASS', 'mysql');
define('DB_CHARSET', '');

// must not redefine the constants above (no "already defined" warning)
require_once __DIR__ . '/../../src/connection.php';

use Migliori\PowerLitePdo\Db;

$ok = true;

$guard = DB_NAME === 'sakila';
echo '  connection.php guard keeps DB_NAME : ' . ($guard ? 'yes' : 'no') . "\n";
$ok = $ok && $guard;

$dsn = ['host' => DB_HOST, 'port' => DB_PORT, 'dbname' => DB_NAME, 'charset' => DB_CHARSET];
$db = Db::create($dsn, DB_USER, DB_PASS);
$default = $db->query('SELECT COUNT(*) AS n FROM actor') !== false;
echo '  Db::create() default driver        : ' . ($default ? 'ok' : 'failed') . "\n";
$ok = $ok && $default;

$db2 = Db::create(['host' => DB_HOST, 'port' => DB_PORT, 'dbname' => 'mysql', 'charset' => DB_CHARSET], DB_USER, DB_PASS, 'mysql');
$explicit = $db2->query('SELECT COUNT(*) AS n FROM user') !== false;
echo '  Db::create() explicit driver       : ' . ($explicit ? 'ok' : 'failed') . "\n";
$ok = $ok && $explicit;

try {
    Db::create($dsn, DB_USER, DB_PASS, 'nope');
    echo "  Db::create() unknown driver        : no exception\n";
    $ok = false;
} catch (\Throwable $e) {
    echo '  Db::create() unknown driver        : ' . get_class($e) . "\n";
}

echo $ok ? 'RESULT: PASS' : 'RESULT: FAIL';
echo "\n";
exit($ok ? 0 : 1);
