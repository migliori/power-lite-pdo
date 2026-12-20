<?php

use Migliori\PowerLitePdo\Query\Utilities;
use PHPUnit\Framework\TestCase;

class UtilitiesTest extends TestCase
{
    public function testInterpolateQueryWithScalarArrayPlaceholder()
    {
        $sql = Utilities::interpolateQuery('SELECT * FROM t WHERE id IN (:ids)', ['ids' => [1, 'a', 1.5, true, null]]);

        $this->assertSame("SELECT * FROM t WHERE id IN ('1','a','1.5','1','')", $sql);
    }

    public function testInterpolateQueryIgnoresNonScalarItemsOfAnArrayPlaceholder()
    {
        $stringable = new class () {
            public function __toString(): string
            {
                return 'str';
            }
        };

        $sql = Utilities::interpolateQuery('SELECT :ids', ['ids' => [[1, 2], new stdClass(), $stringable]]);

        $this->assertSame("SELECT '','','str'", $sql);
    }

    public function testInterpolateQueryWithStringAndNullPlaceholders()
    {
        $sql = Utilities::interpolateQuery('SELECT :name, :other', ['name' => 'John', 'other' => null]);

        $this->assertSame("SELECT 'John', NULL", $sql);
    }
}
