<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;

final class CardQuality
{
    /**
     * @return array{
     *     percent: int,
     *     score: int,
     *     rating: int,
     *     status: string,
     *     statusLabel: string,
     *     checks: list<array{key: string, label: string, ok: bool, hint: string}>,
     *     hints: list<string>
     * }
     */
    public function for(Product $product): array
    {
        $attributesCount = is_array($product->attributes) ? count($product->attributes) : 0;

        $checks = [
            $this->check('name', 'Название', mb_strlen((string) $product->name) >= 25, 'Слишком короткое название — добавьте ключевые слова и характеристики.'),
            $this->check('brand', 'Бренд', filled($product->brand), 'Не указан бренд — карточки без бренда хуже ранжируются.'),
            $this->check('image', 'Главное фото', filled($product->image_url), 'Нет главного изображения.'),
            $this->check('barcode', 'Штрихкод', filled($product->barcode), 'Не заполнен штрихкод — возможны ошибки при поставках.'),
            $this->check('category', 'Категория', $product->category_id !== null, 'Не выбрана категория каталога.'),
            $this->check('attributes', 'Характеристики', $attributesCount >= 3, sprintf('Заполнено %d из 3 рекомендуемых характеристик.', $attributesCount)),
            $this->check('price', 'Цена', (int) $product->price > 0, 'Не заполнена цена.'),
            $this->check('cost', 'Себестоимость', (int) ($product->cost_price ?? 0) > 0, 'Без себестоимости не считается юнит-экономика.'),
        ];

        $filled = count(array_filter($checks, static fn (array $check): bool => $check['ok']));
        $percent = (int) round($filled / count($checks) * 100);
        $score = (int) ($product->card_quality_score ?? 0);
        $rating = (int) round($percent * 0.65 + $score * 0.35);

        $hints = array_values(array_map(
            static fn (array $check): string => $check['hint'],
            array_filter($checks, static fn (array $check): bool => ! $check['ok']),
        ));

        if ($score > 0 && $score < 60) {
            $hints[] = sprintf('Маркетплейс оценил карточку на %d из 100 — доработайте описание и фото.', $score);
        }

        return [
            'percent' => $percent,
            'score' => $score,
            'rating' => $rating,
            'status' => $this->status($rating),
            'statusLabel' => $this->statusLabel($rating),
            'checks' => $checks,
            'hints' => $hints,
        ];
    }

    private function status(int $rating): string
    {
        return match (true) {
            $rating >= 80 => 'good',
            $rating >= 55 => 'average',
            default => 'bad',
        };
    }

    private function statusLabel(int $rating): string
    {
        return match (true) {
            $rating >= 80 => 'Хорошо',
            $rating >= 55 => 'Средне',
            default => 'Плохо',
        };
    }

    /**
     * @return array{key: string, label: string, ok: bool, hint: string}
     */
    private function check(string $key, string $label, bool $ok, string $hint): array
    {
        return ['key' => $key, 'label' => $label, 'ok' => $ok, 'hint' => $hint];
    }
}
