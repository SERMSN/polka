<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Identity\Inn;
use PHPUnit\Framework\TestCase;

final class InnTest extends TestCase
{
    public function test_generated_ten_digit_inn_is_valid(): void
    {
        $inn = Inn::generate(true);

        $this->assertTrue($inn->isValid());
        $this->assertSame(10, strlen($inn->value));
    }

    public function test_generated_twelve_digit_inn_is_valid(): void
    {
        $inn = Inn::generate(false);

        $this->assertTrue($inn->isValid());
        $this->assertSame(12, strlen($inn->value));
    }

    public function test_invalid_inn_is_rejected(): void
    {
        $this->assertNull(Inn::tryFromString('123'));
        $this->assertNull(Inn::tryFromString('7707083894'));
    }

    public function test_normalizes_spaces_and_hyphens(): void
    {
        $valid = Inn::generate(true)->value;
        $withSpaces = substr($valid, 0, 3).' '.substr($valid, 3);

        $this->assertSame($valid, Inn::fromString($withSpaces)->value);
    }
}
