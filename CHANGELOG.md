# Change Log

All notable changes to the "power-lite-pdo" library will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## v2.1.0

- Require PHP 8.1 or higher. PHP 8.0 can only use `laravel/serializable-closure` 1.x (a dependency of PHP-DI), which has a high-severity security advisory (GHSA-m597-c24f-qfh7) and which recent Composer versions refuse to install. v2.0.1 is the last version compatible with PHP 8.0
- Fix `src/bootstrap.php` failing to load the Composer autoloader from a clone of the repository: it now uses the library's own `vendor/autoload.php` when there is one, and falls back to the project's autoloader when the library is installed with Composer
- Remove the invalid `files\` PSR-4 entry from `composer.json`: it had no effect, and `src/bootstrap.php` must still be included explicitly to get the container
- Fix the host and port being ignored by the Firebird driver: pdo_firebird has no `host` and `port` DSN keys, so they are now written in `dbname` (`host:path` or `host/port:path`). A `dbname` that already contains a host (`localhost:C:/x.fdb`, `inet://...`) is left unchanged. If you use Firebird with a `dbname` without a host, check that your host and port settings (`DB_HOST`, `DB_PORT`) are right, since they are now used

## v2.0.1

- Leave the development files out of the Composer package (`doc/`, `examples/`, `tests/`, the sample database, `composer.lock` and the tooling configuration): a Composer install now contains only `src/`, `composer.json`, `README.md`, `LICENSE` and `CHANGELOG.md`

## v2.0.0

- Fix "Deprecated" notices with PHP 8.4 and 8.5, caused by implicitly nullable parameters in php-di 6.4: PowerLite PDO now requires `php-di/php-di` ^7.0. **Breaking change:** PHP 7.4 is no longer supported, the minimum version is now PHP 8.0
- Upgrade the dev tools to PHPStan ^2.1 and Rector ^2.0 (PHPStan 1.x crashes on PHP 8.5), and fix the resulting static-analysis findings without changing the public behavior (redundant checks removed, non-scalar page querystring ignored, `Db` declared with a consistent constructor, DSN parameters typed `array<string, string|int>` in `Db::create()` and the drivers, `Db::convertToSimpleArray()` skips rows that are not arrays and casts non-`int|string` key values to string, `getHTML()` no longer throws a `TypeError` with integer column keys such as `PDO::FETCH_NUM`, `Where::set()` throws an `InvalidArgumentException` for a keyless condition that is not a string, and the debug interpolation of array placeholders ignores non-scalar items)
- Fix `numRows()` returning the row count as a string (e.g. `"23"`) with drivers that return numbers as strings (pdo_mysql before PHP 8.1, oci, firebird): it now always returns an `int`, or `false` on failure, as documented
- Fix `getMaximumValue()` returning an integer field as a string (e.g. `"356"`) with drivers that return numbers as strings (pdo_mysql before PHP 8.1, oci, firebird): an integer value is now always returned as an `int`; other values (dates, decimals, text, integers beyond `PHP_INT_MAX`) are still returned as the driver gives them
- Fix `getMaximumValue()` on PostgreSQL, Oracle and Firebird: it now runs `SELECT MAX()` instead of `ORDER BY ... DESC LIMIT 1`, so NULL values (sorted first in descending order on PostgreSQL and Oracle) are ignored, and it reads the value by position, so upper-case column names (Oracle, Firebird) no longer return `null` with an "Undefined property" warning. It returns `false` for a column with NULL values only, and accepts qualified field names such as `table.field`

## v1.4.1

- Fix `Pagination::pagine()` with `rewriteLinks` enabled and a URL containing a querystring: the page number was appended after the querystring (`/admin/actor?zz=1/p2`), so it became part of the last parameter value and crawlers following these links generated endless URLs. The querystring now stays at the end of the rewritten links (`/admin/actor/p2?zz=1`), after the `rewriteExtension` if any
- Security: fix an XSS vulnerability in `Pagination::pagine()`: the URL was inserted into the `href` attributes without escaping, so a URL containing a quote (e.g. from `$_SERVER['REQUEST_URI']`) could inject HTML. The URL is now HTML-escaped, querystring included; already escaped URLs are not double-encoded. With `rewriteLinks` enabled, `&` is now output as `&amp;` in the links
- Fix `Pagination` with an out of range page number: a negative, zero or non-numeric page in the querystring, or an out of range value given to `setCurrentPage()`, made `select()` throw a `PaginationException`. The page is now kept between 1 and the number of pages, and `getCurrentPage()` returns the bounded value
- Fix `Pagination::select()` when no record matches: it threw a `PaginationException` instead of returning an empty result. **Behavior change:** `getTotalRecordsCount()`, `getNumberOfPages()` and `getCurrentNumberOfRecords()` now return 0, and `pagine()` returns an empty string
- Fix `Pagination::pagine()` with `rewriteLinks` enabled removing parts of the URL that are not pagination: the dot of `rewriteExtension` matched any character (`/guide-html` became `/guide` with `.html`), and the extension and the page number were removed anywhere in the URL. They are now only removed from the end of the path (the page number is still removed from the end of the querystring, to repair URLs generated by former versions). `rewriteTransition` and `querystring` are now escaped in the regular expressions
- Fix `Pagination::pagine()` with `rewriteLinks` disabled: on page 2, the list item of the "previous" link was closed with `</td>` instead of `</li>`, producing invalid HTML
- Fix `Pagination::pagine()` with `rewriteLinks` disabled and a URL starting with `?` (e.g. `?a=1`): the page number was appended with a second `?` (`?a=1?p=2`) instead of `&amp;` (`?a=1&amp;p=2`)
- Fix `Pagination` with a number of records per page lower than 1: `setRecordsPerPage(0)` (or `0` given to the constructor) made `select()` throw a `DivisionByZeroError`, and a negative value produced an invalid `LIMIT` clause. Values lower than 1 are now raised to 1
- Fix `Pagination::pagine()` with a URL containing a fragment (`/a#top`): the page number and the querystring were added after the `#`, so they were lost by browsers and servers. The fragment now stays at the end of every link (`/a/p2#top`, `/a?p=2#top`), with or without `rewriteLinks`, and is HTML-escaped
- Fix `Pagination::getNumberOfPages()` and `getCurrentNumberOfRecords()` called before `select()`: they threw an `Error` (typed property accessed before initialization). They now return 0
- Tests: make `DbTest`, `QueryBuilderTest` and `BootstrapTest` independent from the state of the local database and from the install location (the `getHTML()` tests expected escaped markup, `getTables()` expected exactly the sample tables, the UPDATE and DELETE tests depended on data changed by former runs, `bootstrap.php` is skipped outside a Composer install). No change in the library code
- Security: update the development dependency `phpunit/phpunit` from 10.5.12 to 10.5.67 in `composer.lock` (CVE-2026-24765). Production dependencies are unchanged, so projects requiring this library are not affected

## v1.4.0

- Add case-insensitive search: the `ILIKE` and `NOT ILIKE` operators are now supported in WHERE conditions and translated per driver. PostgreSQL uses its native `ILIKE` operator; Firebird and Oracle get `UPPER(field) LIKE UPPER(value)` (the search value is uppercased automatically for string values); MySQL and other drivers fall back to `LIKE` (case-insensitive with the default `_ci` collations). Usage: `$where['first_name ILIKE'] = '%pen%';` — works everywhere PHP CRUD Generator supports a database driver, no schema or query rewrite needed
- `QueryBuilder` now shares the connected driver name with its `Where` builder (new `Where::setDriver()`), so operator translation follows the actual connection whatever the DI wiring (`Db::class`, `QueryBuilder::class`, `Pagination::class` factories or `Db::create()`)

## v1.3.6

- Fix php-cgi.exe crash (0xc0000005 in KERNELBASE.dll on Windows) at request shutdown with PDO_OCI: a statement holding an open OCI cursor (partial fetch, rows pending) that was freed during shutdown could trigger an access violation depending on the object destruction order in the host application. `Result::fetch()` now closes the cursor deterministically when EOF is reached, and a `Result::__destruct()` closes any remaining open cursor as a safety net

## v1.3.5

- Fix `QueryBuilder::numRows()` regression introduced in v1.3.4: the ORDER BY clause was stripped from the assembled COUNT query AFTER building it, which truncated the derived-table form (`... FROM (SELECT DISTINCT f1, f2 FROM joins) alias` lost its closing parenthesis and alias when the data query had an ORDER BY). The ORDER BY is now stripped from the captured FROM part BEFORE assembling the COUNT query, for every branch (SELECT, RAW, fallback)

## v1.3.4

- Fix `QueryBuilder::numRows()` for `SELECT DISTINCT` on multiple fields: `COUNT(DISTINCT f1, f2, ...)` is valid in MySQL only — PostgreSQL, Oracle and Firebird reject it (SQLSTATE 42883 on PostgreSQL). The portable form counts the rows of a `SELECT DISTINCT` derived table, which also matches the actual data query semantics (rows containing NULLs are now counted as returned by the data query, while MySQL's multi-field `COUNT(DISTINCT ...)` silently skipped them). Single-field `DISTINCT` keeps using `COUNT(DISTINCT f1)`, valid in every driver. The derived-table alias omits the `AS` keyword, unsupported for table aliases in Oracle and Firebird
- Update stale `version` field in composer.json to match the released tags (1.3.4)

## v1.3.0

- Add `Db::create(array $dsn, string $username = '', string $password = '', ?string $driver = null): static` static factory: assembles the driver, connects and wires a QueryBuilder in a single call for arbitrary credentials (installers, connection testers, multi-database applications). Defaults to the PDO_DRIVER constant, or 'mysql'
- Guard every define() in connection.php with `if (!defined())` so the file stays silent when the host application has already declared the constants (own connection file loaded first)
- Fix `$_SERVER['REMOTE_ADDR']` undefined index warning in connection.php when running from CLI (null-safe fallback)

## v1.0.0

- Initial release

## v1.1.0

- Fix exception message in Mysql.php
- solve php 7.4 typing issues
- Update PowerLite PDO autoload path in bootstrap.php
- Update phpDocumentor documentation

## v1.1.1

- fix php 7.4 typing issue
- Add CHANGELOG.md

## v1.2.0

- Fix numRows(): COUNT(f1, f2, ...) was invalid SQL in every driver (SQLSTATE 42000) - row counting now uses COUNT(*) for non-DISTINCT SELECTs (COUNT(DISTINCT f1, f2) preserved for DISTINCT)
- Fix Where::set(): plain array_filter() dropped falsy values (0, '0') from WHERE clauses, silently removing conditions and emitting an orphan " WHERE " (SQL syntax error) when all entries were falsy - only '' and null are dropped now
- Fix CHANGELOG.md header (wrong project name)
