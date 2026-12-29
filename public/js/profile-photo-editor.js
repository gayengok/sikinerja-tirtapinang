(() => {
    'use strict';
    const SIZE = 512;
    function geometry(width, height, zoom, x, y) {
        const scale = Math.max(SIZE / width, SIZE / height) * zoom;
        const w = width * scale, h = height * scale;
        return { w, h, x: Math.max(-(w-SIZE)/2, Math.min((w-SIZE)/2, x)), y: Math.max(-(h-SIZE)/2, Math.min((h-SIZE)/2, y)) };
    }
    if (typeof module === 'object' && module.exports) { module.exports = { geometry }; return; }
    const editor = document.querySelector('[data-photo-editor]');
    if (!editor) return;
    const input = editor.querySelector('[data-photo-input]');
    const dialog = editor.querySelector('[data-photo-dialog]');
    const canvas = editor.querySelector('[data-photo-canvas]');
    const ctx = canvas.getContext('2d');
    const stage = canvas.parentElement;
    const slider = editor.querySelector('[data-photo-zoom]');
    const status = editor.querySelector('[data-photo-status]');
    const error = editor.querySelector('[data-photo-error]');
    const save = editor.querySelector('[data-photo-save]');
    let image = null, objectUrl = null, x = 0, y = 0, zoom = 1, busy = false, loading = false, drag = null;
    function showStatus(message, failed = false) {
        status.textContent = message; status.hidden = false;
        status.classList.toggle('is-error', failed);
    }
    function draw() {
        if (!image) return;
        const g = geometry(image.naturalWidth, image.naturalHeight, zoom, x, y);
        x = g.x; y = g.y;
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, SIZE, SIZE);
        ctx.drawImage(image, (SIZE-g.w)/2+x, (SIZE-g.h)/2+y, g.w, g.h);
    }
    function reset() { x = y = 0; zoom = 1; slider.value = '1'; draw(); }
    function release() { if(objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = null; image = null; input.value = ''; drag = null; }
    function close() { if (!busy) dialog.close(); }
    document.querySelectorAll('[data-photo-open]').forEach(button => button.addEventListener('click', () => { if (!busy && !loading) input.click(); }));
    input.addEventListener('change', async () => {
        const file = input.files?.[0];
        if (!file) return;
        status.hidden = true;
        if (file.size > 20*1024*1024) { showStatus('Pilih foto dengan ukuran maksimal 20 MB.', true); input.value = ''; return; }
        loading = true;
        try {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            const next = new Image();
            await new Promise((resolve, reject) => { next.onload = resolve; next.onerror = reject; next.src = objectUrl; });
            if (!next.naturalWidth || !next.naturalHeight || next.naturalWidth * next.naturalHeight > 60000000) throw new Error();
            image = next; error.hidden = true; reset(); dialog.showModal();
        } catch (e) {
            release(); showStatus('Foto tidak dapat dibuka. Gunakan JPG, PNG, atau WebP.', true);
        } finally { loading = false; }
    });
    slider.addEventListener('input', () => { zoom = Number(slider.value); draw(); });
    editor.querySelector('[data-photo-reset]').addEventListener('click', reset);
    editor.querySelectorAll('[data-photo-cancel]').forEach(button => button.addEventListener('click', close));
    dialog.addEventListener('close', release);
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    stage.addEventListener('pointerdown', event => {
        if (busy || drag || !event.isPrimary) return;
        drag = { id:event.pointerId, x:event.clientX, y:event.clientY };
        stage.setPointerCapture(event.pointerId);
    });
    stage.addEventListener('pointermove', event => {
        if (!drag || drag.id !== event.pointerId) return;
        const scale = SIZE / stage.getBoundingClientRect().width;
        x += (event.clientX-drag.x)*scale; y += (event.clientY-drag.y)*scale;
        drag.x=event.clientX; drag.y=event.clientY; draw();
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(name => stage.addEventListener(name, e => { if (drag?.id === e.pointerId) drag=null; }));
    stage.addEventListener('keydown', event => {
        if (busy || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        x += event.key==='ArrowLeft' ? -8 : event.key==='ArrowRight' ? 8 : 0;
        y += event.key==='ArrowUp' ? -8 : event.key==='ArrowDown' ? 8 : 0;
        draw();
    });
    function setBusy(value) {
        busy = value;
        editor.querySelectorAll('dialog button,dialog input').forEach(el => { el.disabled=value; });
        save.innerHTML = value ? 'Menyimpan…' : '<i class="fa-solid fa-check"></i> Simpan Foto';
    }
    save.addEventListener('click', async () => {
        if (busy || !image) return;
        setBusy(true); error.hidden=true;
        try {
            draw();
            const blob = await new Promise(resolve => canvas.toBlob(resolve,'image/jpeg',.88));
            if (!blob) throw new Error('Foto gagal dipotong.');
            const data = new FormData();
            data.append(editor.dataset.field,blob,'profil.jpg');
            if (editor.dataset.method !== 'POST') data.append('_method',editor.dataset.method);
            const response = await fetch(editor.dataset.url,{method:'POST',body:data,credentials:'same-origin',headers:{'X-CSRF-TOKEN':editor.dataset.token,'Accept':'application/json'}});
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.success || !result.foto_url) throw new Error(response.status===419 ? 'Sesi berakhir. Muat ulang halaman sebelum mencoba kembali.' : (result.errors?.[editor.dataset.field]?.[0] || result.message || 'Foto gagal disimpan.'));
            const url = new URL(result.foto_url,location.origin);
            if (url.origin !== location.origin) { setBusy(false); dialog.close(); showStatus('Foto disimpan. Muat ulang profil.', true); return; }
            // Confirm the new URL actually serves an image before announcing success.
            const probe = new Image();
            await new Promise((resolve) => {
                const timeout = setTimeout(() => { probe.onload = probe.onerror = null; showStatus('Foto tersimpan. Muat ulang halaman untuk melihatnya.', true); resolve(); }, 10000);
                probe.onload = () => {
                    clearTimeout(timeout);
                    document.querySelectorAll('[data-account-avatar-image]').forEach(avatar => { avatar.src=url.href; });
                    showStatus('Foto profil berhasil diperbarui.');
                    resolve();
                };
                probe.onerror = () => {
                    clearTimeout(timeout);
                    document.querySelectorAll('[data-account-avatar-image]').forEach(avatar => { avatar.src=url.href; });
                    showStatus('Foto tersimpan, tetapi belum dapat dimuat. Muat ulang halaman.', true);
                    resolve();
                };
                probe.src=url.href;
            });
            setBusy(false); dialog.close();
        } catch(e) { error.textContent=e.message || 'Gagal menyimpan foto.'; error.hidden=false; }
        finally { setBusy(false); }
    });
})();
