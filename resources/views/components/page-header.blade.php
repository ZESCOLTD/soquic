@props([
    'title',
    'subtitle' => null,
    'icon' => null,
])

<div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
    <div>
        <h1 class="fw-bold mb-1" style="letter-spacing:-.02em;">
            @if ($icon) <i class="bi {{ $icon }} text-primary me-2"></i> @endif
            {{ $title }}
        </h1>
        @if ($subtitle)
            <p class="text-muted mb-0">{{ $subtitle }}</p>
        @endif
    </div>
    @isset ($actions)
        <div class="d-flex gap-2">{{ $actions }}</div>
    @endisset
</div>
