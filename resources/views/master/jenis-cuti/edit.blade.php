
@extends('layouts.app')

@section('title', 'Ubah Jenis Cuti')

@section('content')
    <form
        method="POST"
        action="{{ route('master.jenis-cuti.update', $jenisCuti, false) }}"
    >
        @csrf
        @method('PUT')

        @include('master.jenis-cuti._form')
    </form>
@endsection
