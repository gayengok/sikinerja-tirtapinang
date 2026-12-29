@props(['pegawai' => null, 'user' => null, 'avatarClass' => '', 'initial' => null, 'account' => false])
@php
    $photoUrl = \App\Services\ProfilePhotoService::url($pegawai, $user);
    $name = $pegawai?->nama ?: $user?->name ?: '?';
    $letters = $initial ?? collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<span {{ $attributes->class([$avatarClass, 'sikinerja-person-avatar']) }} style="position:relative;">
    <span class="sikinerja-person-initial" aria-hidden="true">{{ $letters ?: '?' }}</span>
    @if($photoUrl || $account)
        <img @if($account) data-account-avatar-image @endif
            @if($photoUrl) src="{{ $photoUrl }}" @endif
            alt="" style="position:absolute;inset:0;width:100%;height:100%;max-width:none;max-height:none;object-fit:cover;border-radius:inherit;display:none;margin:0;padding:0;"
            onload="this.style.display='block';this.previousElementSibling.style.visibility='hidden';"
            onerror="this.style.display='none';this.previousElementSibling.style.visibility='visible';">
    @endif
    {{ $slot }}
</span>
