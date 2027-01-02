<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use App\Services\FrontendRevalidator;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (['telegram_username', 'telegram_url'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = trim((string) $data[$key]);
            }
        }

        return $data;
    }

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()->danger()
            ->title('Настройки не сохранены')
            ->body(e($exception->validator->errors()->first()))
            ->send();
    }

    protected function afterSave(): void
    {
        // Media relationships may change after the model saved event.
        FrontendRevalidator::revalidate();
    }
}
