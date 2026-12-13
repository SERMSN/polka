<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Plans\Pages;

use App\Filament\Admin\Resources\Plans\PlanResource;
use Filament\Resources\Pages\EditRecord;

final class EditPlan extends EditRecord
{
    protected static string $resource = PlanResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $limits = $data['limits'] ?? [];

        $data['price_monthly_rub'] = round((int) ($data['price_monthly'] ?? 0) / 100, 2);
        $data['price_yearly_rub'] = round((int) ($data['price_yearly'] ?? 0) / 100, 2);
        $data['limit_skus'] = (int) ($limits['skus'] ?? 0);
        $data['limit_accounts'] = (int) ($limits['accounts'] ?? 0);
        $data['limit_users'] = (int) ($limits['users'] ?? 0);
        $data['limit_exports'] = (int) ($limits['exports_per_month'] ?? 0);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PlanResource::prepareForStorage($data);
    }

    public function getTitle(): string
    {
        return 'Редактирование тарифа';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
