@props([
    'label',
    'value',
    'foot' => null,
    'icon' => 'bi-cash-stack',
    'variant' => 'primary',
])

<div class="stat-card stat-{{ $variant }} h-100">
    <div class="label">{{ $label }}</div>
    <div class="value">{{ $value }}</div>
    @if ($foot)
        <div class="foot">{{ $foot }}</div>
    @endif
    <i class="bi {{ $icon }} icon"></i>
</div>
