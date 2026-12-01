<?php

namespace App\Services\Concerns;

use App\Exceptions\ServiceException;
use Illuminate\Support\Facades\Validator;

trait ValidatesInput
{
    /** Accepts local and international numbers, e.g. 0771234567 or +94771234567. */
    protected const PHONE_RULE = 'regex:/^\+?[0-9]{9,15}$/';

    /**
     * Validate service input and return the validated data.
     *
     * @throws ServiceException with the first validation message
     */
    protected function validate(array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = Validator::make($data, $rules, $messages, $attributes);

        if ($validator->fails()) {
            throw ServiceException::validation($validator->errors()->first());
        }

        return $validator->validated();
    }

    protected function normalizePhone(?string $phone): string
    {
        return preg_replace('/[\s\-()]/', '', (string) $phone);
    }

    protected function requirePositiveId(mixed $id, string $label): int
    {
        if (! is_numeric($id) || (int) $id < 1) {
            throw ServiceException::validation("The {$label} must be a positive whole number.");
        }

        return (int) $id;
    }
}
