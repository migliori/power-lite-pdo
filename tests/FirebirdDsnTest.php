<?php

use Migliori\PowerLitePdo\Driver\Firebird;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the DSN built by the Firebird driver, without connecting (pdo_firebird is not required).
 */
class FirebirdDsnTest extends TestCase
{
    /**
     * @param array<string, string|int> $dsnParams
     */
    private function buildDsn(array $dsnParams): string
    {
        $driver = new class () extends Firebird {
            /**
             * @param array<string, string|int> $dsnParams
             */
            public function exposeBuildDsn(array $dsnParams): string
            {
                return $this->buildDsn($dsnParams);
            }
        };

        return $driver->exposeBuildDsn($dsnParams);
    }

    /**
     * @return array<string, array{array<string, string|int>, string}>
     */
    public static function hostAndPortProvider(): array
    {
        return [
            'host only' => [['host' => 'db.local', 'dbname' => '/data/x.fdb'], 'db.local:/data/x.fdb'],
            'host and port' => [['host' => 'db.local', 'port' => '3051', 'dbname' => '/data/x.fdb'], 'db.local/3051:/data/x.fdb'],
            'integer port' => [['host' => 'db.local', 'port' => 3051, 'dbname' => '/data/x.fdb'], 'db.local/3051:/data/x.fdb'],
            'empty port' => [['host' => 'db.local', 'port' => '', 'dbname' => '/data/x.fdb'], 'db.local:/data/x.fdb'],
            'alias' => [['host' => 'db.local', 'port' => '3050', 'dbname' => 'employee'], 'db.local/3050:employee'],
            'Windows drive, slash' => [['host' => 'localhost', 'port' => '3050', 'dbname' => 'C:/x.fdb'], 'localhost/3050:C:/x.fdb'],
            'Windows drive, backslash' => [['host' => 'localhost', 'dbname' => 'c:\\data\\x.fdb'], 'localhost:c:\\data\\x.fdb'],
            'colon inside the path' => [['host' => 'db.local', 'dbname' => '/data/a:b.fdb'], 'db.local:/data/a:b.fdb'],
            'no host' => [['dbname' => 'C:/x.fdb'], 'C:/x.fdb'],
            'empty host' => [['host' => '', 'port' => '3050', 'dbname' => '/data/x.fdb'], '/data/x.fdb'],
        ];
    }

    /**
     * @param array<string, string|int> $dsnParams
     */
    #[DataProvider('hostAndPortProvider')]
    public function testHostAndPortAreWrittenInDbname(array $dsnParams, string $expectedDbname): void
    {
        $this->assertSame('firebird:dbname=' . $expectedDbname . ';', $this->buildDsn($dsnParams));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dbnameWithHostProvider(): array
    {
        return [
            'host and Windows path' => ['localhost:C:/x.fdb'],
            'host and Unix path' => ['db.local:/data/x.fdb'],
            'host and alias' => ['db.local:employee'],
            'IPv4 host and port' => ['192.168.1.10/3051:/data/x.fdb'],
            'host and service name' => ['db.local/gds_db:C:\\x.fdb'],
            'IPv6 host' => ['[::1]:/data/x.fdb'],
            'IPv6 host and port' => ['[::1]/3051:/data/x.fdb'],
            'inet URL' => ['inet://db.local:3051/employee'],
            'inet4 URL' => ['inet4://db.local/C:/x.fdb'],
            'xnet URL' => ['xnet://C:/x.fdb'],
            'Windows named pipes' => ['\\\\server\\C:\\x.fdb'],
        ];
    }

    #[DataProvider('dbnameWithHostProvider')]
    public function testDbnameWithHostIsLeftUnchanged(string $dbname): void
    {
        $dsnParams = ['host' => 'other', 'port' => '3050', 'dbname' => $dbname];

        $this->assertSame('firebird:dbname=' . $dbname . ';', $this->buildDsn($dsnParams));
    }

    public function testMysqlCharsetNameIsTranslated(): void
    {
        $dsnParams = ['host' => 'localhost', 'dbname' => 'C:/x.fdb', 'charset' => 'utf8mb4'];

        $this->assertSame('firebird:dbname=localhost:C:/x.fdb;charset=UTF8;', $this->buildDsn($dsnParams));
    }
}
