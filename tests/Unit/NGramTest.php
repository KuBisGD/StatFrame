<?php

namespace Tests\Unit;

use App\Support\NGram;
use PHPUnit\Framework\TestCase;

class NGramTest extends TestCase
{
    public function testSizeOf_3(): void
    {
        $ngram3 = ['hel', 'ell', 'llo', 'low', 'owo', 'wor', 'orl', 'rld'];
        $this->assertEquals($ngram3, NGram::make('Hello World', n: 3), 'Test ngram with an value of 3');
    }

    public function testSizeOf_5(): void
    {
        $ngram5 = ['hello', 'ellow', 'llowo', 'lowor', 'oworl', 'world'];
        $this->assertEquals($ngram5, NGram::make('Hello World', n: 5), 'Test ngram with an value of 5');
    }
}
