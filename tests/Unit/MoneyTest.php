<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_formats_kopecks_as_rubles(): void
    {
        $this->assertSame('1 075 ₽', Money::format(107_500));
        $this->assertSame('-1 075 ₽', Money::format(-107_500));
        $this->assertSame('1 075', Money::format(107_500, false));
    }

    public function test_formats_compact_values(): void
    {
        $this->assertSame('1,1 млн ₽', Money::formatCompact(107_500_000));
        $this->assertSame('658 тыс ₽', Money::formatCompact(65_800_000));
    }
}
