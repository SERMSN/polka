<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FinanceTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Support\Export\XlsxWriter;
use App\Support\Filters\PeriodFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SellerReportExportController extends Controller
{
    private const TYPES = ['orders', 'products', 'finance'];

    private const SHEET_NAMES = [
        'orders' => 'Заказы',
        'products' => 'Товары',
        'finance' => 'Финансы',
    ];

    public function __invoke(Request $request, Seller $seller): StreamedResponse|Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->sellers()->whereKey($seller->id)->exists(),
            403,
        );

        $type = (string) $request->query('type', 'orders');
        abort_unless(in_array($type, self::TYPES, true), 404);

        $filter = PeriodFilter::fromRequest($request);
        $since = $filter->from;
        $until = $filter->to->endOfDay();

        [$header, $rows] = match ($type) {
            'products' => $this->products($seller, $since),
            'finance' => $this->finance($seller, $since, $until),
            default => $this->orders($seller, $since, $until),
        };

        $format = (string) $request->query('format', 'csv');
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $baseName = sprintf('%s-%s', $type, now()->format('Y-m-d'));

        Cache::put(
            'seller-report:last:'.$seller->id.':'.$type,
            now()->toIso8601String(),
            now()->addDays(30),
        );

        if ($format === 'xlsx') {
            $content = XlsxWriter::fromRows($header, $rows, self::SHEET_NAMES[$type]);

            return response()->streamDownload(
                static function () use ($content): void {
                    echo $content;
                },
                $baseName.'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            );
        }

        return response()->streamDownload(function () use ($header, $rows): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $header, ';');

            foreach ($rows as $row) {
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, $baseName.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: list<string>, 1: iterable<int, list<string|int|null>>}
     */
    private function orders(Seller $seller, \DateTimeInterface $since, \DateTimeInterface $until): array
    {
        $header = ['Заказ', 'Статус', 'Дата', 'Сумма, ₽', 'Комиссия, ₽', 'Кабинет'];

        $query = Order::query()
            ->where('seller_id', $seller->id)
            ->whereBetween('ordered_at', [$since, $until])
            ->with('account')
            ->orderByDesc('ordered_at');

        $rows = (function () use ($query): \Generator {
            foreach ($query->lazy(500) as $order) {
                yield [
                    (string) $order->external_order_id,
                    (string) ($order->status?->label() ?? $order->status),
                    (string) $order->ordered_at?->format('d.m.Y H:i'),
                    number_format((int) $order->total_amount / 100, 2, ',', ' '),
                    number_format((int) $order->commission_amount / 100, 2, ',', ' '),
                    (string) $order->account?->name,
                ];
            }
        })();

        return [$header, $rows];
    }

    /**
     * @return array{0: list<string>, 1: iterable<int, list<string|int|null>>}
     */
    private function products(Seller $seller, \DateTimeInterface $since): array
    {
        $header = ['SKU', 'Товар', 'Цена, ₽', 'Себестоимость, ₽', 'Маркетплейс', 'Обновлён'];

        $query = Product::query()
            ->where('seller_id', $seller->id)
            ->with('marketplace')
            ->orderBy('name');

        $rows = (function () use ($query): \Generator {
            foreach ($query->lazy(500) as $product) {
                yield [
                    (string) $product->external_sku,
                    (string) $product->name,
                    number_format((int) $product->price / 100, 2, ',', ' '),
                    number_format((int) $product->cost_price / 100, 2, ',', ' '),
                    (string) $product->marketplace?->name,
                    (string) $product->updated_at?->format('d.m.Y H:i'),
                ];
            }
        })();

        return [$header, $rows];
    }

    /**
     * @return array{0: list<string>, 1: iterable<int, list<string|int|null>>}
     */
    private function finance(Seller $seller, \DateTimeInterface $since, \DateTimeInterface $until): array
    {
        $header = ['Операция', 'Тип', 'Дата', 'Сумма, ₽', 'Кабинет', 'Описание'];

        $query = FinanceTransaction::query()
            ->where('seller_id', $seller->id)
            ->whereBetween('occurred_at', [$since, $until])
            ->with('account')
            ->orderByDesc('occurred_at');

        $rows = (function () use ($query): \Generator {
            foreach ($query->lazy(500) as $transaction) {
                yield [
                    (string) $transaction->external_id,
                    (string) ($transaction->type?->label() ?? $transaction->type),
                    (string) $transaction->occurred_at?->format('d.m.Y H:i'),
                    number_format((int) $transaction->amount / 100, 2, ',', ' '),
                    (string) $transaction->account?->name,
                    (string) $transaction->description,
                ];
            }
        })();

        return [$header, $rows];
    }
}
