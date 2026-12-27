<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

abstract class BaseApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->input();
        if (! is_array($input) || $input === []) {
            return;
        }

        $normalized = $this->normalizeKeysRecursive($input);
        $this->merge($normalized);
    }

    /**
     * Allow clients to send either camelCase (React frontend) or snake_case (REST standard).
     *
     * @param array<int|string, mixed> $input
     * @return array<int|string, mixed>
     */
    protected function normalizeKeysRecursive(array $input): array
    {
        $result = [];
        foreach ($input as $key => $value) {
            if ($value instanceof UploadedFile) {
                continue;
            }

            $normalizedValue = is_array($value) ? $this->normalizeKeysRecursive($value) : $value;

            if (is_string($key)) {
                $snakeKey = Str::snake($key);
                if (! array_key_exists($snakeKey, $result)) {
                    $result[$snakeKey] = $normalizedValue;
                }
            }

            $result[$key] = $normalizedValue;
        }

        return $result;
    }
}
