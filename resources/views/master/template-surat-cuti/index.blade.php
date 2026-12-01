@extends('layouts.app')
@section('title', 'Template Surat Cuti')
@section('content')
<div class="master-potongan-page">
    <h1>Template Surat Cuti</h1>
    @if(session('success')) <p>{{ session('success') }}</p> @endif
    @foreach($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
    <a href="{{ route('master.template-surat-cuti.create') }}">Tambah Template</a>
    <div style="overflow-x:auto">
    <table style="width:100%">
        <thead><tr><th>Nama</th><th>Versi</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($templates as $template)
            <tr>
                <td>{{ $template->nama_template }}</td><td>{{ $template->versi }}</td><td>{{ $template->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td>
                    <a href="{{ route('master.template-surat-cuti.edit', $template) }}">{{ $template->is_active || $template->diaktifkan_pada || $template->sudahDigunakan() ? 'Buat Versi Baru' : 'Ubah' }}</a>
                    <form method="POST" action="{{ route('master.template-surat-cuti.status', $template) }}">@csrf @method('PATCH')<input type="hidden" name="aktif" value="{{ $template->is_active ? 0 : 1 }}"><button>{{ $template->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                    @if(!$template->is_active && !$template->diaktifkan_pada && !$template->sudahDigunakan())
                    <form method="POST" action="{{ route('master.template-surat-cuti.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')">@csrf @method('DELETE')<button>Hapus</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada template.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $templates->links() }}
</div>
@endsection
