@extends('layouts.app')
@section('title', 'Tambah Jenis Cuti')
@section('content')
<div class="master-potongan-create-page">
    <header class="master-potongan-create-heading"><h1>Tambah Jenis Cuti</h1></header>
    <section class="master-potongan-create-card">
        <form method="POST" action="{{ route('master.jenis-cuti.store') }}">
            @csrf
            @include('master.jenis-cuti._form', ['jenisCuti' => null])
        </form>
    </section>
</div>
@endsection
