<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AccessLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdminAccessLogExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()?->hasAnyRole(['super_admin', 'support']) ?? false,
            403,
        );

        $query = AccessLog::query()
            ->with('user:id,email')
            ->orderByDesc('created_at')
            ->limit(20_000);

        if ($userId = (int) $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($method = (string) $request->query('method', '')) {
            $query->where('method', $method);
        }

        if ($status = (int) $request->integer('status')) {
            $query->where('status', $status);
        }

        $filename = 'access-log-'.now()->format('Y-m-d-H-i').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Время', 'Пользователь', 'Кабинет', 'Метод', 'Путь', 'Код', 'IP', 'User-Agent', 'Длительность, мс'], ';');

            foreach ($query->lazy(500) as $log) {
                fputcsv($handle, [
                    $log->created_at?->format('d.m.Y H:i:s'),
                    $log->user?->email,
                    $log->seller_id,
                    $log->method,
                    $log->path,
                    $log->status,
                    $log->ip,
                    $log->user_agent,
                    $log->duration_ms,
                ], ';');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
