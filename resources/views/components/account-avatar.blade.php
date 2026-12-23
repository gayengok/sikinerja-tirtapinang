@props(['user', 'avatarClass'])

@php
    $photoPath = $user?->pegawai?->foto_profil ?: $user?->getRawOriginal('foto');
    $photoUrl = $photoPath ? '/storage/'.ltrim($photoPath, '/') : null;
    $initial = mb_strtoupper(mb_substr($user?->name ?? '?', 0, 1));
@endphp

<span class="{{ $avatarClass }}" style="position: relative; overflow: hidden;">
    <span aria-hidden="true">{{ $initial }}</span>
    <img
        data-account-avatar-image
        @if ($photoUrl) src="{{ $photoUrl }}" @endif
        alt=""
        style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: none;"
        onload="this.style.display='block'; this.previousElementSibling.style.visibility='hidden';"
        onerror="this.style.display='none'; this.previousElementSibling.style.visibility='visible';"
    >
</span>
