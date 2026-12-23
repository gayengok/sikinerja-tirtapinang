<div class="weather-scene" aria-hidden="true">
    <span class="weather-orb"></span>
    <span class="weather-cloud weather-cloud--one"></span>
    <span class="weather-cloud weather-cloud--two"></span>
    @if (in_array($weatherCard['condition'], ['rain', 'heavy-rain', 'storm'], true))
        @for ($i = 0; $i < 28; $i++)
            <span class="weather-drop" style="--x: {{ ($i * 37) % 101 }}%; --delay: -{{ ($i * 13) % 19 / 10 }}s; --speed: {{ 0.7 + ($i % 5) / 10 }}s"></span>
        @endfor
    @endif
    @if ($weatherCard['period'] === 'night' && $weatherCard['condition'] === 'clear')
        @for ($i = 0; $i < 16; $i++)
            <span class="weather-star" style="--x: {{ ($i * 37) % 100 }}%; --y: {{ ($i * 23) % 85 }}%; --delay: -{{ $i % 5 }}s"></span>
        @endfor
    @endif
</div>
