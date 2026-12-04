<?php

namespace Tests\Unit\Support;

use App\Support\BooleanValueParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BooleanValueParserTest extends TestCase
{
    #[DataProvider('recognizedValues')]
    public function test_parses_only_the_supported_boolean_spellings(mixed $value, ?bool $expected): void
    {
        $this->assertSame($expected, BooleanValueParser::parse($value));
    }

    public static function recognizedValues(): array
    {
        return [
            [true, true], [false, false], [1, true], [0, false],
            ['1', true], ['0', false], ['true', true], ['false', false],
            ['TRUE', true], ['False', false], ['oui', true], ['non', false],
            ['OUI', true], ['NON', false], ['yes', true], ['no', false],
            ['YES', true], ['No', false],
            ['unknown', null], ['', null], [2, null], [1.0, null], [null, null], [[], null],
        ];
    }
}
