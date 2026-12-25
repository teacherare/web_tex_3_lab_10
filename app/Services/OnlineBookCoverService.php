<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OnlineBookCoverService
{
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private WebPageContentService $web) {}

    public function preview(string $url): ?string
    {
        try {
            $bytes = $this->web->fetchImage($url);
            $mime = $this->imageType($bytes);
        } catch (RuntimeException|\InvalidArgumentException) {
            return null;
        }

        return $mime ? 'data:'.$mime.';base64,'.base64_encode($bytes) : null;
    }

    public function store(UploadedFile $file): string
    {
        $bytes = $file->get();
        $mime = is_string($bytes) ? $this->imageType($bytes) : null;

        if ($mime === null) {
            throw ValidationException::withMessages(['cover_image' => __('Invalid book cover.')]);
        }

        $path = 'online-books/covers/'.Str::uuid().'.'.self::EXTENSIONS[$mime];

        if (! Storage::disk('public')->put($path, $bytes)) {
            throw ValidationException::withMessages(['cover_image' => __('The cover could not be saved.')]);
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'online-books/covers/')) {
            return;
        }

        try {
            if (! Storage::disk('public')->delete($path)) {
                report(new RuntimeException('Could not delete an online book cover.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function imageType(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > 2 * 1024 * 1024) {
            return null;
        }

        $size = @getimagesizefromstring($bytes);
        $mime = $size['mime'] ?? '';

        if (! isset(self::EXTENSIONS[$mime]) || $size[0] * $size[1] > 12_000_000
            || $size[0] > 6000 || $size[1] > 6000
            || (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== $mime
            || ! function_exists('imagecreatefromstring') || ! @imagecreatefromstring($bytes)) {
            return null;
        }

        return $mime;
    }
}
