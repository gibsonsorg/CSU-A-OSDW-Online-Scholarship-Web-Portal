<?php

namespace Tests\Unit;

use App\Support\FullNameParser;
use PHPUnit\Framework\TestCase;

class FullNameParserTest extends TestCase
{
    public function test_it_parses_a_three_part_name(): void
    {
        $parsed = FullNameParser::parse('Maria Clara Dela Cruz');

        $this->assertSame('Maria', $parsed['first_name']);
        $this->assertSame('Clara', $parsed['middle_name']);
        $this->assertSame('Dela Cruz', $parsed['last_name']);
    }

    public function test_it_parses_a_single_name_without_middle_name(): void
    {
        $parsed = FullNameParser::parse('Juan');

        $this->assertSame('Juan', $parsed['first_name']);
        $this->assertSame('', $parsed['middle_name']);
        $this->assertSame('', $parsed['last_name']);
    }

    public function test_it_ignores_blank_segments_and_suffixes(): void
    {
        $parsed = FullNameParser::parse(' Ana  Santos  Jr. ');

        $this->assertSame('Ana', $parsed['first_name']);
        $this->assertSame('', $parsed['middle_name']);
        $this->assertSame('Santos', $parsed['last_name']);
        $this->assertSame('Jr.', $parsed['suffix']);
    }

    public function test_it_keeps_suffix_separate_for_names_with_middle_names(): void
    {
        $parsed = FullNameParser::parse('Jade Deleon Unciano Jr');

        $this->assertSame('Jade', $parsed['first_name']);
        $this->assertSame('Deleon', $parsed['middle_name']);
        $this->assertSame('Unciano', $parsed['last_name']);
        $this->assertSame('Jr', $parsed['suffix']);
    }

    public function test_it_keeps_common_last_names_without_treating_them_as_suffixes(): void
    {
        $parsed = FullNameParser::parse('Juan Santos');

        $this->assertSame('Juan', $parsed['first_name']);
        $this->assertSame('', $parsed['middle_name']);
        $this->assertSame('Santos', $parsed['last_name']);
        $this->assertSame('', $parsed['suffix']);
    }

    public function test_it_supports_roman_numeral_suffixes(): void
    {
        $parsed = FullNameParser::parse('Maria Clara Dela Cruz III');

        $this->assertSame('Maria', $parsed['first_name']);
        $this->assertSame('Clara', $parsed['middle_name']);
        $this->assertSame('Dela Cruz', $parsed['last_name']);
        $this->assertSame('III', $parsed['suffix']);
    }

    public function test_it_keeps_a_dotted_suffix_out_of_a_compound_surname(): void
    {
        $parsed = FullNameParser::parse('Juan Santos Dela Cruz Sr.');

        $this->assertSame('Juan', $parsed['first_name']);
        $this->assertSame('Santos', $parsed['middle_name']);
        $this->assertSame('Dela Cruz', $parsed['last_name']);
        $this->assertSame('Sr.', $parsed['suffix']);
    }

    public function test_it_keeps_middle_name_components_and_surname_separate(): void
    {
        $parsed = FullNameParser::parse('Ana Maria Clara Dela Cruz');

        $this->assertSame('Ana', $parsed['first_name']);
        $this->assertSame('Maria Clara', $parsed['middle_name']);
        $this->assertSame('Dela Cruz', $parsed['last_name']);
        $this->assertSame('', $parsed['suffix']);
    }

    public function test_it_recognizes_suffixes_without_case_sensitivity(): void
    {
        $parsed = FullNameParser::parse('John Michael Reyes jr.');

        $this->assertSame('John', $parsed['first_name']);
        $this->assertSame('Michael', $parsed['middle_name']);
        $this->assertSame('Reyes', $parsed['last_name']);
        $this->assertSame('Jr.', $parsed['suffix']);
    }

    public function test_it_parses_a_name_without_a_suffix(): void
    {
        $parsed = FullNameParser::parse('Maria Clara Santos');

        $this->assertSame('Maria', $parsed['first_name']);
        $this->assertSame('Clara', $parsed['middle_name']);
        $this->assertSame('Santos', $parsed['last_name']);
        $this->assertSame('', $parsed['suffix']);
    }

    public function test_it_keeps_a_roman_suffix_separate_from_the_surname(): void
    {
        $parsed = FullNameParser::parse('John Michael Reyes III');

        $this->assertSame('John', $parsed['first_name']);
        $this->assertSame('Michael', $parsed['middle_name']);
        $this->assertSame('Reyes', $parsed['last_name']);
        $this->assertSame('III', $parsed['suffix']);
    }
}
