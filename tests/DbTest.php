<?php

use DI\ContainerBuilder;
use Migliori\PowerLitePdo\Db;
use Migliori\PowerLitePdo\Exception\DbException;
use Migliori\PowerLitePdo\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;

class DbTest extends TestCase
{
    protected Db $db;

    protected function setUp(): void
    {
        // use src\bootstrap.php to create a container and load definitions
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(__DIR__ . '/../src/config.php');
        $container = $containerBuilder->build();

        $this->db = $container->get(Db::class);
    }

    public function testConnection()
    {
        $this->assertInstanceOf(\PDO::class, $this->db->getPdo());
    }

    public function testGetPdoReturnsPdoObject()
    {
        $pdo = $this->db->getPdo();

        $this->assertInstanceOf(\PDO::class, $pdo);
    }

    public function testGetQueryBuilderReturnsInstanceOfQueryBuilder()
    {
        $expectedResult = QueryBuilder::class;

        $actualResult = $this->db->getQueryBuilder();

        $this->assertInstanceOf($expectedResult, $actualResult);
    }

    public function testQueryExecutesQueryAndReturnsResult()
    {
        $sql = "SELECT * FROM customers WHERE country = 'Indonesia'";
        $result = true; // Replace with your expected result

        $actualResult = $this->db->query($sql);

        $this->assertEquals($result, $actualResult);
    }

    public function testQueryExecutesQueryWithPlaceholdersAndReturnsResult()
    {
        $sql = "SELECT id, first_name, last_name FROM customers WHERE country = :country";
        $placeholders = ['country' => 'Indonesia'];

        $actualResult = $this->db->query($sql, $placeholders);

        $this->assertTrue($actualResult);
    }

    public function testQueryExecutesQueryWithDebugModeAndReturnsResult()
    {
        $sql = "SELECT * FROM customers WHERE country = 'Indonesia'";

        $actualResult = $this->db->debugOnce('on')->query($sql);

        $this->assertTrue($actualResult);
    }

    public function testQueryRowExecutesQueryAndReturnsOneRow()
    {
        $sql = "SELECT * FROM customers WHERE country = 'Indonesia'";

        $actualResult = $this->db->queryRow($sql);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
    }

    public function testQueryRowExecutesQueryWithPlaceholdersAndReturnsOneRow()
    {
        $sql = "SELECT * FROM customers WHERE country = :country";
        $placeholders = ['country' => 'Indonesia'];

        $actualResult = $this->db->queryRow($sql, $placeholders);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
    }

    public function testQueryRowExecutesQueryWithDebugModeAndReturnsOneRow()
    {
        $sql = "SELECT * FROM customers WHERE country = 'Indonesia'";

        $actualResult = $this->db->debugOnce('on')->queryRow($sql);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
    }

    public function testQueryValueExecutesQueryAndReturnsSingleValue()
    {
        $sql = "SELECT COUNT(*) FROM customers WHERE country = 'Indonesia'";

        $actualResult = $this->db->queryValue($sql);

        $this->assertIsInt($actualResult);
        $this->assertNotNull($actualResult);
    }

    public function testQueryValueExecutesQueryWithPlaceholdersAndReturnsSingleValue()
    {
        $sql = "SELECT COUNT(*) FROM customers WHERE country = :country";
        $placeholders = ['country' => 'Indonesia'];

        $actualResult = $this->db->queryValue($sql, $placeholders);

        $this->assertIsInt($actualResult);
        $this->assertNotNull($actualResult);
    }

    public function testQueryValueExecutesQueryWithDebugModeAndReturnsSingleValue()
    {
        $sql = "SELECT COUNT(*) FROM customers WHERE country = 'Indonesia'";

        $actualResult = $this->db->debugOnce('on')->queryValue($sql);

        $this->assertIsInt($actualResult);
        $this->assertNotNull($actualResult);
    }

    public function testSelectExecutesQueryAndReturnsResult()
    {
        $from = 'customers';
        $fields = ['id', 'first_name', 'last_name'];
        $where = ['country' => 'Indonesia'];
        $parameters = ['selectDistinct' => true, 'orderBy' => 'last_name ASC'];
        $debug = null;

        $actualResult = $this->db->select($from, $fields, $where, $parameters, $debug);

        $this->assertTrue($actualResult);
    }

    public function testSelectCountReturnsRecordCount()
    {
        $from = 'customers';
        $fields = ['*' => 'rowsCount'];
        $where = [];
        $parameters = [];
        $debug = null;

        $actualResult = $this->db->selectCount($from, $fields, $where, $parameters, $debug);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('rowsCount', $actualResult);
        $this->assertIsInt($actualResult->rowsCount);
        $this->assertNotNull($actualResult->rowsCount);
    }

    public function testSelectCountWithWhereAndParametersReturnsRecordCount()
    {
        $from = 'customers';
        $fields = ['*' => 'rowsCount'];
        $where = ['country' => 'Indonesia'];
        $parameters = ['selectDistinct' => true, 'orderBy' => 'last_name ASC'];
        $debug = null;

        $actualResult = $this->db->selectCount($from, $fields, $where, $parameters, $debug);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('rowsCount', $actualResult);
        $this->assertIsInt($actualResult->rowsCount);
        $this->assertNotNull($actualResult->rowsCount);
    }

    public function testSelectCountReturnsRecordCountWithArrayFields()
    {
        $from = 'customers';
        $fields = [
            'id' => 'idCount',
            'country' => 'countryCount'
        ];
        $where = [];
        $parameters = [];
        $debug = null;

        $actualResult = $this->db->selectCount($from, $fields, $where, $parameters, $debug);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('idCount', $actualResult);
        $this->assertObjectHasProperty('countryCount', $actualResult);
        $this->assertIsInt($actualResult->idCount);
        $this->assertNotNull($actualResult->idCount);
        $this->assertIsInt($actualResult->countryCount);
        $this->assertNotNull($actualResult->countryCount);
    }

    public function testSelectCountReturnsRecordCountWithStringFields()
    {
        $from = 'customers';
        $fields = 'id AS idCount, country AS countryCount';
        $where = [];
        $parameters = [];
        $debug = null;

        $actualResult = $this->db->selectCount($from, $fields, $where, $parameters, $debug);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('idCount', $actualResult);
        $this->assertObjectHasProperty('countryCount', $actualResult);
        $this->assertIsInt($actualResult->idCount);
        $this->assertNotNull($actualResult->idCount);
        $this->assertIsInt($actualResult->countryCount);
        $this->assertNotNull($actualResult->countryCount);
    }

    public function testSelectRowExecutesSelectQueryAndReturnsOneRow()
    {
        $from = 'customers';
        $fields = ['id', 'first_name', 'last_name'];
        $where = ['country' => 'Indonesia'];

        $actualResult = $this->db->selectRow($from, $fields, $where);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
        $this->assertObjectHasProperty('last_name', $actualResult);
        $this->assertIsInt($actualResult->id);
        $this->assertNotNull($actualResult->id);
    }

    public function testSelectRowExecutesSelectQueryWithDebugModeAndReturnsOneRow()
    {
        $from = 'customers';
        $fields = ['id', 'first_name', 'last_name'];
        $where = ['country' => 'Indonesia'];

        $actualResult = $this->db->debugOnce('on')->selectRow($from, $fields, $where);

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
        $this->assertObjectHasProperty('last_name', $actualResult);
        $this->assertIsInt($actualResult->id);
        $this->assertNotNull($actualResult->id);
    }

    public function testSelectValueReturnsValueWhenRecordExists()
    {
        $from = 'customers';
        $field = 'email';
        $where = ['country' => 'Indonesia'];
        $debug = null;

        $actualResult = $this->db->selectValue($from, $field, $where, $debug);

        $this->assertIsString($actualResult);
        $this->assertStringContainsString('@', $actualResult);
    }

    public function testSelectValueReturnsFalseWhenNoRecordExists()
    {
        $from = 'customers';
        $field = 'email';
        $where = ['country' => 'DummyCountry'];
        $debug = null;

        $actualResult = $this->db->selectValue($from, $field, $where, $debug);

        $this->assertFalse($actualResult);
    }

    public function testInsertExecutesInsertAndReturnsAffectedRows()
    {
        $table = 'customers';
        $values = ['first_name' => 'Cathy', 'last_name' => 'Baldwin', 'phone' => '05 24 54 21 52', 'email' => 'cathy.baldwin@gmail.com', 'address' => '2 baker street', 'city' => 'Cardiff', 'country' => 'Guatemala'];
        $debug = null;

        $actualResult = $this->db->insert($table, $values, $debug);

        $this->assertEquals(1, $actualResult);
    }

    public function testInsertThrowsExceptionWhenValuesArrayIsEmpty()
    {
        $this->expectException(DbException::class);

        $table = 'customers';
        $values = [];
        $debug = null;

        $this->db->insert($table, $values, $debug);
    }

    public function testUpdateExecutesUpdateAndReturnsAffectedRows()
    {
        $table = 'customers';
        $values = ['first_name' => 'Cathy', 'city' => 'Cardiff'];
        $where = ['id' => 3];
        $debug = null;

        $actualResult = $this->db->update($table, $values, $where, $debug);

        $this->assertEquals(1, $actualResult);
    }

    public function testUpdateThrowsExceptionWhenValuesArrayIsEmpty()
    {
        $this->expectException(DbException::class);

        $table = 'customers';
        $values = [];
        $where = ['id' => 1];
        $debug = null;

        $this->db->update($table, $values, $where, $debug);
    }

    public function testDeleteExecutesDeleteAndReturnsAffectedRows()
    {
        $table = 'payments';
        $where = ['customers_id' => 103, 'payment_date' => '2004-10-19'];
        $debug = null;

        $actualResult = $this->db->delete($table, $where, $debug);

        $this->assertIsInt($actualResult);
    }

    public function testConvertQueryToSimpleArrayWithKeyField()
    {
        $array = [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
            ['id' => 3, 'name' => 'Bob']
        ];
        $valueField = 'name';
        $keyField = 'id';
        $expectedResult = [
            1 => 'John',
            2 => 'Jane',
            3 => 'Bob'
        ];

        $actualResult = $this->db->convertToSimpleArray($array, $valueField, $keyField);

        $this->assertEquals($expectedResult, $actualResult);
    }

    public function testConvertToSimpleArrayWithoutKeyField()
    {
        $array = [
            ['name' => 'John'],
            ['name' => 'Jane'],
            ['name' => 'Bob']
        ];
        $valueField = 'name';
        $expectedResult = ['John', 'Jane', 'Bob'];

        $actualResult = $this->db->convertToSimpleArray($array, $valueField);

        $this->assertEquals($expectedResult, $actualResult);
    }

    public function testConvertToSimpleArrayWithEmptyArray()
    {
        $array = [];
        $valueField = 'name';
        $expectedResult = [];

        $actualResult = $this->db->convertToSimpleArray($array, $valueField);

        $this->assertEquals($expectedResult, $actualResult);
    }

    public function testGetColumnsReturnsColumnsData()
    {
        $table = 'customers';

        $actualResult = $this->db->getColumns($table);


        $this->assertIsArray($actualResult);
        $this->assertIsObject($actualResult[0]);
        $this->assertNotEmpty($actualResult[0]);
    }

    public function testGetTablesReturnsArrayOfTables()
    {
        $tables = ['customers', 'orders', 'payments', 'productlines', 'products'];

        $debug = null;
        $actualResult = $this->db->getTables($debug);

        // The local database may contain other tables than the sample ones
        $this->assertIsArray($actualResult);
        foreach ($tables as $table) {
            $this->assertContains($table, $actualResult);
        }
    }

    public function testTransactionBeginStartsTransactionSuccessfully()
    {
        $result = $this->db->transactionBegin();

        $this->assertTrue($result);
    }

    public function testTransactionCommitCommitsTransactionSuccessfully()
    {
        $this->db->transactionBegin();
        $actualResult = $this->db->transactionCommit();

        $this->assertTrue($actualResult);
    }

    public function testTransactionRollbackRollsBackTransactionSuccessfully()
    {
        $this->db->transactionBegin();
        $result = $this->db->transactionRollback();

        $this->assertTrue($result);
    }

    public function testTransactionRollbackThrowsExceptionOnError()
    {
        $this->expectException(\Exception::class);

        $this->db->transactionRollback();
    }

    public function testFetchReturnsNextRow()
    {
        $this->db->query('SELECT * FROM customers');
        $actualResult = $this->db->fetch();

        $this->assertIsObject($actualResult);
        $this->assertObjectHasProperty('id', $actualResult);
        $this->assertObjectHasProperty('first_name', $actualResult);
        $this->assertObjectHasProperty('last_name', $actualResult);
        $this->assertIsInt($actualResult->id);
        $this->assertNotNull($actualResult->id);
    }

    public function testFetchAllReturnsRowsAccordingToFetchParameters()
    {
        $fetchParameters = \PDO::FETCH_ASSOC;

        $this->db->query('SELECT * FROM customers');
        $actualResult = $this->db->fetchAll($fetchParameters);

        $this->assertIsArray($actualResult);
        $this->assertNotEmpty($actualResult);
        $this->assertIsArray($actualResult[0]);
        $this->assertArrayHasKey('id', $actualResult[0]);
        $this->assertArrayHasKey('first_name', $actualResult[0]);
        $this->assertArrayHasKey('last_name', $actualResult[0]);
    }

    public function testFetchAllReturnsRowsAccordingToDefaultFetchParameters()
    {
        $from = 'customers';
        $fields = ['id', 'first_name'];
        $parameters = [
            'limit'   => 3,
            'orderBy' => 'id ASC'
        ];

        $this->db->select($from, $fields, [], $parameters);
        $actualResult = $this->db->fetchAll();

        $this->assertIsArray($actualResult);
        $this->assertCount(3, $actualResult);
        $this->assertIsObject($actualResult[0]);
        $this->assertObjectHasProperty('id', $actualResult[0]);
        $this->assertObjectHasProperty('first_name', $actualResult[0]);
    }

    public function testGetHTMLReturnsTableWithRecords()
    {
        $from = 'customers';
        $fields = ['id', 'first_name'];
        $parameters = [
            'limit'   => 3,
            'orderBy' => 'id ASC'
        ];

        $this->db->select($from, $fields, [], $parameters);
        $records = $this->db->fetchAll();
        $actualResult = $this->db->getHTML($records);

        $this->assertStringContainsString('<table', $actualResult);
        $this->assertStringEndsWith('</table>', $actualResult);
    }

    public function testGetHTMLReturnsTableWithoutRowCount()
    {
        $from = 'customers';
        $fields = ['id', 'first_name'];
        $parameters = [
            'limit'   => 3,
            'orderBy' => 'id ASC'
        ];

        $this->db->select($from, $fields, [], $parameters);
        $records = $this->db->fetchAll();

        $actualResult = $this->db->getHTML($records, false);

        $this->assertStringStartsWith('<table', $actualResult);
        $this->assertStringEndsWith('</table>', $actualResult);
    }

    public function testGetHTMLReturnsTableWithCustomAttributes()
    {
        $records = [
            ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ];

        $actualResult = $this->db->getHTML($records, true, 'class=my-table, style=color:#222', 'class=my-header, style=font-weight:bold', 'class=my-cell, style=font-weight:normal');

        $this->assertStringContainsString('<table', $actualResult);
        $this->assertStringEndsWith('</table>', $actualResult);
    }

    public function testGetHTMLReturnsEmptyTableForEmptyRecords()
    {
        $records = [];
        $expectedResult = 'No records were returned.';

        $actualResult = $this->db->getHTML($records);

        $this->assertEquals($expectedResult, $actualResult);
    }

    public function testGetLastInsertIdReturnsLastInsertId()
    {
        $table = 'customers';
        $values = ['first_name' => 'Cathy', 'last_name' => 'Baldwin', 'phone' => '05 24 54 21 52', 'email' => 'cathy.baldwin@gmail.com', 'address' => '2 baker street', 'city' => 'Cardiff', 'country' => 'Guatemala'];
        $debug = null;
        $this->db->insert($table, $values, $debug);
        $actualLastInsertId = $this->db->getLastInsertId();

        $this->assertIsInt((int) $actualLastInsertId);
    }

    public function testGetMaximumValueReturnsMaxValueWhenValueExists()
    {
        $table = 'customers';
        $field = 'id';

        $actualResult = $this->db->getMaximumValue($table, $field);

        $this->assertIsInt($actualResult);
    }

    /**
     * Drivers that return numbers as strings (pdo_mysql before PHP 8.1, oci, firebird)
     * must still give an int for an integer field, and leave other values untouched.
     * PDO::ATTR_STRINGIFY_FETCHES reproduces that behavior on any PHP version.
     */
    public function testGetMaximumValueReturnsIntForIntegerFieldWhenTheDriverReturnsStrings()
    {
        $pdo = $this->db->getPdo();
        $pdo->setAttribute(\PDO::ATTR_STRINGIFY_FETCHES, true);

        try {
            $expectedId = (int) $pdo->query('SELECT MAX(id) FROM customers')->fetchColumn();
            $this->assertSame($expectedId, $this->db->getMaximumValue('customers', 'id'));

            // non-integer values keep the driver's string: date, decimal (no precision loss), text
            $this->assertSame($pdo->query('SELECT MAX(order_date) FROM orders')->fetchColumn(), $this->db->getMaximumValue('orders', 'order_date'));
            $this->assertSame($pdo->query('SELECT MAX(amount) FROM payments')->fetchColumn(), $this->db->getMaximumValue('payments', 'amount'));
            $this->assertSame($pdo->query('SELECT MAX(email) FROM customers')->fetchColumn(), $this->db->getMaximumValue('customers', 'email'));
        } finally {
            $pdo->setAttribute(\PDO::ATTR_STRINGIFY_FETCHES, false);
        }
    }

    /**
     * Firebird (PDO::CASE_UPPER set by the driver) and Oracle return upper-case column names:
     * the value must be found whatever the case of the field name given.
     */
    public function testGetMaximumValueReadsTheValueWhateverTheColumnCase()
    {
        $pdo = $this->db->getPdo();
        $pdo->setAttribute(\PDO::ATTR_CASE, \PDO::CASE_UPPER);

        try {
            $expected = (int) $pdo->query('SELECT MAX(id) FROM customers')->fetchColumn();
            $this->assertSame($expected, $this->db->getMaximumValue('customers', 'id'));
        } finally {
            $pdo->setAttribute(\PDO::ATTR_CASE, \PDO::CASE_NATURAL);
        }
    }

    /**
     * NULL values must be ignored (PostgreSQL and Oracle sort them first in descending order),
     * and false must be returned when there is no value at all.
     */
    public function testGetMaximumValueIgnoresNullValuesAndReturnsFalseWithoutValue()
    {
        $pdo = $this->db->getPdo();
        $pdo->exec('CREATE TEMPORARY TABLE plp_max_test (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, score INT NULL)');

        try {
            // empty table
            $this->assertFalse($this->db->getMaximumValue('plp_max_test', 'score'));

            // NULL values only
            $pdo->exec('INSERT INTO plp_max_test (score) VALUES (NULL), (NULL)');
            $this->assertFalse($this->db->getMaximumValue('plp_max_test', 'score'));

            // NULL values mixed with numbers
            $pdo->exec('INSERT INTO plp_max_test (score) VALUES (7), (NULL), (42), (-3)');
            $this->assertSame(42, $this->db->getMaximumValue('plp_max_test', 'score'));

            // qualified field name
            $this->assertSame(42, $this->db->getMaximumValue('plp_max_test', 'plp_max_test.score'));
        } finally {
            $pdo->exec('DROP TEMPORARY TABLE IF EXISTS plp_max_test');
        }
    }

    public function testNumRowsReturnsNumberOfRowsAffected()
    {
        $this->db->query('SELECT * FROM customers');
        $actualResult = $this->db->numRows();

        $this->assertIsInt($actualResult);
        $this->assertNotNull($actualResult);
    }

    /**
     * Drivers that return numbers as strings (pdo_mysql before PHP 8.1, oci, firebird)
     * must not leak a string through numRows(), documented as int|false.
     * PDO::ATTR_STRINGIFY_FETCHES reproduces that behavior on any PHP version.
     */
    public function testNumRowsReturnsIntWhenTheDriverReturnsStrings()
    {
        $pdo = $this->db->getPdo();
        $pdo->setAttribute(\PDO::ATTR_STRINGIFY_FETCHES, true);

        try {
            $expected = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();

            // SELECT COUNT(*) path
            $this->db->select('customers', '*');
            $this->assertSame($expected, $this->db->numRows());

            // SELECT COUNT(DISTINCT ...) path
            $this->db->select('customers', 'id', null, ['selectDistinct' => true]);
            $this->assertSame($expected, $this->db->numRows());

            // SELECT COUNT(*) FROM (SELECT DISTINCT ...) path
            $this->db->select('customers', 'id, email', null, ['selectDistinct' => true]);
            $this->assertSame($expected, $this->db->numRows());
        } finally {
            $pdo->setAttribute(\PDO::ATTR_STRINGIFY_FETCHES, false);
        }
    }

    public function testSetDebugSetsDebugMode()
    {
        $mode = 'on';

        $this->db->setDebug($mode);

        $this->assertEquals($mode, $this->db->getDebugMode());
    }

    public function testSetDebugDisablesDebugMode()
    {
        $mode = 'silent';

        $this->db->setDebug($mode);

        $result = $this->db->getDebugMode();

        $this->assertEquals($mode, $result);
    }

    public function testConvertToSimpleArraySkipsRowsThatAreNotArrays()
    {
        $array = [
            ['id' => 1, 'name' => 'John'],
            'not a record',
            null,
            (object) ['id' => 2, 'name' => 'Jane'],
            ['id' => 3, 'name' => 'Bob'],
        ];

        $this->assertSame(['John', 'Bob'], $this->db->convertToSimpleArray($array, 'name'));
        $this->assertSame([1 => 'John', 3 => 'Bob'], $this->db->convertToSimpleArray($array, 'name', 'id'));
    }

    public function testConvertToSimpleArrayWithNonArrayInputReturnsEmptyArray()
    {
        $this->assertSame([], $this->db->convertToSimpleArray(false, 'name'));
        $this->assertSame([], $this->db->convertToSimpleArray(null, 'name', 'id'));
    }

    public function testConvertToSimpleArrayNormalizesKeysToIntOrString()
    {
        $array = [
            ['k' => null, 'v' => 'from null'],
            ['k' => 'abc', 'v' => 'from string'],
            ['k' => true, 'v' => 'from true'],
            ['k' => 2.5, 'v' => 'from float'],
        ];

        $this->assertSame(
            ['' => 'from null', 'abc' => 'from string', 1 => 'from true', '2.5' => 'from float'],
            $this->db->convertToSimpleArray($array, 'v', 'k')
        );
    }

    public function testGetHtmlWithIntegerColumnKeys()
    {
        // PDO::FETCH_NUM and PDO::FETCH_BOTH return integer keys: used to throw a TypeError
        $html = $this->db->getHTML([[1, 'John'], [2, 'Jane']], false);

        $this->assertStringContainsString('>0</th>', $html);
        $this->assertStringContainsString('>1</th>', $html);
        $this->assertStringContainsString('>John</td>', $html);
        $this->assertStringContainsString('>Jane</td>', $html);
    }

    public function testGetHtmlWithObjectsDisplaysOnlyPublicProperties()
    {
        $record = new class () {
            public string $name = 'John';

            protected string $hidden = 'secret';

            private string $alsoHidden = 'secret too';
        };

        $html = $this->db->getHTML([$record], false);

        $this->assertStringContainsString('>name</th>', $html);
        $this->assertStringContainsString('>John</td>', $html);
        $this->assertStringNotContainsString('hidden', $html);
        $this->assertStringNotContainsString('secret', $html);
    }

    public function testGetHtmlRendersNonScalarCellsEmptyAndEscapesValues()
    {
        $html = $this->db->getHTML([['a' => null, 'b' => ['x'], 'c' => new stdClass(), 'd' => 1.5, 'e' => '<b>']], false);

        $this->assertSame(3, substr_count($html, '></td>'));
        $this->assertStringContainsString('>1.5</td>', $html);
        $this->assertStringContainsString('>&lt;b&gt;</td>', $html);
    }
}
