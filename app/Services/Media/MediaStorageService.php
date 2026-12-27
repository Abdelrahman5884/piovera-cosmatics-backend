<?php

namespace App\Services\Media;

use App\Domain\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService
{
    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * @var array<string, string>
     */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Store either an UploadedFile, a base64 data URI, or return an existing path/URL untouched.
     *
     * @return array{path: string, name: string}
     */
    public function storeImage(
        ?UploadedFile $file,
        ?string $rawString,
        string $directory,
        ?string $fallbackName = null
    ): array {
        if ($file instanceof UploadedFile) {
            return $this->storeUploadedFile($file, $directory);
        }

        if ($rawString !== null && trim($rawString) !== '') {
            $trimmed = trim($rawString);

            if (str_starts_with($trimmed, 'data:image/')) {
                return $this->storeBase64Image($trimmed, $directory, $fallbackName);
            }

            return [
                'path' => $trimmed,
                'name' => $fallbackName ?: basename(parse_url($trimmed, PHP_URL_PATH) ?: 'image.jpg'),
            ];
        }

        throw new BusinessRuleException('يرجى إرفاق صورة صالحة', 'MISSING_IMAGE');
    }

    /**
     * @return array{path: string, name: string}
     */
    public function storeUploadedFile(UploadedFile $file, string $directory): array
    {
        if (! $file->isValid()) {
            throw new BusinessRuleException('فشل رفع الصورة، يرجى المحاولة مرة أخرى', 'INVALID_UPLOAD');
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new BusinessRuleException('حجم الصورة يجب ألا يتجاوز 5 ميجابايت', 'IMAGE_TOO_LARGE');
        }

        $mime = (string) $file->getMimeType();
        if (! array_key_exists($mime, self::ALLOWED_MIME_EXTENSIONS)) {
            throw new BusinessRuleException('صيغة الصورة غير مدعومة (المتاح: PNG, JPG, WebP)', 'UNSUPPORTED_IMAGE_TYPE');
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$mime];
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs(trim($directory, '/'), $filename, 'public');

        return [
            'path' => Storage::disk('public')->url($storedPath),
            'name' => $file->getClientOriginalName() ?: $filename,
        ];
    }

    /**
     * @return array{path: string, name: string}
     */
    public function storeBase64Image(string $dataUri, string $directory, ?string $originalName = null): array
    {
        if (! preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $dataUri, $matches)) {
            throw new BusinessRuleException('تنسيق الصورة المرفقة غير صالح', 'INVALID_BASE64_IMAGE');
        }

        $mime = strtolower($matches[1]);
        if (! array_key_exists($mime, self::ALLOWED_MIME_EXTENSIONS)) {
            throw new BusinessRuleException('صيغة الصورة غير مدعومة (المتاح: PNG, JPG, WebP)', 'UNSUPPORTED_IMAGE_TYPE');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            throw new BusinessRuleException('تعذر قراءة بيانات الصورة المرفقة', 'CORRUPT_BASE64_IMAGE');
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw new BusinessRuleException('حجم الصورة يجب ألا يتجاوز 5 ميجابايت', 'IMAGE_TOO_LARGE');
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$mime];
        $filename = Str::uuid()->toString().'.'.$extension;
        $relativePath = trim($directory, '/').'/'.$filename;

        Storage::disk('public')->put($relativePath, $binary);

        return [
            'path' => Storage::disk('public')->url($relativePath),
            'name' => $originalName ?: $filename,
        ];
    }

    public function deleteIfManaged(?string $urlOrPath): void
    {
        if (! $urlOrPath) {
            return;
        }

        $storagePrefix = '/storage/';
        $position = strpos($urlOrPath, $storagePrefix);
        if ($position === false) {
            return;
        }

        $relative = ltrim(substr($urlOrPath, $position + strlen($storagePrefix)), '/');
        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }
}
