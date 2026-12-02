
@extends('layouts.app')

@section('title', 'Tambah Jenis Cuti')

@section('content')
    <form
        method="POST"
        action="{{ route('master.jenis-cuti.store', [], false) }}"
    >
        @csrf

        @include('master.jenis-cuti._form', [
            'jenisCuti' => null
        ])
    </form>
@endsection
