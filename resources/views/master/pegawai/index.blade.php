@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('content')
<div class="master-pegawai-page">
    <header class="master-pegawai-heading">
        <div><h1><i class="fa-solid fa-users-gear"></i> Data Pegawai</h1><p>Kelola akun Pegawai, Kepala Seksi, Kepala Bagian, dan Direktur. Akun Admin dikelola terpisah.</p></div>
        <a class="master-pegawai-add" href="{{ route('master.pegawai.create') }}"><i class="fa-solid fa-plus"></i> Tambah Pegawai</a>
    </header>
    <div class="master-pegawai-summary">
        <div><small>TOTAL PEGAWAI</small><strong>{{ $totalPegawai }}</strong><span><i class="fa-solid fa-circle"></i> Terdaftar</span></div>
        <div><small>KEPALA SEKSI</small><strong>{{ $roleCounts['atasan'] }}</strong><span>Menilai Pegawai</span></div>
        <div><small>KEPALA BAGIAN</small><strong>{{ $roleCounts['kepalaBagian'] }}</strong><span>Menilai Kepala Seksi</span></div>
        <div><small>DIREKTUR</small><strong>{{ $roleCounts['direktur'] }}</strong><span>Menilai Kepala Bagian</span></div>
        <div><small>PEGAWAI</small><strong>{{ $roleCounts['pegawai'] }}</strong><span>Dinilai oleh Kepala Seksi</span></div>
    </div>
    <section class="master-pegawai-content" aria-label="Daftar pegawai">
        <div class="master-pegawai-controls">
            <label class="master-pegawai-search" for="pegawaiSearch"><i class="fa-solid fa-magnifying-glass"></i><input id="pegawaiSearch" type="search" value="{{ $search }}" placeholder="Cari nama, NIP, email, jabatan, divisi..." autocomplete="off"><span id="pegawaiSearchLoading" class="pegawai-search-loading" hidden><i class="fa-solid fa-spinner fa-spin"></i></span></label>
            <label class="master-pegawai-sort"><i class="fa-solid fa-arrow-down-wide-short"></i><select id="pegawaiSort" aria-label="Urutkan pegawai"><option value="nama_asc" @selected($sort === 'nama_asc')>Nama A–Z</option><option value="nama_desc" @selected($sort === 'nama_desc')>Nama Z–A</option><option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option><option value="terlama" @selected($sort === 'terlama')>Terlama</option></select></label>
        </div>
        <div class="master-pegawai-tabs" id="pegawaiRoleTabs" role="group" aria-label="Filter peran">
            <button type="button" data-role="semua" class="{{ $role === 'semua' ? 'active' : '' }}" aria-pressed="{{ $role === 'semua' ? 'true' : 'false' }}">Semua ({{ $totalPegawai }})</button>
            <button type="button" data-role="atasan" class="{{ $role === 'atasan' ? 'active' : '' }}" aria-pressed="{{ $role === 'atasan' ? 'true' : 'false' }}">Kepala Seksi ({{ $roleCounts['atasan'] }})</button>
            <button type="button" data-role="kepala_bagian" class="{{ $role === 'kepala_bagian' ? 'active' : '' }}" aria-pressed="{{ $role === 'kepala_bagian' ? 'true' : 'false' }}">Kepala Bagian ({{ $roleCounts['kepalaBagian'] }})</button>
            <button type="button" data-role="direktur" class="{{ $role === 'direktur' ? 'active' : '' }}" aria-pressed="{{ $role === 'direktur' ? 'true' : 'false' }}">Direktur ({{ $roleCounts['direktur'] }})</button>
            <button type="button" data-role="pegawai" class="{{ $role === 'pegawai' ? 'active' : '' }}" aria-pressed="{{ $role === 'pegawai' ? 'true' : 'false' }}">Pegawai ({{ $roleCounts['pegawai'] }})</button>
        </div>
        <div id="pegawaiResults" aria-live="polite">@include('master.pegawai.partials.results')</div>
    </section>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/master/pegawai/index.css') }}?v={{ file_exists(public_path('css/master/pegawai/index.css')) ? filemtime(public_path('css/master/pegawai/index.css')) : now()->timestamp }}">
@endpush
@push('scripts')
<script>
(function(){
    const search=document.getElementById('pegawaiSearch');
    const sort=document.getElementById('pegawaiSort');
    const tabs=document.getElementById('pegawaiRoleTabs');
    const results=document.getElementById('pegawaiResults');
    const loading=document.getElementById('pegawaiSearchLoading');
    if(!search||!sort||!tabs||!results)return;
    let role=tabs.querySelector('button.active')?.dataset.role||'semua';
    let debounce;
    let controller;
    let sequence=0;
    const baseUrl=@json(route('master.pegawai.index'));
    function makeUrl(page=1){
        const url=new URL(baseUrl,window.location.origin);
        if(search.value.trim())url.searchParams.set('search',search.value.trim());
        if(role!=='semua')url.searchParams.set('role',role);
        if(sort.value!=='nama_asc')url.searchParams.set('sort',sort.value);
        if(page>1)url.searchParams.set('page',String(page));
        return url;
    }
    async function refresh(page=1,push=false){
        const url=makeUrl(page);
        if(controller)controller.abort();
        controller=new AbortController();
        const current=++sequence;
        loading.hidden=false;
        results.setAttribute('aria-busy','true');
        try{
            const response=await fetch(url.toString(),{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin',signal:controller.signal});
            if(!response.ok)throw new Error('HTTP '+response.status);
            const data=await response.json();
            if(current!==sequence)return;
            results.innerHTML=data.html;
            history[push?'pushState':'replaceState']({},'',url.toString());
        }catch(error){
            if(error.name!=='AbortError'&&current===sequence){results.insertAdjacentHTML('afterbegin','<p class="alert alert-danger" role="alert">Gagal memuat data pegawai. Silakan coba lagi.</p>');}
        }finally{
            if(current===sequence){loading.hidden=true;results.removeAttribute('aria-busy');}
        }
    }
    search.addEventListener('input',()=>{clearTimeout(debounce);debounce=setTimeout(()=>refresh(1),300)});
    sort.addEventListener('change',()=>refresh(1));
    tabs.addEventListener('click',event=>{
        const button=event.target.closest('button[data-role]');
        if(!button)return;
        role=button.dataset.role;
        tabs.querySelectorAll('button[data-role]').forEach(item=>{const active=item===button;item.classList.toggle('active',active);item.setAttribute('aria-pressed',String(active));});
        refresh(1);
    });
    results.addEventListener('click',event=>{
        const link=event.target.closest('.master-pegawai-pagination a.page-link');
        if(!link)return;
        event.preventDefault();
        const page=Number(new URL(link.href,window.location.origin).searchParams.get('page')||1);
        refresh(page,true);
    });
    window.addEventListener('popstate',()=>{
        const params=new URLSearchParams(location.search);
        search.value=params.get('search')||'';
        sort.value=params.get('sort')||'nama_asc';
        role=params.get('role')||'semua';
        tabs.querySelectorAll('button[data-role]').forEach(item=>{const active=item.dataset.role===role;item.classList.toggle('active',active);item.setAttribute('aria-pressed',String(active));});
        refresh(Number(params.get('page')||1));
    });
})();
</script>
@endpush
