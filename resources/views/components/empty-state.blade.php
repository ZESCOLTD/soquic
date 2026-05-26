@props([
    'icon' => 'bi-inbox',
    'title' => 'Nothing here yet',
    'message' => null,
])

<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <h6 class="fw-semibold mb-1">{{ $title }}</h6>
    @if ($message)
        <p class="small text-muted mb-2">{{ $message }}</p>
    @endif
    @isset ($action)
        <div>{{ $action }}</div>
    @endisset
</div>
