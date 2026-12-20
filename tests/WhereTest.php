<?php

use Migliori\PowerLitePdo\Query\Where;
use PHPUnit\Framework\TestCase;

class WhereTest extends TestCase
{
    protected Where $where;

    protected function setUp(): void
    {
        $this->where = new Where();
    }

    public function testKeylessStringConditionIsKeptAsRawSql()
    {
        $this->where->set(['first_name IS NOT NULL', 'id > 1']);

        $this->assertSame(' WHERE first_name IS NOT NULL AND id > 1', $this->where->getSql());
    }

    public function testKeylessScalarConditionIsConvertedToString()
    {
        $this->where->set([1]);

        $this->assertSame(' WHERE 1', $this->where->getSql());
    }

    public function testKeylessStringableConditionIsConvertedToString()
    {
        $condition = new class () {
            public function __toString(): string
            {
                return 'id = 5';
            }
        };
        // Stringable is implicitly implemented by classes defining __toString() since PHP 8.0
        $this->where->set([$condition]);

        $this->assertSame(' WHERE id = 5', $this->where->getSql());
    }

    public function testKeyedConditionStillUsesPlaceholders()
    {
        $this->where->set(['country' => 'France', 'id >' => 3]);

        $this->assertSame(' WHERE country = :a_country AND id > :a_id', $this->where->getSql());
        $this->assertSame(['a_country' => 'France', 'a_id' => 3], $this->where->getPlaceholders());
    }

    public function testKeylessArrayConditionThrows()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->where->set([['id = 1']]);
    }

    public function testKeylessNonStringableObjectConditionThrows()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->where->set([new stdClass()]);
    }
}
