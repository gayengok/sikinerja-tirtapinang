@props(['url', 'field', 'method' => 'POST'])
<div class="profile-photo-editor" data-photo-editor data-url="{{ $url }}" data-field="{{ $field }}" data-method="{{ $method }}" data-token="{{ csrf_token() }}">
    <input type="file" accept="image/*" data-photo-input hidden>
    <p class="photo-editor-status" data-photo-status role="status" aria-live="polite" hidden></p>
    <dialog class="photo-crop-dialog" data-photo-dialog aria-labelledby="photo-crop-title">
        <div class="photo-crop-body">
            <header class="photo-crop-header">
                <div><h2 id="photo-crop-title">Sesuaikan Foto Profil</h2><p>Geser dan perbesar foto agar wajah berada di tengah lingkaran.</p></div>
                <button type="button" data-photo-cancel aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </header>
            <div class="photo-crop-stage" tabindex="0" aria-label="Posisi foto; gunakan tombol panah untuk menggeser">
                <canvas width="512" height="512" data-photo-canvas></canvas>
                <div class="photo-crop-mask" aria-hidden="true"></div>
            </div>
            <div class="photo-crop-zoom">
                <i class="fa-solid fa-magnifying-glass-minus" aria-hidden="true"></i>
                <input type="range" min="1" max="3" step="0.01" value="1" data-photo-zoom aria-label="Perbesar foto">
                <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                <button type="button" data-photo-reset>Reset</button>
            </div>
            <p class="photo-crop-error" data-photo-error role="alert" hidden></p>
            <footer class="photo-crop-actions">
                <button type="button" data-photo-cancel>Batal</button>
                <button type="button" data-photo-save><i class="fa-solid fa-check"></i> Simpan Foto</button>
            </footer>
        </div>
    </dialog>
</div>
@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/components/profile-photo-editor.css') }}?v=1">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/profile-photo-editor.js') }}?v=1" defer></script>
    @endpush
@endonce
