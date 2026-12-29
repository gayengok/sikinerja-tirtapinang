{{-- Native iOS launch screen (static; Android uses manifest background/icon). --}}
<meta name="apple-mobile-web-app-title" content="SIKINERJA">
@php
    $startupSizes = [
        [320,568,2], [375,667,2], [414,736,3], [375,812,3],
        [414,896,2], [414,896,3], [360,780,3], [390,844,3],
        [393,852,3], [402,874,3], [428,926,3], [430,932,3], [440,956,3],
        [744,1133,2], [768,1024,2], [810,1080,2], [820,1180,2],
        [834,1112,2], [834,1194,2], [834,1210,2], [1024,1366,2], [1032,1376,2],
    ];
@endphp
@foreach ($startupSizes as [$width, $height, $ratio])
    <link rel="apple-touch-startup-image" media="(device-width: {{ $width }}px) and (device-height: {{ $height }}px) and (-webkit-device-pixel-ratio: {{ $ratio }}) and (orientation: portrait)" href="{{ asset('img/startup/'.($width*$ratio).'x'.($height*$ratio).'.png') }}">
    <link rel="apple-touch-startup-image" media="(device-width: {{ $width }}px) and (device-height: {{ $height }}px) and (-webkit-device-pixel-ratio: {{ $ratio }}) and (orientation: landscape)" href="{{ asset('img/startup/'.($height*$ratio).'x'.($width*$ratio).'.png') }}">
@endforeach
<link rel="stylesheet" href="{{ asset('css/components/app-splash.css') }}?v={{ filemtime(public_path('css/components/app-splash.css')) }}">
{{-- Intentionally synchronous and tiny: make the launch decision before first paint. --}}
<script src="{{ asset('js/app-splash.js') }}?v={{ filemtime(public_path('js/app-splash.js')) }}"
    data-authenticated="{{ auth()->check() ? '1' : '0' }}"
    data-splash-event="{{ session('sikinerja_splash', '') }}"></script>
