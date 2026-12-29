@props(['user', 'avatarClass'])
<x-person-avatar :user="$user" :pegawai="$user?->pegawai" :avatar-class="$avatarClass" :initial="mb_strtoupper(mb_substr($user?->name ?? '?', 0, 1))" :account="true" />
