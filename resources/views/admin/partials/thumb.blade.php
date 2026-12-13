@php
    $isExternal = ! empty($path) && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'));
    $hasFile = $isExternal || (! empty($path) && file_exists(public_path(ltrim($path, '/\\'))));
    $imgSrc = $isExternal ? $path : ($hasFile ? asset($path) : null);
    $sizeClass = $size ?? 'w-10 h-10';
    $shapeClass = ($round ?? false) ? 'rounded-full' : 'rounded-lg';
@endphp

@if ($hasFile && $imgSrc)
    <img src="{{ $imgSrc }}" alt="{{ $alt ?? 'DALILA' }}" loading="lazy" decoding="async" class="{{ $sizeClass }} {{ $shapeClass }} object-cover border border-[#E3DFD7] shrink-0">
@else
    <div class="{{ $sizeClass }} {{ $shapeClass }} bg-[#DFEDE6] border border-[#BFE0CF] flex items-center justify-center text-[#0F544D] shrink-0">
        @if (!empty($initial))
            <span class="text-xs font-semibold">{{ strtoupper(mb_substr($initial, 0, 1)) }}</span>
        @else
            <svg class="w-4 h-4 opacity-80" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        @endif
    </div>
@endif
