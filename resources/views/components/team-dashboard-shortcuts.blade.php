@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/components/team-dashboard-shortcuts.css') }}?v={{ filemtime(public_path('css/components/team-dashboard-shortcuts.css')) }}">
    @endpush
@endonce

@php
    $teamShortcutGroups = [
        ['title' => 'Aktivitas Saya', 'icon' => 'fa-bolt', 'items' => $activities, 'key' => 'personal'],
        ['title' => 'Akses Kelola Cepat', 'icon' => 'fa-layer-group', 'items' => \App\Support\TeamDashboardMenu::links(auth()->user()), 'key' => 'management'],
    ];
@endphp

@foreach ($teamShortcutGroups as $group)
    <section class="team-shortcut-section" aria-labelledby="team-shortcuts-{{ $group['key'] }}">
        <h2 id="team-shortcuts-{{ $group['key'] }}" class="team-shortcut-heading">
            <i class="fa-solid {{ $group['icon'] }}" aria-hidden="true"></i>
            {{ $group['title'] }}
        </h2>
        <div class="team-shortcut-grid">
            @foreach ($group['items'] as $item)
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" class="team-shortcut-card {{ !empty($item['state']) ? 'is-'.$item['state'] : '' }}">
                        <span class="team-shortcut-icon"><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i></span>
                        <span class="team-shortcut-copy">
                            <strong>{{ $item['title'] }}</strong>
                            <small>{{ $item['description'] }}</small>
                        </span>
                        <span class="team-shortcut-action">{{ $item['action'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>
@endforeach
