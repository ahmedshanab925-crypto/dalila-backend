<?php

namespace App\Models\Concerns;

trait HasMediaUrls
{
    /**
     * Resolve a stored relative media path or external URL into an accessible full URL.
     */
    protected function resolvePublicMediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url(ltrim($path, '/\\'));
    }
}
