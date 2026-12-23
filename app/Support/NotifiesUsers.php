<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

trait NotifiesUsers
{
    protected function validateWithToast(array $rules, array $messages = [], array $attributes = []): array
    {
        try {
            return $this->validate($rules, $messages, $attributes);
        } catch (ValidationException $exception) {
            $this->toastError($exception->validator->errors()->first());

            throw $exception;
        }
    }

    protected function toastSuccess(string $message): void
    {
        $this->dispatch('certifypro-toast', type: 'success', message: $message);
    }

    protected function toastError(string $message): void
    {
        $this->dispatch('certifypro-toast', type: 'error', message: $message);
    }

    protected function toastWarning(string $message): void
    {
        $this->dispatch('certifypro-toast', type: 'warning', message: $message);
    }

    protected function toastInfo(string $message): void
    {
        $this->dispatch('certifypro-toast', type: 'info', message: $message);
    }
}
