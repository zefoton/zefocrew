@props([
    'values' => [],
    'color' => '#3B5BFF',
    'id' => 'spark-' . uniqid(),
])
@php
    $vals = array_values(array_map('floatval', is_array($values) ? $values : []));
    $count = count($vals);
    if ($count < 2) {
        $vals = [0.0, 0.0];
        $count = 2;
    }
    $max = max($vals);
    $w = 104;
    $h = 34;
    $padY = 3;
    $usableH = $h - ($padY * 2);
    $points = [];
    foreach ($vals as $i => $v) {
        $x = round(($i / ($count - 1)) * $w, 2);
        $y = $max > 0
            ? round(($h - $padY) - (($v / $max) * $usableH), 2)
            : ($h - $padY);
        $points[] = "{$x},{$y}";
    }
    $linePath = implode(' ', $points);
    $areaPath = "0,{$h} {$linePath} {$w},{$h}";
@endphp

<svg width="96" height="36" viewBox="0 0 {{ $w }} {{ $h }}" class="w-24 h-9 shrink-0 overflow-visible" preserveAspectRatio="none" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="{{ $color }}" stop-opacity="0.35" />
            <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0.02" />
        </linearGradient>
    </defs>
    <polygon points="{{ $areaPath }}" fill="url(#{{ $id }})" />
    <polyline points="{{ $linePath }}" fill="none" stroke="{{ $color }}" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
</svg>
