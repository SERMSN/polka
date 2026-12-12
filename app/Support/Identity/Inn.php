<?php

declare(strict_types=1);

namespace App\Support\Identity;

use InvalidArgumentException;

final readonly class Inn
{
    private function __construct(
        public string $value,
    ) {}

    public static function fromString(string $value): self
    {
        $normalized = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($normalized) !== 10 && strlen($normalized) !== 12) {
            throw new InvalidArgumentException('ИНН должен содержать 10 или 12 цифр.');
        }

        return new self($normalized);
    }

    public static function tryFromString(string $value): ?self
    {
        try {
            $inn = self::fromString($value);

            return $inn->isValid() ? $inn : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function generate(bool $legalEntity = false): self
    {
        if ($legalEntity) {
            $digits = self::randomDigits(9);
            $digits[] = self::checksum($digits, [2, 4, 10, 3, 5, 9, 4, 6, 8]);
        } else {
            $digits = self::randomDigits(10);
            $digits[] = self::checksum($digits, [7, 2, 4, 10, 3, 5, 9, 4, 6, 8]);
            $digits[] = self::checksum($digits, [3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8]);
        }

        return new self(implode('', $digits));
    }

    public function isValid(): bool
    {
        $digits = array_map('intval', str_split($this->value));

        if (count($digits) === 10) {
            return $digits[9] === self::checksum(array_slice($digits, 0, 9), [2, 4, 10, 3, 5, 9, 4, 6, 8]);
        }

        $first = self::checksum(array_slice($digits, 0, 10), [7, 2, 4, 10, 3, 5, 9, 4, 6, 8]);
        $second = self::checksum(array_slice($digits, 0, 11), [3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8]);

        return $digits[10] === $first && $digits[11] === $second;
    }

    public function last4(): string
    {
        return substr($this->value, -4);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * @param  list<int>  $digits
     * @param  list<int>  $weights
     */
    private static function checksum(array $digits, array $weights): int
    {
        $sum = 0;

        foreach ($digits as $index => $digit) {
            $sum += $digit * $weights[$index];
        }

        return $sum % 11 % 10;
    }

    /**
     * @return list<int>
     */
    private static function randomDigits(int $length): array
    {
        $digits = [];

        for ($i = 0; $i < $length; $i++) {
            $digits[] = random_int(0, 9);
        }

        return $digits;
    }
}
