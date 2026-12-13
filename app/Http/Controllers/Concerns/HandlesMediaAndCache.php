<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait HandlesMediaAndCache
{
    protected const CACHE_TTL_MINUTES = 15;

    /**
     * Save an uploaded image to public/img/<folder>/ with a unique filename.
     */
    protected function saveUploadedImage(UploadedFile $image, string $folder): string
    {
        $directory = public_path("img/{$folder}");

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = rand(1, 10000).'_'.time().'.'.$image->extension();
        while (file_exists($directory.DIRECTORY_SEPARATOR.$filename)) {
            $filename = rand(1, 10000).'_'.time().'.'.$image->extension();
        }
        $image->move($directory, $filename);

        return "img/{$folder}/{$filename}";
    }

    /**
     * Delete an existing image file from disk if it exists under public/.
     */
    protected function deletePublicFile(?string $relativePath): void
    {
        if (! $relativePath || Str::startsWith($relativePath, ['http://', 'https://'])) {
            return;
        }

        $fullPath = public_path(ltrim($relativePath, '/\\'));

        if (file_exists($fullPath) && is_file($fullPath)) {
            @unlink($fullPath);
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
