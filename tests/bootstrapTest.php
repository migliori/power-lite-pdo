<?php

use DI\Container;
use DI\ContainerBuilder;
use Migliori\PowerLitePdo\Db;
use PHPUnit\Framework\TestCase;

class BootstrapTest extends TestCase
{
    public function testContainerBuilderReturnsInstanceOfContainer()
    {
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(__DIR__ . '/../src/config.php');
        $container = $containerBuilder->build();

        $this->assertInstanceOf(Container::class, $container);
    }

    public function testDbClassCanBeInstantiated()
    {
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(__DIR__ . '/../src/config.php');
        $container = $containerBuilder->build();

        $db = $container->get(Db::class);

        $this->assertInstanceOf(Db::class, $db);
    }

    public function testBootstrapFileReturnsContainerInstance()
    {
        // bootstrap.php loads the autoloader of the project that installed the library (vendor/autoload.php)
        if (!file_exists(__DIR__ . '/../../../autoload.php')) {
            $this->markTestSkipped('bootstrap.php only works when the library is installed as a Composer dependency.');
        }

        $container = require_once __DIR__ . '/../src/bootstrap.php';

        $this->assertInstanceOf(Container::class, $container);
    }
}
