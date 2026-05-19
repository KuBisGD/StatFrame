<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Warframe\DropTableParser;
use App\Models\WarframeDropModel;
use App\Models\WarframeDropLogModel;

class ParserTest extends TestCase
{
    // /**
    //  * A basic test example.
    //  */
    // public function test_that_true_is_true(): void
    // {
    //     $this->assertTrue(true);
    // }

    public function test_parser_exists(): void
    {
        $this->assertInstanceOf(
            DropTableParser::class,
            new DropTableParser(new WarframeDropModel(), new WarframeDropLogModel())
        );
    }
}
