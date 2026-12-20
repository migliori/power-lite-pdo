<?php

/**
 * Standalone test: QueryBuilder::numRows() with DISTINCT on multiple fields.
 *
 * Reproduces the exact failure seen on the PHPCG admin edit page:
 * SELECT COUNT(DISTINCT store.store_id, address.address, address.postal_code) AS "row_count"
 * fails on PostgreSQL (SQLSTATE 42883: no function matches count(integer, ...)).
 *
 * The fixed version must generate a portable query:
 * SELECT COUNT(*) AS "row_count" FROM (SELECT DISTINCT f1, f2, f3 FROM ...) power_lite_pdo_numrows
 *
 * Usage: php tests/live/numrows-distinct-test.php <mysql|pgsql>
 */

declare(strict_types=1);

$driver = $argv[1] ?? 'pgsql';

if ($driver === 'pgsql') {
    // sakila_pgsql database, PostgreSQL 16.4 on port 5433 (local MAMP setup)
    $dsn = [
        'driver' => 'pgsql',
        'host' => 'localhost',
        'dbname' => 'sakila_pgsql',
        'port' => '5433',
        'user' => 'postgres',
        'password' => getenv('PGPASS') ?: '',
    ];
} else {
    // sampledatabase (MySQL), same as the PHPUnit suite
    $dsn = [
        'driver' => 'mysql',
        'host' => 'localhost',
        'dbname' => 'sampledatabase',
        'port' => '3306',
        'user' => 'root',
        'password' => getenv('MYSQLPASS') ?: 'mysql',
    ];
}

// autoloader of the cloned repository, or of the project that installed the library with Composer
require_once is_file(__DIR__ . '/../../vendor/autoload.php')
    ? __DIR__ . '/../../vendor/autoload.php'
    : __DIR__ . '/../../../../autoload.php';

use Migliori\PowerLitePdo\Db;
use Migliori\PowerLitePdo\Query\QueryBuilder;

$db = Db::create($dsn, $dsn['user'], $dsn['password'], $dsn['driver']);

// Mirror the failing PHPCG query: pagination count over joined tables
// with DISTINCT on multiple fields (customers joined to their orders).
$driverName = $dsn['driver'];

if ($driverName === 'pgsql') {
    // sakila_pgsql schema
    $from = 'customer '
        . 'INNER JOIN address ON customer.address_id = address.address_id '
        . 'INNER JOIN store ON customer.store_id = store.store_id';
    $fields = ['customer.customer_id', 'customer.first_name', 'customer.email', 'address.address', 'store.store_id'];
} else {
    // sampledatabase schema: orders.customers_id -> customers.id
    $from = 'customers INNER JOIN orders ON customers.id = orders.customers_id';
    $fields = ['customers.id', 'customers.first_name', 'customers.email', 'orders.order_date', 'orders.status'];
}

echo "Driver: {$driver}\n";

// 1) Data query with selectDistinct on multiple fields
$db->select($from, $fields, null, ['selectDistinct' => true]);

// 2) numRows() must build a portable COUNT query
$count = $db->numRows();

echo "numRows() with DISTINCT multi-fields: ";
var_dump($count);

// 3) Sanity check against a plain COUNT reference over a DISTINCT derived table
$pdo = $db->getPdo();
$fieldList = implode(', ', $fields);
$ref = $pdo->query("SELECT COUNT(*) FROM (SELECT DISTINCT {$fieldList} FROM {$from}) t")->fetchColumn();
echo "Reference direct count: $ref\n";

// 4) Single-field DISTINCT must still use COUNT(DISTINCT f)
$db->select($from, [$fields[0]], null, ['selectDistinct' => true]);
$countSingle = $db->numRows();
echo "numRows() with DISTINCT single-field: ";
var_dump($countSingle);

// 5) No DISTINCT => COUNT(*)
$db->select($from, $fields, null, []);
$countAll = $db->numRows();
echo "numRows() without DISTINCT: ";
var_dump($countAll);

// 6) DISTINCT multi-fields + ORDER BY (the real PHPCG admin list scenario):
// the ORDER BY must be stripped from the FROM part WITHOUT truncating the
// derived-table wrapper (regression test for the v1.3.4 first patch).
$orderByField = $fields[count($fields) - 1];
$db->select($from, $fields, null, ['selectDistinct' => true, 'orderBy' => $orderByField . ' ASC']);
$countOrdered = $db->numRows();
echo "numRows() with DISTINCT multi-fields + orderBy: ";
var_dump($countOrdered);

$ok = $count === (int) $ref && $countSingle > 0 && $countAll >= $count && $countOrdered === $count;

echo $ok ? "TEST PASSED\n" : "TEST FAILED\n";
exit($ok ? 0 : 1);
