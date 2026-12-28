<?php

use DI\ContainerBuilder;

// Load the Composer autoloader
$autoload = __DIR__ . '/../vendor/autoload.php';
require_once is_file($autoload) ? $autoload : __DIR__ . '/../../../autoload.php';

$containerBuilder = new ContainerBuilder();

// Load definitions from a file
$containerBuilder->addDefinitions(__DIR__ . '/config.php');

return $containerBuilder->build();
