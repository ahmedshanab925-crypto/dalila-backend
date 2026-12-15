<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait HandlesMediaAndCache
{
    protected const CACHE_TTL_MINUTES = 15;

    /**
     * Save an uploaded image to public/img/<folder>/ after validating real image MIME and binary dimensions.
     */
    protected function saveUploadedImage(UploadedFile $image, string $folder): string
    {
        $safeFolder = trim((string) preg_replace('/[^a-zA-Z0-9_-]/', '', $folder), '_-');
        if ($safeFolder === '') {
            $safeFolder = 'uploads';
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        $mime = strtolower((string) $image->getMimeType());
        $realPath = $image->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;

        if (! isset($allowedMimes[$mime]) || $imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => ['Uploaded file must be a valid JPEG, PNG, GIF, or WEBP image.'],
            ]);
        }

        $directory = public_path("img/{$safeFolder}");

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = Str::uuid()->toString().'.'.$allowedMimes[$mime];
        $image->move($directory, $filename);

        return "img/{$safeFolder}/{$filename}";
    }

    /**
     * Delete an existing image file safely if and only if it resolves inside public/img/.
     */
    protected function deletePublicFile(?string $relativePath): void
    {
        if (! $relativePath || Str::startsWith($relativePath, ['http://', 'https://'])) {
            return;
        }

        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (str_contains($normalized, '..')) {
            return;
        }

        $baseDir = realpath(public_path('img'));
        $targetPath = realpath(public_path($normalized));

        if ($baseDir && $targetPath && str_starts_with($targetPath, $baseDir.DIRECTORY_SEPARATOR) && is_file($targetPath)) {
            @unlink($targetPath);
        }
    }

    /**
     * Cache a resource query under a versioned namespace so invalidation works across all drivers.
     */
    protected function rememberResource(string $resource, string $suffix, callable $callback, int $minutes = self::CACHE_TTL_MINUTES): mixed
    {
        $version = (int) Cache::get("cache_ver:{$resource}", 1);
        $key = "{$resource}:v{$version}:{$suffix}";

        return Cache::remember($key, now()->addMinutes($minutes), $callback);
    }

    /**
     * Bump cache generation keys for one or more resources on mutation.
     */
    protected function invalidateResourceCache(string ...$resources): void
    {
        foreach ($resources as $resource) {
            $version = (int) Cache::get("cache_ver:{$resource}", 1);
            Cache::put("cache_ver:{$resource}", $version + 1, now()->addDays(7));
        }
    }

    /**
     * Generate a unique slug for a model table, ignoring a record ID on update.
     */
    protected function resolveUniqueSlug(string $modelClass, string $source, ?string $explicitSlug = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($explicitSlug ?: $source);
        $slug = $base !== '' ? $base : Str::random(8);
        $counter = 1;

        while (
            $modelClass::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
