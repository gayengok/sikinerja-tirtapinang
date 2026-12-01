@extends('layouts.app')
@section('title', 'Ubah Jenis Cuti')
@section('content')
<div class="master-potongan-create-page">
    <header class="master-potongan-create-heading"><h1>Ubah Jenis Cuti</h1></header>
    <section class="master-potongan-create-card">
        <form method="POST" action="{{ route('master.jenis-cuti.update', $jenisCuti) }}">
            @csrf @method('PUT')
            @include('master.jenis-cuti._form')
        </form>
    </section>
</div>
@endsection
