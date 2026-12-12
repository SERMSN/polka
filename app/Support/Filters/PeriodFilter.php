<?php

declare(strict_types=1);

namespace App\Support\Filters;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final readonly class PeriodFilter
{
    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public bool $isCustom,
        public string $label,
    ) {}

    public static function fromRequest(?Request $request = null): self
    {
        $request ??= request();

        $from = self::parseDate($request->query('from'));
        $to = self::parseDate($request->query('to'));

        if ($from !== null && $to !== null && $from->lessThanOrEqualTo($to)) {
            return new self(
                $from->startOfDay(),
                $to->startOfDay(),
                true,
                $from->format('d.m.Y').' — '.$to->format('d.m.Y'),
            );
        }

        $days = (int) $request->query('period', 30);
        $days = in_array($days, [7, 14, 30, 90], true) ? $days : 30;

        $end = CarbonImmutable::today();

        return new self(
            $end->subDays($days - 1),
            $end,
            false,
            self::presetLabel($days),
        );
    }

    public static function presetLabel(int $days): string
    {
        return match ($days) {
            7 => 'Последние 7 дней',
            14 => 'Последние 14 дней',
            30 => '1 месяц',
            90 => '1 квартал',
            default => $days.' дней',
        };
    }

    public function label(): string
    {
        return $this->label;
    }

    public function days(): int
    {
        return max(1, (int) $this->from->diffInDays($this->to) + 1);
    }

    /**
     * @return array<string, string>
     */
    public function query(): array
    {
        return $this->isCustom
            ? ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString()]
            : ['period' => (string) $this->days()];
    }

    /**
     * @param  array<string, string>  $extra
     */
    public function url(string $base, array $extra = []): string
    {
        $query = array_filter([...$this->query(), ...$extra], static fn ($value): bool => $value !== '');

        return $base.'?'.http_build_query($query);
    }

    private static function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false ? $date : null;
    }
}
