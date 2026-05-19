<?php

namespace Tests;

use App\Models\WarframeDropLogModel;
use App\Models\WarframeDropModel;
use App\Warframe\DropTableParser;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

// vendor/bin/phpunit --bootstrap vendor/autoload.php --colors=never --log-junit phpunit-report.xml tests

abstract class TestCase extends BaseTestCase
{
    // public function testParserExists(): void
    // {
    //     $this->assertInstanceOf(
    //         DropTableParser::class,
    //         new DropTableParser(new WarframeDropModel(), new WarframeDropLogModel())
    //     );
    // }
}
